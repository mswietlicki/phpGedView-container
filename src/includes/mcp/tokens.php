<?php
/**
 * Tokens for the MCP server (mcp.php), shared with the pgv-mcp-token command.
 *
 * They are kept in index/mcp_tokens.php: a first line that stops anyone running
 * the file, then JSON. Only the SHA-256 of each token is stored, with the site
 * account it acts as:
 *   {"<sha256>": {"id": "1a2b3c4d", "user": "jan", "user_id": "3", "label": "mimir", "created": "..."}}
 * No file, or no tokens in it, means the MCP server is off.
 */

function pgv_mcp_tokens_path($root) {
	return rtrim($root, '/').'/index/mcp_tokens.php';
}

function pgv_mcp_tokens_read($root) {
	$file = pgv_mcp_tokens_path($root);
	if (!is_file($file)) return array();
	$text = (string)@file_get_contents($file);
	$nl = strpos($text, "\n");
	$tokens = $nl === false ? null : json_decode(substr($text, $nl + 1), true);
	return is_array($tokens) ? $tokens : array();
}

function pgv_mcp_tokens_write($root, $tokens) {
	$file = pgv_mcp_tokens_path($root);
	$tmp = $file.'.tmp'.getmypid();
	$text = "<?php exit; // PhpGedView MCP tokens, as SHA-256 hashes. Change them with pgv-mcp-token. ?>\n"
		.json_encode((object)$tokens, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
	if (@file_put_contents($tmp, $text) === false || !@chmod($tmp, 0640) || !@rename($tmp, $file)) {
		@unlink($tmp);
		return false;
	}
	return true;
}

/** The token entry for an Authorization header's bearer token, or null. */
function pgv_mcp_tokens_find($tokens, $authorization) {
	if (!preg_match('/^Bearer\s+([A-Za-z0-9_\-]{20,200})\s*$/', (string)$authorization, $m)) return null;
	$hash = hash('sha256', $m[1]);
	foreach ($tokens as $h => $entry) {
		if (hash_equals((string)$h, $hash)) return $entry;
	}
	return null;
}
