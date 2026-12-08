<?php
/**
 * PhpGedView's read-only MCP server (Model Context Protocol), for AI agents.
 *
 * Transport: MCP's Streamable HTTP, POST only, one JSON-RPC message per request,
 * answered with JSON (no event streams, no MCP sessions).
 *
 * Every request needs "Authorization: Bearer <token>". Tokens are made with
 * pgv-mcp-token, and each belongs to a site account: the agent sees what that
 * person sees when logged in, through PhpGedView's own privacy rules. Nothing is
 * ever written to the tree.
 *
 * The server is off (404) until index/mcp_tokens.php holds a token. It refuses
 * (404) any request that came through a reverse proxy, recognised by
 * X-Forwarded-For, X-Real-IP or Forwarded, unless PGV_MCP_ALLOW_PROXIED=1: it is
 * meant for the local network, not the public site.
 */
if (!defined('PGV_SCRIPT_NAME') || PGV_SCRIPT_NAME != 'mcp.php') {
	http_response_code(404);
	exit;
}

define('PGV_MCP_ROOT', dirname(__DIR__, 2));
define('PGV_MCP_MAX_BODY', 262144);
$PGV_MCP_VERSIONS = array('2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05');

require PGV_MCP_ROOT.'/includes/mcp/tokens.php';

function pgv_mcp_http($code, $message, $headers = array()) {
	http_response_code($code);
	foreach ($headers as $h) header($h);
	header('Content-Type: application/json');
	header('Cache-Control: no-store');
	echo json_encode(array('error' => $message)), "\n";
	exit;
}

function pgv_mcp_json($data) {
	return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}

function pgv_mcp_reply($id, $result, $error = null, $status = 200) {
	http_response_code($status);
	header('Content-Type: application/json');
	header('Cache-Control: no-store');
	$msg = array('jsonrpc' => '2.0', 'id' => $id);
	if ($error) $msg['error'] = $error; else $msg['result'] = $result;
	echo pgv_mcp_json($msg), "\n";
	exit;
}

/** PhpGedView prints its errors into the page: send them to the log instead. */
function pgv_mcp_log_output($text, $where) {
	$text = trim(html_entity_decode(strip_tags((string)$text)));
	if ($text !== '') error_log('mcp.php ('.$where.'): '.substr(preg_replace('/\s+/', ' ', $text), 0, 2000));
}

function pgv_mcp_header($name) {
	$key = 'HTTP_'.strtoupper(str_replace('-', '_', $name));
	if (isset($_SERVER[$key])) return $_SERVER[$key];
	if (function_exists('getallheaders')) {
		foreach (getallheaders() as $k => $v) {
			if (strcasecmp($k, $name) == 0) return $v;
		}
	}
	return null;
}

// --- Who may ask -------------------------------------------------------------

if (getenv('PGV_MCP_ALLOW_PROXIED') !== '1'
	&& (pgv_mcp_header('X-Forwarded-For') !== null || pgv_mcp_header('X-Real-IP') !== null || pgv_mcp_header('Forwarded') !== null)) {
	pgv_mcp_http(404, 'not found');
}
$pgv_mcp_tokens = pgv_mcp_tokens_read(PGV_MCP_ROOT);
if (!$pgv_mcp_tokens) {
	pgv_mcp_http(404, 'not found');
}
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
	pgv_mcp_http(405, 'This MCP server answers POST requests only.', array('Allow: POST'));
}
if (pgv_mcp_header('Origin') !== null) {
	// Agents don't send Origin; web pages do. No web page may use an agent's token.
	pgv_mcp_http(403, 'Requests from web pages are not allowed.');
}
$pgv_mcp_token = pgv_mcp_tokens_find($pgv_mcp_tokens, pgv_mcp_header('Authorization'));
if (!$pgv_mcp_token) {
	usleep(500000);
	pgv_mcp_http(401, 'A valid bearer token is required.', array('WWW-Authenticate: Bearer realm="phpgedview-mcp"'));
}

// --- The message ------------------------------------------------------------

$raw = file_get_contents('php://input', false, null, 0, PGV_MCP_MAX_BODY + 1);
if (strlen((string)$raw) > PGV_MCP_MAX_BODY) {
	pgv_mcp_http(413, 'The request is too large.');
}
$msg = json_decode((string)$raw, true);
if (!is_array($msg)) {
	pgv_mcp_reply(null, null, array('code' => -32700, 'message' => 'Parse error'), 400);
}
if (array_is_list($msg)) {
	pgv_mcp_reply(null, null, array('code' => -32600, 'message' => 'Batches are not supported'), 400);
}
if (!isset($msg['method']) || !is_string($msg['method'])) {
	// A response or a malformed message: nothing to answer.
	if (!array_key_exists('id', $msg) || isset($msg['result']) || isset($msg['error'])) {
		http_response_code(202);
		exit;
	}
	pgv_mcp_reply($msg['id'], null, array('code' => -32600, 'message' => 'Invalid Request'), 400);
}
$version = pgv_mcp_header('MCP-Protocol-Version');
if ($version !== null && !in_array($version, $PGV_MCP_VERSIONS)) {
	pgv_mcp_reply($msg['id'] ?? null, null, array('code' => -32600, 'message' => 'Unsupported MCP-Protocol-Version: '.$version), 400);
}
if (!array_key_exists('id', $msg)) {
	// A notification (e.g. notifications/initialized): accepted, no answer.
	http_response_code(202);
	exit;
}
$id = $msg['id'];
$method = $msg['method'];
$params = isset($msg['params']) && is_array($msg['params']) ? $msg['params'] : array();

