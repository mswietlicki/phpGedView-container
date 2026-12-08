<?php
/**
 * The MCP server's tools: read-only views of the tree, built from what
 * privatize_gedcom() and the record classes let the token's account see, so the
 * same privacy rules apply as on the site's pages.
 */
if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

class PgvMcpToolError extends Exception {}

function pgv_mcp_instructions() {
	return "A family tree (genealogy) kept in PhpGedView, read-only. Records have ids: I… people, F… families, "
		."S… sources, N… notes, M… photos and documents. Start with search_people or get_tree_info, then "
		."get_person / get_family for details, and get_ancestors, get_descendants or get_relationship to walk the tree. "
		."Dates are GEDCOM dates (\"11 JUL 1918\", \"ABT 1850\", \"BET 1900 AND 1905\"); most names and places are Polish. "
		."You see what the site account behind your token may see: people shown as \"private\" exist, but their "
		."details are hidden from that account.";
}

// --- Helpers -----------------------------------------------------------------

/** Plain text from PhpGedView's HTML snippets. */
function pgv_mcp_text($html) {
	$s = html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	$s = preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', $s);
	return trim(preg_replace('/\s+/u', ' ', $s));
}

/** Lower case without Polish (and other) diacritics, for matching. */
function pgv_mcp_fold($s) {
	$s = mb_strtolower((string)$s, 'UTF-8');
	$s = strtr($s, array('ą'=>'a', 'ć'=>'c', 'ę'=>'e', 'ł'=>'l', 'ń'=>'n', 'ó'=>'o', 'ś'=>'s', 'ź'=>'z', 'ż'=>'z'));
	$t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
	return $t === false ? $s : $t;
}

function pgv_mcp_label($tag) {
	global $factarray;
	return isset($factarray[$tag]) ? pgv_mcp_text($factarray[$tag]) : $tag;
}

function pgv_mcp_int($args, $key, $default, $min, $max) {
	if (!isset($args[$key])) return $default;
	if (!is_numeric($args[$key])) throw new PgvMcpToolError("$key must be a number");
	return max($min, min($max, (int)$args[$key]));
}

function pgv_mcp_str($args, $key, $required = true) {
	$v = isset($args[$key]) ? trim((string)$args[$key]) : '';
	if ($required && $v === '') throw new PgvMcpToolError("$key is required");
	return $v;
}

function pgv_mcp_xref($args, $key, $prefix = null) {
	$x = strtoupper(pgv_mcp_str($args, $key));
	if (!preg_match('/^'.PGV_REGEX_XREF.'$/', $x)) throw new PgvMcpToolError("$key is not a record id");
	if ($prefix && $x[0] != $prefix) throw new PgvMcpToolError("$key should be a ".($prefix == 'I' ? 'person (I…)' : 'family (F…)').' id');
	return $x;
}

function pgv_mcp_record($xref) {
	$r = GedcomRecord::getInstance($xref);
	return $r && !$r->isRemote() ? $r : null;
}

function pgv_mcp_person($xref) {
	$p = Person::getInstance($xref);
	if (!$p) throw new PgvMcpToolError("No person $xref");
	return $p;
}

function pgv_mcp_family($xref) {
	$f = Family::getInstance($xref);
	if (!$f) throw new PgvMcpToolError("No family $xref");
	return $f;
}

/** The record as this account may see it, split into level-1 blocks of lines. */
function pgv_mcp_blocks($record) {
	$g = str_replace("\r", '', privatize_gedcom($record->getGedcomRecord()));
	$blocks = array();
	foreach (explode("\n", $g) as $i => $line) {
		if ($i == 0 || $line === '') continue;
		if ($line[0] == '1' || !$blocks) $blocks[] = array($line); else $blocks[count($blocks) - 1][] = $line;
	}
	return $blocks;
}

/** Text of a line with its CONT/CONC continuation lines. */
function pgv_mcp_joined($lines, &$i) {
	preg_match('/^(\d) \S+ ?(.*)$/', $lines[$i], $m);
	$level = (int)$m[1];
	$text = $m[2];
	while (isset($lines[$i + 1]) && preg_match('/^'.($level + 1).' (CONT|CONC) ?(.*)$/', $lines[$i + 1], $c)) {
		$text .= ($c[1] == 'CONT' ? "\n" : '').$c[2];
		$i++;
	}
	return $text;
}

