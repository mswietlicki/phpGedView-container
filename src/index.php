<?php
/**
 * MyGedView page allows a logged in user the abilty
 * to keep bookmarks, see a list of upcoming events, etc.
 *
 * phpGedView: Genealogy Viewer
 * Copyright (C) 2002 to 2023  PGV Development Team.  All rights reserved.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
 *
 * @package PhpGedView
 * @subpackage Display
 * @version $Id: index.php 7368 2023-07-14 15:40:06Z canajun2eh $
 */

define('PGV_SCRIPT_NAME', 'index.php');

if (!file_exists('./index/config.php')) {
		header('Location: install.php');	// config.php file is missing -- this must be a new install
		exit;
}

require './index/config.php';
require_once PGV_ROOT.'includes/index_cache.php';
require_once PGV_ROOT.'includes/functions/functions_print_facts.php';  //--needed for the expand url function in some of the blocks

if (!isset($CONFIGURED)) {
	print "Unable to include the config.php file.  Make sure that . is in your PHP include path in the php.ini file.";
	exit;
}

if (isset($_REQUEST['action'])) $action = $_REQUEST['action'];
if (isset($_REQUEST['ctype'])) $ctype = $_REQUEST['ctype'];
$message_id = safe_GET('message_id');
$gid = safe_POST("gid");
$favnote = safe_POST("favnote");
$favtype = safe_POST("favtype");
$url = safe_POST("url", PGV_REGEX_URL);
$favtitle = safe_POST("favtitle");
$fv_id = safe_GET("fv_id");
$news_id = safe_GET("news_id");

/**
 * Block definition array
 *
 * Each entry in this array consists of the following:
 *
 * $PGV_BLOCKS["function"]["name"]			displayable name of the block (text)
 * $PGV_BLOCKS["function"]["descr"]			name of the $pgv_lang variable where this block's description can be found
 * $PGV_BLOCKS["function"]["type"]			block type
 *											"gedcom":	Show only on main Welcome page
 *											"user":		Show only on user's MyGedView page
 *											"both":		Show on main Welcome page and on user's MyGedView page
 *											"neither":	Show on neither the Welcome page nor the MyGedView page (used only by getting_started block)
 * $PGV_BLOCKS["function"]["canconfig"]		can this block's default configuration be changed?
 * $PGV_BLOCKS["function"]["hidesearch"]	should this block be hidden from search engines?
 * $PGV_BLOCKS["function"]["config"]		array of this block's default configuration options
 *
 * "function", above, is the name of the function that produces the block's contents.  It is also the name of the
 * function that is used to configure the block.  This latter function name is derived from the "function" by
 * appending "_config".
 *
 * For instance, if "function" is "print_charts_block", the function for printing the main contents of the Charts block
 * is function print_charts_block() and the function for configuring that block is function print_charts_block_config().
 *
 * Note:  The "function" mentioned here is not actually used to manipulate the various blocks.  Instead, that task is done
 * by a different list of blocks described below.
 */

/**
 * Find all the blocks in the /blocks directory and populate the $PGV_BLOCKS array.  This also defines the two functions
 * that are used to produce the block's contents and to set the block's working configuration.
 *
 * Note: This exact code also appears in index_edit.php.  Do NOT put this code into a function.
 */

$PGV_BLOCKS = array();
$d = dir("blocks");
while (FALSE !== ($entry = $d->read())) {
	if (preg_match('~\.php$~i', $entry)) {
		require_once PGV_ROOT.'blocks/'.$entry;
	}
}
$d->close();
/**
 * End loading list of Blocks in the main /blocks directory
 *
 * As above, for each /modules/XX/blocks directory
 */
if (file_exists(PGV_ROOT.'modules')) {
	$dir = dir(PGV_ROOT.'modules');
	while (FALSE !== ($entry = $dir->read())) {
		if ((strstr($entry, ".") === FALSE) && ($entry!="CVS") && (stristr($entry, "svn") === FALSE)) {		// Look for plain names only
			$path = "{PGV_ROOT}modules/{$entry}/blocks";
			if (is_readable($path)) {
				$d = dir($path);
				while (FALSE !== ($entry = $d->read())) {
					if (preg_match('~\.php$~i', $entry)) {
						require_once $path.'/'.$entry;
					}
				}
				$d->close();
			}
		}
	}
}
/**
 * End loading list of Blocks in all /modules/XX/blocks directories
 */

$time = client_time();

if (!isset($action)) $action="";