// --- Start PhpGedView as the token's site account ---------------------------

/**
 * A session that exists only for this request: it hands session.php the token's
 * account, as a login would, and never stores anything or sends a cookie.
 */
class PgvMcpSession implements SessionHandlerInterface {
	private $data;
	function __construct($data) { $this->data = $data; }
	function open($path, $name): bool { return true; }
	function close(): bool { return true; }
	function read($id): string|false { return $this->data; }
	function write($id, $data): bool { return true; }
	function destroy($id): bool { return true; }
	function gc($max): int|false { return 0; }
}
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.use_trans_sid', '0');
ini_set('session.cache_limiter', '');
ini_set('session.serialize_handler', 'php_serialize');
session_set_save_handler(new PgvMcpSession(serialize(array(
	'pgv_user' => (string)$pgv_mcp_token['user_id'],
	'initiated' => true,
	'activity_time' => time(),	// so session.php doesn't record a login
))), true);
session_id('pgvmcp'.bin2hex(random_bytes(12)));
// PhpGedView knows this agent name, so it isn't taken for a search engine.
$_SERVER['HTTP_USER_AGENT'] = 'PGVAgent/1.0 (MCP)';

ob_start();
require PGV_MCP_ROOT.'/config.php';
require_once PGV_MCP_ROOT.'/includes/mcp/tools.php';
pgv_mcp_log_output(ob_get_clean(), 'start-up');
header_remove('Set-Cookie');

$uid = PGV_USER_ID;
if (!$uid || (string)$uid !== (string)$pgv_mcp_token['user_id'] || get_user_name($uid) !== $pgv_mcp_token['user']
	|| !(get_user_setting($uid, 'verified') == 'yes' && get_user_setting($uid, 'verified_by_admin') == 'yes' || get_user_setting($uid, 'canadmin') == 'Y')) {
	pgv_mcp_http(401, "The token's site account no longer exists or may not log in.", array('WWW-Authenticate: Bearer realm="phpgedview-mcp"'));
}

// --- Answer -------------------------------------------------------------------

switch ($method) {
case 'initialize':
	$asked = isset($params['protocolVersion']) ? $params['protocolVersion'] : '';
	pgv_mcp_reply($id, array(
		'protocolVersion' => in_array($asked, $PGV_MCP_VERSIONS) ? $asked : $PGV_MCP_VERSIONS[0],
		'capabilities' => array('tools' => array('listChanged' => false)),
		'serverInfo' => array('name' => 'phpgedview', 'title' => 'PhpGedView family tree (read-only)', 'version' => '1.0.0'),
		'instructions' => pgv_mcp_instructions(),
	));
case 'ping':
	pgv_mcp_reply($id, new stdClass());
case 'tools/list':
	$list = array();
	foreach (pgv_mcp_tools() as $name => $tool) {
		$list[] = array('name' => $name, 'title' => $tool['title'], 'description' => $tool['description'],
			'inputSchema' => $tool['input'], 'annotations' => array('readOnlyHint' => true, 'openWorldHint' => false));
	}
	pgv_mcp_reply($id, array('tools' => $list));
case 'tools/call':
	$tools = pgv_mcp_tools();
	$name = isset($params['name']) ? $params['name'] : '';
	if (!is_string($name) || !isset($tools[$name])) {
		pgv_mcp_reply($id, null, array('code' => -32602, 'message' => 'Unknown tool: '.(is_string($name) ? $name : '')));
	}
	$args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : array();
	ob_start();
	try {
		$out = call_user_func($tools[$name]['run'], $args);
		$error = false;
	} catch (PgvMcpToolError $e) {
		$out = array('error' => $e->getMessage());
		$error = true;
	}
	pgv_mcp_log_output(ob_get_clean(), $name);
	$result = array('content' => array(array('type' => 'text', 'text' => pgv_mcp_json($out))), 'isError' => $error);
	if (!$error) $result['structuredContent'] = (object)$out;
	pgv_mcp_reply($id, $result);
default:
	pgv_mcp_reply($id, null, array('code' => -32601, 'message' => 'Method not found: '.$method));
}