/** A fact or event block, as an object. */
function pgv_mcp_fact($block) {
	preg_match('/^1 (\S+) ?(.*)$/', $block[0], $m);
	$tag = $m[1];
	$out = array('type' => $tag, 'label' => pgv_mcp_label($tag));
	$i = 0;
	$value = trim(pgv_mcp_joined($block, $i));
	if (preg_match('/^@('.PGV_REGEX_XREF.')@$/', $value, $x)) $out['record'] = $x[1];
	elseif ($value !== '' && $value != 'Y') $out['value'] = $value;
	for ($i = $i + 1; $i < count($block); $i++) {
		if (!preg_match('/^2 (\S+) ?(.*)$/', $block[$i], $m)) continue;
		list(, $sub, $val) = $m;
		if (preg_match('/^@('.PGV_REGEX_XREF.')@$/', $val, $x)) {
			$k = array('SOUR' => 'sources', 'NOTE' => 'notes', 'OBJE' => 'media', 'FAMC' => 'family')[$sub] ?? strtolower($sub);
			if ($k == 'family') $out['family'] = $x[1]; else $out[$k][] = $x[1];
			continue;
		}
		$text = trim(pgv_mcp_joined($block, $i));
		switch ($sub) {
		case 'DATE':
			$out['date'] = $text;
			$d = new GedcomDate($text);
			if ($d->isOK()) $out['year'] = $d->gregorianYear();
			break;
		case 'PLAC': $out['place'] = $text; break;
		case 'TYPE':
			$out['type_detail'] = $text;
			if (in_array($tag, array('EVEN', 'FACT'))) $out['label'] = $text;
			break;
		case 'NOTE': $out['note'] = isset($out['note']) ? $out['note']."\n".$text : $text; break;
		case 'CHAN': case '_PGVU': break;
		default:
			if ($text !== '') $out['details'][$sub] = $text;
		}
	}
	return $out;
}

/** Facts and events of a record, plus its notes, sources and photos. */
function pgv_mcp_facts($record, $skip) {
	$facts = $notes = $sources = $media = array();
	foreach (pgv_mcp_blocks($record) as $block) {
		if (!preg_match('/^1 (\S+) ?(.*)$/', $block[0], $m)) continue;
		$tag = $m[1];
		if (in_array($tag, $skip)) continue;
		if (preg_match('/^@('.PGV_REGEX_XREF.')@$/', trim($m[2]), $x) && in_array($tag, array('NOTE', 'SOUR', 'OBJE', '_PGV_OBJS'))) {
			$id = $x[1];
			if ($tag == 'NOTE') $notes[] = pgv_mcp_note($id);
			elseif ($tag == 'SOUR') $sources[] = pgv_mcp_source_brief($id, $block);
			elseif (($o = pgv_mcp_media_brief($id))) $media[$id] = $o;
			continue;
		}
		if ($tag == 'NOTE') {
			$i = 0;
			$notes[] = array('text' => pgv_mcp_joined($block, $i));
			continue;
		}
		$facts[] = pgv_mcp_fact($block);
	}
	return array($facts, array_values(array_filter($notes)), $sources, array_values($media));
}

function pgv_mcp_note($xref) {
	if (!displayDetailsById($xref, 'NOTE')) return array('id' => $xref, 'private' => true);
	$g = find_gedcom_record($xref, PGV_GED_ID);
	if (!$g) return null;
	$lines = explode("\n", str_replace("\r", '', $g));
	$lines[0] = preg_replace('/^0 @[^@]+@ NOTE ?/', '0 NOTE ', $lines[0]);
	$i = 0;
	return array('id' => $xref, 'text' => trim(pgv_mcp_joined($lines, $i)));
}

function pgv_mcp_source_brief($xref, $citation = array()) {
	$out = array('id' => $xref);
	if (!displayDetailsById($xref, 'SOUR')) { $out['private'] = true; return $out; }
	$s = pgv_mcp_record($xref);
	if ($s) $out['title'] = pgv_mcp_text($s->getFullName());
	foreach ($citation as $line) {
		if (preg_match('/^2 PAGE (.+)$/', $line, $m)) $out['page'] = $m[1];
	}
	return $out;
}

function pgv_mcp_site_url() {
	$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off');
	return ($https ? 'https' : 'http').'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\').'/';
}

function pgv_mcp_media_brief($xref) {
	if (!displayDetailsById($xref, 'OBJE')) return null;
	$g = find_gedcom_record($xref, PGV_GED_ID);
	if (!$g || !preg_match('/\n1 FILE (.+)/', $g, $m)) return null;
	$file = trim($m[1]);
	$title = preg_match('/\n[12] TITL (.+)/', $g, $t) ? trim($t[1]) : '';
	$out = array('id' => $xref, 'title' => function_exists('pgv_media_title') ? pgv_media_title($title, $file) : ($title ?: $file));
	if (isFileExternal($file)) {
		$out['url'] = $file;
	} else {
		$path = check_media_depth($file, 'NOTRUNC');
		$out['url'] = pgv_mcp_site_url().str_replace('%2F', '/', rawurlencode($path));
		$thumb = thumbnail_file($path, false);
		if ($thumb && strpos($thumb, 'thumbs/') !== false) $out['thumbnail_url'] = pgv_mcp_site_url().str_replace('%2F', '/', rawurlencode($thumb));
	}
	if (preg_match('/\n1 _PRIM Y/', $g)) $out['primary'] = true;
	return $out;
}