//-- make sure that they have user status before they can use this page
//-- otherwise have them login again
if (!PGV_USER_ID) {
	if (!empty($ctype) && $ctype=="user") {
		header("Location: login.php?help_message=mygedview_login_help&url=".urlencode("index.php?ctype=user"));
		exit;
	} else {
		$ctype = 'gedcom';
	}
}

if (empty($ctype)) {
	if ($PAGE_AFTER_LOGIN == 'welcome') $ctype = 'gedcom';
	else $ctype = 'user';
}

if (PGV_USER_ID) {
	//-- add favorites action
	if ($action=="addfav" && !empty($gid)) {
		$gid = strtoupper($gid);
		$indirec = find_gedcom_record($gid, PGV_GED_ID);
		$ct = preg_match("/0 @(.*)@ (.*)/", $indirec, $match);
		if ($indirec && $ct>0) {
			$favorite = array();
			if (empty($favtype)) {
				if ($ctype=="user") $favtype = "user";
				else $favtype = "gedcom";
			}
			if ($favtype=="gedcom") {
				$favtype = $GEDCOM;
				$_SESSION['clearcache'] = true;
			}
			else $favtype=PGV_USER_NAME;
			$favorite["username"] = $favtype;
			$favorite["gid"] = $gid;
			$favorite["type"] = trim($match[2]);
			$favorite["file"] = $GEDCOM;
			$favorite["url"] = "";
			$favorite["note"] = $favnote;
			$favorite["title"] = "";
			addFavorite($favorite);
		}
	}
	if (($action=="addfav")&&(!empty($url))) {
		if (empty($favtitle)) $favtitle = $url;
		$favorite = array();
		if (!isset($favtype)) {
			if ($ctype=="user") $favtype = "user";
			else $favtype = "gedcom";
		}
		if ($favtype=="gedcom") {
			$favtype = $GEDCOM;
			$_SESSION['clearcache'] = true;
		}
		else $favtype=PGV_USER_NAME;
		$favorite["username"] = $favtype;
		$favorite["gid"] = "";
		$favorite["type"] = "URL";
		$favorite["file"] = $GEDCOM;
		$favorite["url"] = $url;
		$favorite["note"] = $favnote;
		$favorite["title"] = $favtitle;
		addFavorite($favorite);
	}
	if (($action=="deletefav")&&(!empty($fv_id))) {
		deleteFavorite($fv_id);
		if ($ctype=="gedcom") $_SESSION['clearcache'] = true;
	}
	else if ($action=="deletemessage") {
		if (isset($message_id)) {
			if (!is_array($message_id)) deleteMessage($message_id);
			else {
				foreach($message_id as $indexval => $mid) {
					if (isset($mid)) deleteMessage($mid);
				}
			}
			if ($ctype=="gedcom") $_SESSION['clearcache'] = true;
		}
	}
	else if (($action=="deletenews")&&(isset($news_id))) {
		deleteNews($news_id);
		if ($ctype=="gedcom") $_SESSION['clearcache'] = true;
	}
}

/*-- get the blocks list
 * The blocks list consists of two arrays of block names and their current configurations.
 *
 * The two arrays define which blocks should be printed on the left (index: "main") or the
 * right (index: "right") of the Welcome and the Portal pages.
 *
 * Within each list, the order of the entries defines the order in which the blocks should
 * appear on the left or the right side of the page.  Any given block can appear more than 
 * once, and it can also appear on both sides of the page. 
 */
