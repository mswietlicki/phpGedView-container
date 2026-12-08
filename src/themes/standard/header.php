<?php
/**
 * Header for Standard theme
 *
 * PhpGedView: Genealogy Viewer
 * Copyright (C) 2002 to 2022  PGV Development Team.  All rights reserved.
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
 * @subpackage Themes
 * @version $Id: header.php 7357 2022-11-08 00:10:56Z canajun2eh $
 */

if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=<?php echo $CHARACTER_SET; ?>" />
		<?php if (isset($_GET["pgvaction"]) && $_GET["pgvaction"]=="places_edit") { ?>
			<meta http-equiv="X-UA-Compatible" content="IE=EmulateIE7" /> <?php }
		?>
		<link rel="shortcut icon" href="<?php echo $FAVICON; ?>" type="image/x-icon" />

		<title><?php echo $title; ?></title>
		<?php if ($ENABLE_RSS && !$REQUIRE_AUTHENTICATION){ ?>
			<link href="<?php echo encode_url("{$SERVER_URL}rss.php?ged={$GEDCOM}"); ?>" rel="alternate" type="<?php echo $applicationType; ?>" title="<?php echo htmlspecialchars($GEDCOM_TITLE); ?>" />
		<?php } ?>
		<link rel="stylesheet" href="<?php echo $stylesheet; ?>" type="text/css" media="all" />
		<?php if ((!empty($rtl_stylesheet))&&($TEXT_DIRECTION=="rtl")) {?> <link rel="stylesheet" href="<?php echo $rtl_stylesheet; ?>" type="text/css" media="all" /> <?php } ?>
		<?php
		// Additional css files required (Only if Lightbox installed)
		if (PGV_USE_LIGHTBOX) {
			if ($TEXT_DIRECTION=='rtl') {
				echo '<link rel="stylesheet" href="modules/lightbox/css/clearbox_music_RTL.css" type="text/css" />';
				echo '<link rel="stylesheet" href="modules/lightbox/css/album_page_RTL_ff.css" type="text/css" media="screen" />';
			} else {
				echo '<link rel="stylesheet" href="modules/lightbox/css/clearbox_music.css" type="text/css" />';
				echo '<link rel="stylesheet" href="modules/lightbox/css/album_page.css" type="text/css" media="screen" />';
			}
		} ?>

	<link rel="stylesheet" href="<?php echo $print_stylesheet; ?>" type="text/css" media="print" />
	<?php if ($BROWSERTYPE == "msie") { ?>
	<style type="text/css">
		FORM { margin-top: 0px; margin-bottom: 0px; }
	</style>
	<?php }
	if (!$PRINTER_FRIENDLY && $COMPLETE_HEADER) { ?>
		<?php if (!empty($META_AUTHOR)) { ?><meta name="author" content="<?php echo htmlspecialchars($META_AUTHOR); ?>" /><?php } ?>
		<?php if (!empty($META_PUBLISHER)) { ?><meta name="publisher" content="<?php echo htmlspecialchars($META_PUBLISHER); ?>" /><?php } ?>
		<?php if (!empty($META_COPYRIGHT)) { ?><meta name="copyright" content="<?php echo htmlspecialchars($META_COPYRIGHT); ?>" /><?php } ?>
		<meta name="keywords" content="<?php echo htmlspecialchars($META_KEYWORDS); ?>" />
		<?php if (!empty($META_DESCRIPTION)) {?><meta name="description" content="<?php echo htmlspecialchars($META_DESCRIPTION); ?>" /><?php } ?>
		<?php if (!empty($META_PAGE_TOPIC)) {?><meta name="page-topic" content="<?php echo htmlspecialchars($META_PAGE_TOPIC); ?>" /><?php } ?>
		<?php if (!empty($META_AUDIENCE)) {?><meta name="audience" content="<?php echo htmlspecialchars($META_AUDIENCE); ?>" /><?php } ?>
		<?php if (!empty($META_PAGE_TYPE)) {?><meta name="page-type" content="<?php echo htmlspecialchars($META_PAGE_TYPE); ?>" /><?php } ?>
		<?php if (!empty($META_ROBOTS)) {?><meta name="robots" content="<?php echo htmlspecialchars($META_ROBOTS); ?>" /><?php } ?>
		<?php if (!empty($META_REVISIT)) {?><meta name="revisit-after" content="<?php echo htmlspecialchars($META_REVISIT); ?>" /><?php } ?>
		<meta name="generator" content="<?php echo PGV_PHPGEDVIEW; ?>" />
	<?php } ?>
	<?php echo $javascript; ?>
	<link type="text/css" href="<?php echo PGV_THEME_DIR?>modules.css" rel="Stylesheet" />
	<link type="text/css" href="<?php echo PGV_THEME_DIR, 'modern.css?v=', @filemtime(PGV_ROOT.PGV_THEME_DIR.'modern.css'); ?>" rel="Stylesheet" />
</head>
<body id="body" <?php echo $bodyOnLoad; ?>>
<!-- begin header section -->
<?php
	if (!$PRINTER_FRIENDLY && $COMPLETE_HEADER) {
?>
<div id="header" class="<?php echo $TEXT_DIRECTION; ?>">
<div class="site-header">
	<?php $site_name = $HOME_SITE_TEXT ? $HOME_SITE_TEXT : $GEDCOM_TITLE; ?>
	<div class="site-logo">
		<a href="index.php"><?php if (trim($site_name) === "Świetliccy") { ?><img src="<?php echo PGV_THEME_DIR; ?>swietliccy.svg" width="247" height="55" alt="Świetliccy" /><?php } else { echo htmlspecialchars($site_name); } ?></a>
	</div>
	<div class="header-tools">
		<?php if (empty($SEARCH_SPIDER)) { ?>
		<form class="header-search" action="search.php" method="post">
			<input type="hidden" name="action" value="general" />
			<input type="hidden" name="topsearch" value="yes" />
			<input type="text" name="query" size="22" placeholder="<?php echo $pgv_lang['search']?>" onfocus="focusHandler();" />
			<input type="submit" name="search" value="<?php echo $pgv_lang['search']?>" />
		</form>
		<div class="header-lang"><?php print_lang_form(); ?></div>
		<?php print_theme_dropdown(); ?>
		<?php print_favorite_selector(); ?>
		<div class="header-user">
		<?php
		// Login: one large, clear button. Logged in: the user's name, and buttons
		// for administration (admins) and logging out.
		global $LOGIN_URL;
		if (PGV_USER_ID) {
			echo '<a class="header-username" href="edituser.php" title="', $pgv_lang['logged_in_as'], ' ', htmlspecialchars(PGV_USER_NAME), '">', htmlspecialchars(getUserFullName(PGV_USER_ID)), '</a>';
			if (PGV_USER_GEDCOM_ADMIN) {
				echo '<a class="header-button" href="admin.php">', $pgv_lang['admin'], '</a>';
			}
			echo '<a class="header-button" href="index.php?logout=1">', $pgv_lang['logout'], '</a>';
		} elseif (PGV_SCRIPT_NAME!='login.php') {
			echo '<a class="header-button header-login" href="', $LOGIN_URL, '?url=', rawurlencode(PGV_SCRIPT_NAME.decode_url(normalize_query_string(normalize_query_string($QUERY_STRING.'&amp;logout=').'&amp;ged='.$GEDCOM))), '">', $pgv_lang['login'], '</a>';
		}
		?>
		</div>
		<?php } ?>
	</div>
</div>
<?php include($toplinks);
} ?>
<!-- end header section -->
<!-- begin content section -->