/** One line about a person: id, name, sex, birth and death. */
function pgv_mcp_brief($p) {
	if (is_string($p)) $p = Person::getInstance($p);
	if (!$p) return null;
	$out = array('id' => $p->getXref());
	if (!$p->canDisplayName()) {
		$out['name'] = 'private';
		$out['private'] = true;
		return $out;
	}
	$out['name'] = pgv_mcp_text($p->getFullName());
	$out['sex'] = $p->getSex();
	if (!$p->canDisplayDetails()) {
		$out['details_private'] = true;
		return $out;
	}
	foreach (array('birth' => array('BIRT', 'CHR', 'BAPM'), 'death' => array('DEAT', 'BURI', 'CREM')) as $key => $tags) {
		foreach (pgv_mcp_blocks($p) as $block) {
			if (!preg_match('/^1 ('.implode('|', $tags).')\b/', $block[0])) continue;
			$f = pgv_mcp_fact($block);
			$e = array();
			if (isset($f['date'])) $e['date'] = $f['date'];
			if (isset($f['place'])) $e['place'] = $f['place'];
			if ($key == 'death' && !$e) $e['date_unknown'] = true;
			if ($e) { $out[$key] = $e; break; }
		}
	}
	if (!isset($out['death'])) $out['living'] = !$p->isDead();
	return $out;
}

/** Whether a link to a family or person may be followed (as privatize_gedcom does). */
function pgv_mcp_can_follow($xref, $type) {
	global $SHOW_PRIVATE_RELATIONSHIPS;
	return $SHOW_PRIVATE_RELATIONSHIPS || displayDetailsById($xref, $type);
}

function pgv_mcp_links($record, $tag) {
	$ids = array();
	if (preg_match_all('/\n1 '.$tag.' @('.PGV_REGEX_XREF.')@/', $record->getGedcomRecord(), $m)) {
		foreach ($m[1] as $x) {
			if (pgv_mcp_can_follow($x, $tag == 'FAMC' || $tag == 'FAMS' ? 'FAM' : 'INDI')) $ids[] = $x;
		}
	}
	return array_values(array_unique($ids));
}

function pgv_mcp_parents($fam) {
	$f = Family::getInstance($fam);
	if (!$f) return array(null, null);
	$h = pgv_mcp_links($f, 'HUSB');
	$w = pgv_mcp_links($f, 'WIFE');
	return array($h ? $h[0] : null, $w ? $w[0] : null);
}

function pgv_mcp_family_summary($f, $self = null) {
	$out = array('id' => $f->getXref());
	list($h, $w) = pgv_mcp_parents($f->getXref());
	if ($self === null || ($h && $h != $self)) $out['husband'] = $h ? pgv_mcp_brief($h) : null;
	if ($self === null || ($w && $w != $self)) $out['wife'] = $w ? pgv_mcp_brief($w) : null;
	if ($self !== null) {
		$spouse = $h == $self ? $w : $h;
		unset($out['husband'], $out['wife']);
		$out['spouse'] = $spouse ? pgv_mcp_brief($spouse) : null;
	}
	if ($f->canDisplayDetails()) {
		list($facts) = pgv_mcp_facts($f, array('HUSB', 'WIFE', 'CHIL', 'CHAN', '_UID', 'RIN'));
		if ($facts) $out['events'] = $facts;
	} else {
		$out['details_private'] = true;
	}
	$out['children'] = array_map('pgv_mcp_brief', pgv_mcp_links($f, 'CHIL'));
	return $out;
}

// --- Tools -------------------------------------------------------------------