if ($ctype=="user") {
	$ublocks = getBlocks(PGV_USER_NAME);
	if ((count($ublocks["main"])==0) && (count($ublocks["right"])==0)) {
		$ublocks["main"] = array();
		$ublocks["main"][] = array("print_todays_events", $PGV_BLOCKS["print_todays_events"]["config"]);
		$ublocks["main"][] = array("print_user_messages", $PGV_BLOCKS["print_user_messages"]["config"]);
		$ublocks["main"][] = array("print_user_favorites", $PGV_BLOCKS["print_user_favorites"]["config"]);

		$ublocks["right"] = array();
		$ublocks["right"][] = array("print_welcome_block", $PGV_BLOCKS["print_welcome_block"]["config"]);
		if ($MULTI_MEDIA) {			// Is this feature enabled?
			$ublocks["right"][] = array("print_random_media", $PGV_BLOCKS["print_random_media"]["config"]);
		}
		$ublocks["right"][] = array("print_upcoming_events", $PGV_BLOCKS["print_upcoming_events"]["config"]);
		$ublocks["right"][] = array("print_logged_in_users", $PGV_BLOCKS["print_logged_in_users"]["config"]);
	}
}
else {
	$ublocks = getBlocks($GEDCOM);
	if ((count($ublocks["main"])==0) && (count($ublocks["right"])==0)) {
		$ublocks["main"] = array();
		$ublocks["main"][] = array("print_block_cookie_policy", $PGV_BLOCKS["print_block_cookie_policy"]["config"]);
		$ublocks["main"][] = array("print_gedcom_stats", $PGV_BLOCKS["print_gedcom_stats"]["config"]);
		$ublocks["main"][] = array("print_gedcom_news", $PGV_BLOCKS["print_welcome_block"]["config"]);
		$ublocks["main"][] = array("print_gedcom_favorites", $PGV_BLOCKS["print_gedcom_news"]["config"]);
		$ublocks["main"][] = array("review_changes_block", $PGV_BLOCKS["review_changes_block"]["config"]);

		$ublocks["right"] = array();
		$ublocks["right"][] = array("print_gedcom_block", $PGV_BLOCKS["print_gedcom_block"]["config"]);
		if ($MULTI_MEDIA) {			// Is this feature enabled?
			$ublocks["right"][] = array("print_random_media", $PGV_BLOCKS["print_random_media"]["config"]);
		}
		$ublocks["right"][] = array("print_todays_events", $PGV_BLOCKS["print_todays_events"]["config"]);
		$ublocks["right"][] = array("print_logged_in_users", $PGV_BLOCKS["print_logged_in_users"]["config"]);
	}
}

//-- Set some behaviour controls that depend on which blocks are selected
$welcome_block_present = false;		// If this block is present, don't show "configure" link at bottom of Welcome page
$gedcom_block_present = false;		// If this block is present, don't show "configure" link at bottom of MyGedView page
foreach($ublocks["main"] as $block) {
	if ($block[0]=="print_welcome_block") $welcome_block_present = true;
	if ($block[0]=="print_gedcom_block") $gedcom_block_present = true;
}
foreach($ublocks["right"] as $block) {
	if ($block[0]=="print_welcome_block") $welcome_block_present = true;
	if ($block[0]=="print_gedcom_block") $gedcom_block_present = true;
}

//-- clear the GEDCOM cache files
if (!empty($_SESSION['clearcache'])) {
	$_SESSION['clearcache'] = false;
	clearCache();
}

// We have finished writing to $_SESSION, so release the lock
session_write_close();

//-- handle block AJAX calls
/**
 * In order for a block to make an AJAX call the following request parameters must be set
 * block = the method name of the block to call (e.g. 'print_random_media')
 * side = the side of the page the block is on (e.g. 'main' or 'right')
 * bindex = the number of the block on that side, first block = 0
 */
if ($action=="ajax") {
	header("Content-Type: text/html; charset=$CHARACTER_SET");
	//--  if a block wasn't sent then exit with nothing
	if (!isset($_REQUEST['block'])) {
		print "Block not sent";
		exit;
	}
	$block = $_REQUEST['block'];
	//-- set which side the block is on
	$side = "main";
	if (isset($_REQUEST['side'])) $side = $_REQUEST['side'];
	//-- get the block number
	if (isset($_REQUEST['bindex'])) {
		if (isset($ublocks[$side][$_REQUEST['bindex']])) {
			$blockval = $ublocks[$side][$_REQUEST['bindex']];
			if ($blockval[0]==$block && array_key_exists($blockval[0], $PGV_BLOCKS)) {
				if ($side=="main") $limitHeight = "false";
				else $limitHeight = "true";
				if (array_key_exists($blockval[0], $PGV_BLOCKS)) {
					if (!($SEARCH_SPIDER && $PGV_BLOCKS[$blockval[0]]['hidesearch'])) {
						// We're not dealing with a search engine, or block can be shown to search engines
						if (!loadCachedBlock($blockval, $side.$_REQUEST['bindex'])) {	// Try to load this block from cache
							// This block was not found in the cache
							$blockval[1] = validateConfig($blockval[0], $blockval[1]);		// Make SURE that this block's configuration is OK
							ob_start();
							eval($blockval[0]."($limitHeight, \$blockval[1], \"$side\", ".$_REQUEST['bindex'].");");
							$content = ob_get_contents();
							saveCachedBlock($blockval, $side.$_REQUEST['bindex'], $content);
							ob_end_flush();
						}
					}
				}
				if (PGV_DEBUG) {
					echo execution_stats();
				}
				if (PGV_DEBUG_SQL) {
					echo PGV_DB::getQueryLog();
				}
				exit;
			}
		}
	}

	//-- not sure which block to call so call the first one we find
	foreach($ublocks["main"] as $bindex=>$blockval) {
		if ($blockval[0]==$block && array_key_exists($blockval[0], $PGV_BLOCKS)) {
			if (!($SEARCH_SPIDER && $PGV_BLOCKS[$blockval[0]]['hidesearch'])) {
				// We're not dealing with a search engine, or block can be shown to search engines
				$blockval[1] = validateConfig($blockval[0], $blockval[1]);		// Make SURE that this block's configuration is OK
				eval($blockval[0]."(false, \$blockval[1], \"main\", $bindex);");
			}
		}
	}
	foreach($ublocks["right"] as $bindex=>$blockval) {
		if ($blockval[0]==$block && array_key_exists($blockval[0], $PGV_BLOCKS)) {
			if (!($SEARCH_SPIDER && $PGV_BLOCKS[$blockval[0]]['hidesearch'])) {
				// We're not dealing with a search engine, or block can be shown to search engines
				$blockval[1] = validateConfig($blockval[0], $blockval[1]);		// Make SURE that this block's configuration is OK
				eval($blockval[0]."(true, \$blockval[1], \"right\", $bindex);");
			}
		}
	}
	exit;
}
//-- end of ajax call handler

if ($ctype=="user") {
	$helpindex = "index_myged_help";
	print_header($pgv_lang["mygedview"]);
} else {
	print_header(get_gedcom_setting(PGV_GED_ID, 'title'));
}

if (PGV_USE_LIGHTBOX) {
	require PGV_ROOT.'modules/lightbox/lb_defaultconfig.php';
	require PGV_ROOT.'modules/lightbox/functions/lb_call_js.php';
}

echo PGV_JS_START;
?>
	function refreshpage() {
		window.location = 'index.php?ctype=<?php print $ctype; ?>';
	}
	function addnews(uname) {
		window.open('editnews.php?username='+uname, '_blank', 'top=50,left=50,width=600,height=500,resizable=1,scrollbars=1');
	}
	function editnews(news_id) {
		window.open('editnews.php?news_id='+news_id, '_blank', 'top=50,left=50,width=600,height=500,resizable=1,scrollbars=1');
	}
	var pastefield;
	function paste_id(value) {
		pastefield.value=value;
	}
/**
 * blocks may use this JS function to update themselves using AJAX technology
 * @param string targetId	the id of the block to target the results too
 * @param string block 	the method name of the block to call (e.g. 'print_random_media')
 * @param string side 	the side of the page the block is on (e.g. 'main' or 'right')
 * @param int bindex 	the number of the block on that side, first block = 0
 * @param string ctype 	shows whether block is on Welcome or MyGedView page ('gedcom' or 'user')
 * @param boolean loading  Whether or not to show the loading message
 */
	function ajaxBlock(targetId, block, side, bindex, ctype, loading) {
		target = document.getElementById(targetId);
		if (!target) return false;

		target.style.height = (target.offsetHeight) + "px";
		if (loading) target.innerHTML = "<br /><br /><?php print $pgv_lang['loading']; ?><br /><br />";

		var oXmlHttp = createXMLHttp();
		link = "index.php?action=ajax&block="+block+"&side="+side+"&bindex="+bindex+"&ctype="+ctype;
		oXmlHttp.open("get", link, true);
		oXmlHttp.onreadystatechange=function()
		{
			if (oXmlHttp.readyState==4)
 			{
 				target.innerHTML = oXmlHttp.responseText;
 				target.style.height = 'auto';
 			}
		};
 		oXmlHttp.send(null);
 		return false;
	}