function pgv_mcp_tools() {
	$id = array('type' => 'string', 'description' => 'Record id, e.g. I123');
	return array(
	'get_tree_info' => array(
		'title' => 'About the tree',
		'description' => 'What this tree holds: its title, counts of people, families, sources and photos, the most common surnames, the site account you act as, and its starting person.',
		'input' => array('type' => 'object', 'properties' => new stdClass()),
		'run' => 'pgv_mcp_tool_tree_info'),
	'search_people' => array(
		'title' => 'Search people',
		'description' => 'Find people by name (given names, surname, married names; Polish letters optional, "Swietlicki" finds "Świetlicki"). All words must match. Optional birth-year range. Returns ids with name, birth and death.',
		'input' => array('type' => 'object', 'properties' => array(
			'query' => array('type' => 'string', 'description' => 'Name words, e.g. "Jan Świetlicki"'),
			'born_from' => array('type' => 'integer', 'description' => 'Earliest birth year'),
			'born_to' => array('type' => 'integer', 'description' => 'Latest birth year'),
			'limit' => array('type' => 'integer', 'description' => 'At most this many (default 25, max 200)'),
		), 'required' => array('query')),
		'run' => 'pgv_mcp_tool_search_people'),
	'get_person' => array(
		'title' => 'Person',
		'description' => 'Everything about one person you may see: names, sex, events and facts (birth, death, occupation, residence…), parents and siblings, spouses and children, notes, sources and photos (with URLs).',
		'input' => array('type' => 'object', 'properties' => array('id' => $id), 'required' => array('id')),
		'run' => 'pgv_mcp_tool_get_person'),
	'get_family' => array(
		'title' => 'Family',
		'description' => 'One family: husband, wife, marriage and other events, and children.',
		'input' => array('type' => 'object', 'properties' => array('id' => array('type' => 'string', 'description' => 'Family id, e.g. F12')), 'required' => array('id')),
		'run' => 'pgv_mcp_tool_get_family'),
	'get_ancestors' => array(
		'title' => 'Ancestors',
		'description' => 'A person\'s ancestors, generation by generation, numbered as in an ahnentafel (1 the person, 2 father, 3 mother, 4 father\'s father…), each with how they are related.',
		'input' => array('type' => 'object', 'properties' => array('id' => $id,
			'generations' => array('type' => 'integer', 'description' => 'How many generations up (default 4, max 12)')), 'required' => array('id')),
		'run' => 'pgv_mcp_tool_get_ancestors'),
	'get_descendants' => array(
		'title' => 'Descendants',
		'description' => 'A person\'s descendants as a tree: each person with their spouses and, under each spouse, their children.',
		'input' => array('type' => 'object', 'properties' => array('id' => $id,
			'generations' => array('type' => 'integer', 'description' => 'How many generations down (default 3, max 8)')), 'required' => array('id')),
		'run' => 'pgv_mcp_tool_get_descendants'),
	'get_relationship' => array(
		'title' => 'Relationship',
		'description' => 'How two people are related: the shortest chain of parent, child, sibling and spouse links between them, and a description such as "father\'s sister\'s son".',
		'input' => array('type' => 'object', 'properties' => array(
			'from' => array('type' => 'string', 'description' => 'Person id the description starts from'),
			'to' => array('type' => 'string', 'description' => 'Person id it ends at'),
			'through_spouses' => array('type' => 'boolean', 'description' => 'Also follow marriages (default true)')), 'required' => array('from', 'to')),
		'run' => 'pgv_mcp_tool_get_relationship'),
	'get_anniversaries' => array(
		'title' => 'Anniversaries',
		'description' => 'Birthdays, wedding anniversaries and death anniversaries in a range of days, with how many years ago.',
		'input' => array('type' => 'object', 'properties' => array(
			'start' => array('type' => 'string', 'description' => 'First day, YYYY-MM-DD (default today)'),
			'days' => array('type' => 'integer', 'description' => 'How many days (default 7, max 366)'),
			'events' => array('type' => 'array', 'items' => array('type' => 'string', 'enum' => array('BIRT', 'MARR', 'DEAT')), 'description' => 'Which kinds (default all three)'),
			'living_only' => array('type' => 'boolean', 'description' => 'Only people believed living, and marriages of two living people (default false)'))),
		'run' => 'pgv_mcp_tool_get_anniversaries'),
	'search_places' => array(
		'title' => 'Places',
		'description' => 'Find places by name (Polish letters optional) and the people and families with events there.',
		'input' => array('type' => 'object', 'properties' => array(
			'query' => array('type' => 'string', 'description' => 'Place name, e.g. "Doliwy"'),
			'limit' => array('type' => 'integer', 'description' => 'At most this many people and families per place (default 50, max 300)')), 'required' => array('query')),
		'run' => 'pgv_mcp_tool_search_places'),
	'get_record' => array(
		'title' => 'Source, note or photo',
		'description' => 'A source (S…), note (N…), repository (R…) or photo/document (M…), with the people and families linked to it. Person and family ids are answered as get_person and get_family.',
		'input' => array('type' => 'object', 'properties' => array('id' => $id), 'required' => array('id')),
		'run' => 'pgv_mcp_tool_get_record'),
	);
}

function pgv_mcp_tool_tree_info($args) {
	global $TBLPREFIX, $PEDIGREE_ROOT_ID;
	$count = function ($table, $col) use ($TBLPREFIX) {
		return (int)PGV_DB::prepare("SELECT COUNT(*) FROM {$TBLPREFIX}{$table} WHERE {$col}=?")->execute(array(PGV_GED_ID))->fetchOne();
	};
	$surnames = array();
	$rows = PGV_DB::prepare("SELECT n_surn, COUNT(DISTINCT n_id) AS c FROM {$TBLPREFIX}name WHERE n_file=? AND n_type='NAME' AND n_surn NOT IN ('', '@N.N.') GROUP BY n_surn ORDER BY c DESC, n_surn LIMIT 25")
		->execute(array(PGV_GED_ID))->fetchAll();
	foreach ($rows as $r) $surnames[] = array('surname' => $r->n_surn, 'people' => (int)$r->c);
	$root = PGV_USER_ROOT_ID ? PGV_USER_ROOT_ID : $PEDIGREE_ROOT_ID;
	$me = PGV_USER_GEDCOM_ID ? pgv_mcp_brief(PGV_USER_GEDCOM_ID) : null;
	return array(
		'title' => pgv_mcp_text(get_gedcom_setting(PGV_GED_ID, 'title')) ?: PGV_GEDCOM,
		'counts' => array('people' => $count('individuals', 'i_file'), 'families' => $count('families', 'f_file'),
			'sources' => $count('sources', 's_file'), 'photos_and_documents' => $count('media', 'm_gedfile')),
		'acting_as' => array('account' => PGV_USER_NAME, 'person' => $me,
			'sees_living_people' => (bool)(PGV_USER_ACCESS_LEVEL <= PGV_PRIV_USER)),
		'start_person' => $root ? pgv_mcp_brief($root) : null,
		'common_surnames' => $surnames,
	);
}

function pgv_mcp_tool_search_people($args) {
	global $TBLPREFIX;
	$q = pgv_mcp_str($args, 'query');
	$limit = pgv_mcp_int($args, 'limit', 25, 1, 200);
	$from = isset($args['born_from']) ? pgv_mcp_int($args, 'born_from', 0, -9999, 9999) : null;
	$to = isset($args['born_to']) ? pgv_mcp_int($args, 'born_to', 0, -9999, 9999) : null;
	if (preg_match('/^'.PGV_REGEX_XREF.'$/i', $q) && ($p = Person::getInstance(strtoupper($q)))) {
		return array('people' => array(pgv_mcp_brief($p)), 'more' => false);
	}
	$words = array_filter(preg_split('/[\s,]+/u', pgv_mcp_fold($q)));
	$hits = array();
	$rows = PGV_DB::prepare("SELECT n_id, n_full FROM {$TBLPREFIX}name WHERE n_file=?")->execute(array(PGV_GED_ID))->fetchAll();
	foreach ($rows as $r) {
		$name = pgv_mcp_fold(str_replace(array('@N.N.', '@P.N.'), '', $r->n_full));
		$all = true;
		foreach ($words as $w) if (strpos($name, $w) === false) { $all = false; break; }
		if ($all) $hits[$r->n_id] = true;
	}
	$people = array();
	foreach (array_keys($hits) as $x) {
		$p = Person::getInstance($x);
		if (!$p || !$p->canDisplayName()) continue;
		$b = pgv_mcp_brief($p);
		if ($from !== null || $to !== null) {
			$y = null;
			if (isset($b['birth']['date'])) { $d = new GedcomDate($b['birth']['date']); if ($d->isOK()) $y = $d->gregorianYear(); }
			if ($y === null || ($from !== null && $y < $from) || ($to !== null && $y > $to)) continue;
		}
		$people[] = $b;
	}
	usort($people, function ($a, $b) { return strcoll(pgv_mcp_fold($a['name']), pgv_mcp_fold($b['name'])); });
	return array('people' => array_slice($people, 0, $limit), 'found' => count($people), 'more' => count($people) > $limit);
}