<?php
echo PGV_JS_END;
//-- start of main content section
print "<table width=\"100%\"><tr><td>";		// This is needed so that page footers print in the right place
if ($ctype=="user") {
	print "<div align=\"center\" style=\"width: 99%;\">";
	print "<h1>".$pgv_lang["mygedview"]."</h1>";
	print $pgv_lang["mygedview_desc"];
	print "<br /><br /></div>";
}
if (count($ublocks["main"])!=0) {
	if (count($ublocks["right"])!=0) print "<div id=\"index_main_blocks\">";
	else print "<div id=\"index_full_blocks\">";
	echo '<script src="js/jquery/jquery.min.js" type="text/javascript"></script>';
	echo '<script type="text/javascript">jQuery.noConflict();</script>';
	foreach($ublocks["main"] as $bindex=>$block) {
		if (PGV_DEBUG) echo execution_stats();
		if (array_key_exists($block[0], $PGV_BLOCKS)) {
			if (!($SEARCH_SPIDER && $PGV_BLOCKS[$block[0]]['hidesearch'])) {
				// We're not dealing with a search engine, or block can be shown to search engines
				if (!loadCachedBlock($block, "main".$bindex)) {		// Try to load this block from cache
					// This block was not found in the cache
					$url="index.php?action=ajax&block={$block[0]}&side=main&bindex={$bindex}&ctype={$ctype}";
					if ($SEARCH_SPIDER || PGV_DEBUG) {
						// Search spiders get the blocks directly
						$block[1] = validateConfig($block[0], $block[1]);		// Make SURE that this block's configuration is OK
						ob_start();
						eval($block[0]."(false, \$block[1], \"main\", $bindex);");
						$content = ob_get_contents();
						$temp = $SEARCH_SPIDER;
						$SEARCH_SPIDER = false;
						saveCachedBlock($block, "main".$bindex, $content);
						$SEARCH_SPIDER = $temp;
						ob_end_flush();
					} else {
						// Interactive users get the blocks via ajax
						echo '<div id="block_main_', $bindex, '"><img src="images/loading.gif" alt="', htmlspecialchars($pgv_lang["loading"]),  '"/></div>';
						echo PGV_JS_START, "jQuery('#block_main_{$bindex}').load('{$url}');", PGV_JS_END;
					}
				}
			}
		}
	}
	print "</div>";
}
//-- end of main content section

//-- start of blocks section
if (count($ublocks["right"])!=0) {
	if (count($ublocks["main"])!=0) print "<div id=\"index_small_blocks\">";
	else print "<div id=\"index_full_blocks\">";
	foreach($ublocks["right"] as $bindex=>$block) {
		if (PGV_DEBUG) echo execution_stats();
		if (array_key_exists($block[0], $PGV_BLOCKS)) {
			if (!($SEARCH_SPIDER && $PGV_BLOCKS[$block[0]]['hidesearch'])) {
				// We're not dealing with a search engine, or block can be shown to search engines
				if (!loadCachedBlock($block, "right".$bindex)) {	// Try to load this block from cache
					// This block was not found in the cache
					$url="index.php?action=ajax&block={$block[0]}&side=right&bindex={$bindex}&ctype={$ctype}";
					if ($SEARCH_SPIDER || PGV_DEBUG) {
						// Search spiders get the blocks directly
						$block[1] = validateConfig($block[0], $block[1]);		// Make SURE that this block's configuration is OK
						ob_start();
						eval($block[0]."(true, \$block[1], \"right\", $bindex);");
						$content = ob_get_contents();
						saveCachedBlock($block, "right".$bindex, $content);
						ob_end_flush();
					} else {
						// Interactive users get the blocks via ajax
						echo '<div id="block_right_', $bindex, '"><img src="images/loading.gif" alt="', htmlspecialchars($pgv_lang["loading"]),  '"/></div>';
						echo PGV_JS_START, "jQuery('#block_right_{$bindex}').load('{$url}');", PGV_JS_END;
					}
				}
			}
		}
	}
	print "</div>";
}
//-- end of blocks section

print "</td></tr></table><br />";		// Close off that table

if ($ctype=="user" && !$welcome_block_present && !$SEARCH_SPIDER) {
	print "<div align=\"center\" style=\"width: 99%;\">";
	print_help_link("mygedview_customize_help", "qm");
	print "<a href=\"javascript:;\" onclick=\"window.open('index_edit.php?name=".PGV_USER_NAME."&ctype=user', '_blank', 'top=50,left=10,width=600,height=500,scrollbars=1,resizable=1');\"><button type='button'>".$pgv_lang["customize_page"]."</button></a>";
	print "</div>";
}
if ($ctype=="gedcom" && !$gedcom_block_present && !$SEARCH_SPIDER) {
	if (PGV_USER_IS_ADMIN) {
		print "<div align=\"center\" style=\"width: 99%;\">";
		print "<a href=\"javascript:;\" onclick=\"window.open('".encode_url("index_edit.php?name={$GEDCOM}&ctype=gedcom", false)."', '_blank', 'top=50,left=10,width=600,height=500,scrollbars=1,resizable=1');\">".$pgv_lang["customize_gedcom_page"]."</a>";
		print "</div>";
	}
}

print_footer();
?>