function pgv_mcp_tool_get_person($args) {
	$p = pgv_mcp_person(pgv_mcp_xref($args, 'id', 'I'));
	$out = pgv_mcp_brief($p);
	$out['page_url'] = pgv_mcp_site_url().'individual.php?pid='.$p->getXref().'&ged='.rawurlencode(PGV_GEDCOM);
	if (!empty($out['private'])) return $out;
	$names = array();
	foreach ($p->getAllNames() as $n) {
		$names[] = array('type' => $n['type'] == 'NAME' ? 'name' : ($n['type'] == '_MARNM' ? 'married name' : pgv_mcp_label($n['type'])), 'name' => pgv_mcp_text($n['full']));
	}
	if (count($names) > 1) $out['names'] = $names;
	if ($p->canDisplayDetails()) {
		list($facts, $notes, $sources, $media) = pgv_mcp_facts($p, array('NAME', 'SEX', 'FAMS', 'FAMC', 'CHAN', '_UID', 'RIN', 'RFN', 'AFN', '_TODO', 'ADOP_', 'SUBM'));
		$out['events'] = $facts;
		if ($notes) $out['notes'] = $notes;
		if ($sources) $out['sources'] = $sources;
		if ($media) $out['media'] = $media;
	}
	$out['parents'] = array();
	foreach (pgv_mcp_links($p, 'FAMC') as $fam) {
		$f = Family::getInstance($fam);
		if (!$f) continue;
		list($h, $w) = pgv_mcp_parents($fam);
		$pedi = preg_match('/\n1 FAMC @'.$fam.'@\s*\n2 PEDI (\w+)/', $p->getGedcomRecord(), $m) ? strtolower($m[1]) : null;
		$entry = array('family' => $fam, 'father' => $h ? pgv_mcp_brief($h) : null, 'mother' => $w ? pgv_mcp_brief($w) : null);
		if ($pedi && $pedi != 'birth') $entry['pedigree'] = $pedi;
		$entry['siblings'] = array_values(array_map('pgv_mcp_brief', array_diff(pgv_mcp_links($f, 'CHIL'), array($p->getXref()))));
		$out['parents'][] = $entry;
	}
	$out['spouses'] = array();
	foreach (pgv_mcp_links($p, 'FAMS') as $fam) {
		$f = Family::getInstance($fam);
		if ($f) $out['spouses'][] = pgv_mcp_family_summary($f, $p->getXref());
	}
	return $out;
}

function pgv_mcp_tool_get_family($args) {
	$x = pgv_mcp_xref($args, 'id', 'F');
	$f = pgv_mcp_family($x);
	if (!pgv_mcp_can_follow($x, 'FAM')) return array('id' => $x, 'private' => true);
	$out = pgv_mcp_family_summary($f);
	if ($f->canDisplayDetails()) {
		list(, $notes, $sources, $media) = pgv_mcp_facts($f, array('HUSB', 'WIFE', 'CHIL', 'CHAN', '_UID', 'RIN'));
		if ($notes) $out['notes'] = $notes;
		if ($sources) $out['sources'] = $sources;
		if ($media) $out['media'] = $media;
	}
	$out['page_url'] = pgv_mcp_site_url().'family.php?famid='.$x.'&ged='.rawurlencode(PGV_GEDCOM);
	return $out;
}

/** "father's mother" for an ahnentafel number. */
function pgv_mcp_sosa_relation($n) {
	if ($n == 1) return 'self';
	$bits = substr(decbin($n), 1);
	$parts = array();
	foreach (str_split($bits) as $b) $parts[] = $b == '0' ? 'father' : 'mother';
	return implode("'s ", $parts);
}

function pgv_mcp_tool_get_ancestors($args) {
	$root = pgv_mcp_person(pgv_mcp_xref($args, 'id', 'I'));
	$gens = pgv_mcp_int($args, 'generations', 4, 1, 12);
	$list = array();
	$level = array(1 => $root->getXref());
	$seen = array();
	for ($g = 0; $g <= $gens && $level; $g++) {
		$next = array();
		foreach ($level as $n => $x) {
			$b = pgv_mcp_brief($x);
			$repeat = isset($seen[$x]);
			$list[] = array('number' => $n, 'generation' => $g, 'relation' => pgv_mcp_sosa_relation($n)) + $b + ($repeat ? array('also_number' => $seen[$x]) : array());
			if ($repeat) continue;
			$seen[$x] = $n;
			if ($g == $gens) continue;
			$p = Person::getInstance($x);
			$fams = $p ? pgv_mcp_links($p, 'FAMC') : array();
			if (!$fams) continue;
			$fam = $fams[0];
			if ($p) {
				// the birth family first, as the pedigree chart does
				foreach ($fams as $f) {
					if (!preg_match('/\n1 FAMC @'.$f.'@\s*\n2 PEDI (?!birth)/i', $p->getGedcomRecord())) { $fam = $f; break; }
				}
			}
			list($h, $w) = pgv_mcp_parents($fam);
			if ($h) $next[2 * $n] = $h;
			if ($w) $next[2 * $n + 1] = $w;
		}
		ksort($next);
		$level = $next;
	}
	return array('person' => pgv_mcp_brief($root), 'generations' => $gens, 'ancestors' => $list);
}

function pgv_mcp_tool_get_descendants($args) {
	$root = pgv_mcp_person(pgv_mcp_xref($args, 'id', 'I'));
	$gens = pgv_mcp_int($args, 'generations', 3, 1, 8);
	$count = 0;
	$walk = function ($x, $g, $path) use (&$walk, $gens, &$count) {
		$count++;
		$node = pgv_mcp_brief($x);
		$p = Person::getInstance($x);
		if (!$p || $g >= $gens || $count > 2000 || isset($path[$x])) return $node;
		$path[$x] = true;
		foreach (pgv_mcp_links($p, 'FAMS') as $fam) {
			$f = Family::getInstance($fam);
			if (!$f) continue;
			list($h, $w) = pgv_mcp_parents($fam);
			$spouse = $h == $x ? $w : $h;
			$children = array();
			foreach (pgv_mcp_links($f, 'CHIL') as $c) $children[] = $walk($c, $g + 1, $path);
			$node['families'][] = array('family' => $fam, 'spouse' => $spouse ? pgv_mcp_brief($spouse) : null, 'children' => $children);
		}
		return $node;
	};
	$tree = $walk($root->getXref(), 0, array());
	return array('generations' => $gens, 'people' => $count, 'truncated' => $count > 2000, 'tree' => $tree);
}

function pgv_mcp_tool_get_relationship($args) {
	$a = pgv_mcp_xref($args, 'from', 'I');
	$b = pgv_mcp_xref($args, 'to', 'I');
	pgv_mcp_person($a);
	pgv_mcp_person($b);
	$spouses = !isset($args['through_spouses']) || $args['through_spouses'];
	if ($a == $b) return array('from' => pgv_mcp_brief($a), 'to' => pgv_mcp_brief($b), 'description' => 'the same person');
	$node = get_relationship($a, $b, $spouses, 0, true);
	if (!$node || empty($node['path'])) return array('from' => pgv_mcp_brief($a), 'to' => pgv_mcp_brief($b), 'related' => false);
	$words = array(
		'parent' => array('M' => 'father', 'F' => 'mother', 'U' => 'parent'),
		'child' => array('M' => 'son', 'F' => 'daughter', 'U' => 'child'),
		'sibling' => array('M' => 'brother', 'F' => 'sister', 'U' => 'sibling'),
		'spouse' => array('M' => 'husband', 'F' => 'wife', 'U' => 'spouse'),
	);
	$steps = array();
	$desc = array();
	foreach ($node['path'] as $i => $x) {
		$brief = pgv_mcp_brief($x);
		if ($i == 0) { $steps[] = $brief; continue; }
		$rel = $node['relations'][$i] ?? '';
		$sex = isset($brief['sex']) && in_array($brief['sex'], array('M', 'F')) ? $brief['sex'] : 'U';
		$word = isset($words[$rel]) ? $words[$rel][$sex] : $rel;
		$steps[] = array('is_previous_persons' => $word) + $brief;
		$desc[] = $word;
	}
	return array('from' => pgv_mcp_brief($a), 'to' => pgv_mcp_brief($b), 'related' => true,
		'description' => implode("'s ", $desc), 'steps' => $steps);
}

function pgv_mcp_tool_get_anniversaries($args) {
	$start = pgv_mcp_str($args, 'start', false);
	if ($start === '') $start = date('Y-m-d');
	if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $start, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
		throw new PgvMcpToolError('start must be a date, YYYY-MM-DD');
	}
	$days = pgv_mcp_int($args, 'days', 7, 1, 366);
	$kinds = isset($args['events']) && is_array($args['events']) ? array_values(array_intersect(array('BIRT', 'MARR', 'DEAT'), $args['events'])) : array('BIRT', 'MARR', 'DEAT');
	if (!$kinds) throw new PgvMcpToolError('events must hold BIRT, MARR or DEAT');
	$living = !empty($args['living_only']);
	$jd0 = GregorianDate::YMDtoJD((int)$m[1], (int)$m[2], (int)$m[3]);
	$out = array();
	for ($jd = $jd0; $jd < $jd0 + $days; $jd++) {
		$day = new GregorianDate($jd);
		foreach (get_anniversary_events($jd, implode(',', $kinds)) as $ev) {
			if (!in_array($ev['fact'], $kinds) || !$ev['record'] || !$ev['record']->canDisplayDetails()) continue;
			$item = array('day' => sprintf('%04d-%02d-%02d', $day->y, $day->m, $day->d), 'event' => $ev['fact'], 'label' => pgv_mcp_label($ev['fact']),
				'years' => $ev['anniv'] ?: null, 'date' => preg_match('/\n2 DATE (.+)/', $ev['factrec'], $dm) ? trim($dm[1]) : null);
			if ($ev['plac']) $item['place'] = $ev['plac'];
			if ($ev['objtype'] == 'INDI') {
				$b = pgv_mcp_brief($ev['record']);
				if ($living && empty($b['living'])) continue;
				$item['person'] = $b;
			} else {
				list($h, $w) = pgv_mcp_parents($ev['id']);
				$hb = $h ? pgv_mcp_brief($h) : null;
				$wb = $w ? pgv_mcp_brief($w) : null;
				if ($living && (empty($hb['living']) || empty($wb['living']))) continue;
				$item['family'] = $ev['id'];
				$item['husband'] = $hb;
				$item['wife'] = $wb;
			}
			$out[] = $item;
		}
	}
	return array('start' => $start, 'days' => $days, 'anniversaries' => $out);
}

function pgv_mcp_tool_search_places($args) {
	global $TBLPREFIX;
	$q = pgv_mcp_fold(pgv_mcp_str($args, 'query'));
	$limit = pgv_mcp_int($args, 'limit', 50, 1, 300);
	$places = array();
	foreach (PGV_DB::prepare("SELECT p_id, p_place, p_parent_id FROM {$TBLPREFIX}places WHERE p_file=?")->execute(array(PGV_GED_ID))->fetchAll() as $r) {
		$places[$r->p_id] = $r;
	}
	$children = array();
	foreach ($places as $r) $children[$r->p_parent_id][] = $r->p_id;
	$full = function ($pid) use ($places) {
		$parts = array();
		for ($i = 0; $pid && isset($places[$pid]) && $i < 10; $i++) { $parts[] = $places[$pid]->p_place; $pid = $places[$pid]->p_parent_id; }
		return implode(', ', $parts);
	};
	$found = array();
	foreach ($places as $r) {
		$name = pgv_mcp_fold($r->p_place);
		if ($name === '' || strpos($name, $q) === false) continue;
		$found[] = array($name == $q ? 0 : 1, $r->p_id);
	}
	sort($found);
	$out = array();
	foreach (array_slice($found, 0, 20) as list(, $pid)) {
		$ids = array($pid);
		for ($i = 0; $i < count($ids) && $i < 5000; $i++) foreach ($children[$ids[$i]] ?? array() as $c) $ids[] = $c;
		$gids = PGV_DB::prepare("SELECT DISTINCT pl_gid FROM {$TBLPREFIX}placelinks WHERE pl_file=? AND pl_p_id IN (".implode(',', array_map('intval', $ids)).")")
			->execute(array(PGV_GED_ID))->fetchOneColumn();
		$people = $families = array();
		foreach ($gids as $g) {
			$r = pgv_mcp_record($g);
			if (!$r || !$r->canDisplayDetails()) continue;
			if ($r->getType() == 'INDI') $people[] = pgv_mcp_brief($r);
			elseif ($r->getType() == 'FAM') { list($h, $w) = pgv_mcp_parents($g); $families[] = array('id' => $g, 'husband' => $h ? pgv_mcp_brief($h) : null, 'wife' => $w ? pgv_mcp_brief($w) : null); }
		}
		$entry = array('place' => $full($pid), 'people_count' => count($people), 'families_count' => count($families),
			'people' => array_slice($people, 0, $limit), 'families' => array_slice($families, 0, $limit));
		if (!empty($children[$pid])) $entry['contains'] = count($children[$pid]).' smaller places';
		$out[] = $entry;
	}
	return array('places' => $out, 'found' => count($found), 'more' => count($found) > 20);
}

function pgv_mcp_tool_get_record($args) {
	$x = pgv_mcp_xref($args, 'id');
	if ($x[0] == 'I') return pgv_mcp_tool_get_person($args);
	if ($x[0] == 'F') return pgv_mcp_tool_get_family($args);
	$r = pgv_mcp_record($x);
	if (!$r) throw new PgvMcpToolError("No record $x");
	$type = $r->getType();
	if (!displayDetailsById($x, $type)) return array('id' => $x, 'type' => $type, 'private' => true);
	$out = array('id' => $x, 'type' => $type);
	if ($type == 'NOTE') {
		$out += pgv_mcp_note($x);
	} elseif ($type == 'OBJE') {
		$out += (array)pgv_mcp_media_brief($x);
		list($facts, $notes, $sources) = pgv_mcp_facts($r, array('FILE', 'FORM', 'TITL', 'CHAN', '_UID', 'RIN', '_PRIM', '_THUM', '_SCBK', '_SSHOW', '_TYPE'));
		if ($facts) $out['facts'] = $facts;
		if ($notes) $out['notes'] = $notes;
		if ($sources) $out['sources'] = $sources;
	} else {
		$out['title'] = pgv_mcp_text($r->getFullName());
		list($facts, $notes, $sources, $media) = pgv_mcp_facts($r, array('TITL', 'CHAN', '_UID', 'RIN'));
		if ($facts) $out['facts'] = $facts;
		if ($notes) $out['notes'] = $notes;
		if ($sources) $out['sources'] = $sources;
		if ($media) $out['media'] = $media;
	}
	$out['linked_people'] = array_values(array_filter(array_map(function ($p) { return $p->canDisplayName() ? pgv_mcp_brief($p) : null; }, $r->fetchLinkedIndividuals())));
	$out['linked_families'] = array_values(array_map(function ($f) { return $f->getXref(); }, $r->fetchLinkedFamilies()));
	return $out;
}
