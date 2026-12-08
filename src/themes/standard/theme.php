<?php
/**
 * Standard theme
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
 * @version $Id: theme.php 7357 2022-11-08 00:10:56Z canajun2eh $
 */

if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

$theme_name = "Standard";		//-- the name of this theme

$stylesheet = PGV_THEME_DIR."style.css";	//-- CSS level 2 stylesheet to use
$rtl_stylesheet = PGV_THEME_DIR."style_rtl.css";           //-- CSS level 2 stylesheet to use
$print_stylesheet = PGV_THEME_DIR."print.css";	//-- CSS level 2 print stylesheet to use
$toplinks = PGV_THEME_DIR."toplinks.php";	//-- File to display the icons and links to different sections
$headerfile = PGV_THEME_DIR."header.php";	//-- Header information for the site
$footerfile = PGV_THEME_DIR."footer.php";	//-- Footer information for the site
$print_footerfile = PGV_THEME_DIR."print_footer.php";	//-- Print Preview Footer information for the site

$PGV_IMAGE_DIR = "images";		//-- directory to look for images
$PGV_USE_HELPIMG = true;		// set to true to use image for help questionmark, set to false to use $pgv_lang["qm"]

//-- variables for image names
//- PGV main icons
$PGV_IMAGES["mygedview"]["large"] = "standard/mygedview.svg";
$PGV_IMAGES["calendar"]["large"] = "standard/calendar.svg";
$PGV_IMAGES["clippings"]["large"] = "standard/clippings.svg";
$PGV_IMAGES["gedcom"]["large"] = "standard/gedcom.svg";
$PGV_IMAGES["help"]["large"] = "standard/help.svg";
$PGV_IMAGES["home"]["large"] = "standard/home.svg";
$PGV_IMAGES["indis"]["large"] = "standard/indis.svg";
$PGV_IMAGES["media"]["large"] = "standard/media.svg";
$PGV_IMAGES["notes"]["large"] = "standard/notes.svg";
$PGV_IMAGES["pedigree"]["large"] = "standard/pedigree.svg";
$PGV_IMAGES["printer"]["large"] = "standard/printer.svg";
$PGV_IMAGES["reports"]["large"] = "standard/reports.svg";
$PGV_IMAGES["repository"]["large"] = "standard/repository.svg";
$PGV_IMAGES["search"]["large"] = "standard/search.svg";
$PGV_IMAGES["sfamily"]["large"] = "standard/sfamily.svg";
$PGV_IMAGES["source"]["large"] = "standard/source.svg";
$PGV_IMAGES["sex"]["large"] = "male.gif";
$PGV_IMAGES["sexf"]["large"] = "female.gif";
$PGV_IMAGES["sexn"]["large"] = "fe_male.gif";

//- PGV main icons for optional modules
$PGV_IMAGES["menu_gallery"]["large"] = "standard/media.svg";
$PGV_IMAGES["menu_punbb"]["large"] = "standard/discussion.svg";
$PGV_IMAGES["menu_research"]["large"] = "standard/research.svg";

//- PGV small icons
$PGV_IMAGES["admin"]["small"] = "standard/admin.svg";
$PGV_IMAGES["ancestry"]["small"] = "standard/ancestry.svg";
$PGV_IMAGES["calendar"]["small"] = "standard/calendar.svg";
$PGV_IMAGES["cfamily"]["small"] = "standard/sfamily.svg";
$PGV_IMAGES["clippings"]["small"] = "standard/clippings.svg";
$PGV_IMAGES["descendant"]["small"] = "standard/pedigree.svg";
$PGV_IMAGES["edit_fam"]["small"] = "standard/edit.svg";
$PGV_IMAGES["edit_indi"]["small"] = "standard/edit.svg";
$PGV_IMAGES["edit_sour"]["small"] = "standard/edit.svg";
$PGV_IMAGES["edit_repo"]["small"] = "standard/edit.svg";
$PGV_IMAGES["fambook"]["small"] = "standard/source.svg";
$PGV_IMAGES["fanchart"]["small"] = "standard/fanchart.svg";
$PGV_IMAGES["gedcom"]["small"] = "standard/gedcom.svg";
$PGV_IMAGES["help"]["small"] = "standard/help.svg";
$PGV_IMAGES["hourglass"]["small"] = "standard/hourglass.svg";
$PGV_IMAGES["indis"]["small"] = "standard/indis.svg";
$PGV_IMAGES["media"]["small"] = "standard/media.svg";
$PGV_IMAGES["menu_help"]["small"] = "standard/help.svg";
$PGV_IMAGES["menu_media"]["small"] = "standard/media.svg";
$PGV_IMAGES["menu_repository"]["small"] = "standard/repository.svg";
$PGV_IMAGES["menu_source"]["small"] = "standard/source.svg";
$PGV_IMAGES["mygedview"]["small"] = "standard/mygedview.svg";
$PGV_IMAGES["notes"]["small"] = "standard/notes.svg";
$PGV_IMAGES["patriarch"]["small"] = "standard/gedcom.svg";
$PGV_IMAGES["pedigree"]["small"] = "standard/pedigree.svg";
$PGV_IMAGES["place"]["small"] = "standard/place.svg";
$PGV_IMAGES["relationship"]["small"] = "standard/relationship.svg";
$PGV_IMAGES["reports"]["small"] = "standard/reports.svg";
$PGV_IMAGES["repository"]["small"] = "standard/repository.svg";
$PGV_IMAGES["search"]["small"] = "standard/search.svg";
$PGV_IMAGES["sex"]["small"] = "small/male.gif";
$PGV_IMAGES["sexf"]["small"] = "small/female.gif";
$PGV_IMAGES["sexn"]["small"] = "small/fe_male.gif";
$PGV_IMAGES["sfamily"]["small"] = "standard/sfamily.svg";
$PGV_IMAGES["source"]["small"] = "standard/source.svg";
$PGV_IMAGES["statistic"]["small"] = "standard/statistic.svg";
$PGV_IMAGES["timeline"]["small"] = "standard/timeline.svg";

//- PGV buttons for data entry pages
$PGV_IMAGES["addmedia"]["button"] = "buttons/addmedia.gif";
$PGV_IMAGES["addrepository"]["button"] = "buttons/addrepository.gif";
$PGV_IMAGES["addsource"]["button"] = "buttons/addsource.gif";
$PGV_IMAGES["addnote"]["button"] = "buttons/addnote.gif";
$PGV_IMAGES["calendar"]["button"] = "buttons/calendar.gif";
$PGV_IMAGES["family"]["button"] = "buttons/family.gif";
$PGV_IMAGES["indi"]["button"] = "buttons/indi.gif";
$PGV_IMAGES["keyboard"]["button"] = "buttons/keyboard.gif";
$PGV_IMAGES["media"]["button"] = "buttons/media.gif";
$PGV_IMAGES["place"]["button"] = "buttons/place.gif";
$PGV_IMAGES["repository"]["button"] = "buttons/repository.gif";
$PGV_IMAGES["source"]["button"] = "buttons/source.gif";
$PGV_IMAGES["note"]["button"] = "buttons/note.gif";
$PGV_IMAGES["head"]["button"] = "buttons/head.gif";

// Media images
$PGV_IMAGES["media"]["audio"] = "media/audio.png";
$PGV_IMAGES["media"]["doc"] = "media/doc.gif";
$PGV_IMAGES["media"]["flash"] = "media/flash.png";
$PGV_IMAGES["media"]["flashrem"] = "media/flashrem.png";
$PGV_IMAGES["media"]["ged"] = "media/ged.gif";
$PGV_IMAGES["media"]["globe"] = "media/globe.png";
$PGV_IMAGES["media"]["html"] = "media/html.gif";
$PGV_IMAGES["media"]["picasa"] = "media/picasa.png";
$PGV_IMAGES["media"]["pdf"] = "media/pdf.gif";
$PGV_IMAGES["media"]["tex"] = "media/tex.gif";
$PGV_IMAGES["media"]["wmv"] = "media/wmv.png";
$PGV_IMAGES["media"]["wmvrem"] = "media/wmvrem.png";

//- other images
$PGV_IMAGES["add"]["other"]	= "add.gif";
$PGV_IMAGES["darrow"]["other"] = "darrow.gif";
$PGV_IMAGES["darrow2"]["other"] = "darrow2.gif";
$PGV_IMAGES["ddarrow"]["other"] = "ddarrow.gif";
$PGV_IMAGES["dline"]["other"] = "dline.gif";
$PGV_IMAGES["dline2"]["other"] = "dline2.gif";
$PGV_IMAGES["gedview"]["other"] = "gedview.gif";
$PGV_IMAGES["hline"]["other"] = "hline.gif";
$PGV_IMAGES["larrow"]["other"] = "larrow.gif";
$PGV_IMAGES["larrow2"]["other"] = "larrow2.gif";
$PGV_IMAGES["ldarrow"]["other"] = "ldarrow.gif";
$PGV_IMAGES["minus"]["other"] = "minus.gif";
$PGV_IMAGES["note"]["other"] = "notes.gif";
$PGV_IMAGES["plus"]["other"] = "plus.gif";
$PGV_IMAGES["rarrow"]["other"] = "rarrow.gif";
$PGV_IMAGES["rarrow2"]["other"] = "rarrow2.gif";
$PGV_IMAGES["rdarrow"]["other"] = "rdarrow.gif";
$PGV_IMAGES["remove"]["other"]	= "remove.gif";
$PGV_IMAGES["spacer"]["other"] = "spacer.gif";
$PGV_IMAGES["uarrow"]["other"] = "uarrow.gif";
$PGV_IMAGES["uarrow2"]["other"] = "uarrow2.gif";
$PGV_IMAGES["uarrow3"]["other"] = "uarrow3.gif";
$PGV_IMAGES["udarrow"]["other"] = "udarrow.gif";
$PGV_IMAGES["vline"]["other"] = "vline.gif";
$PGV_IMAGES["zoomin"]["other"] = "zoomin.gif";
$PGV_IMAGES["zoomout"]["other"] = "zoomout.gif";
$PGV_IMAGES["stop"]["other"] = "stop.gif";
$PGV_IMAGES["default_image_M"]["other"] = "silhouette_male.gif";
$PGV_IMAGES["default_image_F"]["other"] = "silhouette_female.gif";
$PGV_IMAGES["default_image_U"]["other"] = "silhouette_unknown.gif";

// - lifespan chart arrows
$PGV_IMAGES["lsltarrow"]["other"] = "lsltarrow.gif";
$PGV_IMAGES["lsrtarrow"]["other"] = "lsrtarrow.gif";
$PGV_IMAGES["lsdnarrow"]["other"] = "lsdnarrow.gif";
$PGV_IMAGES["lsuparrow"]["other"] = "lsuparrow.gif";

//-- Variables for the Fan chart
$fanChart = array(
	'font'		=> './includes/fonts/DejaVuSans.ttf',
	'size'		=> '7px',
	'color'		=> '#000000',
	'bgColor'	=> '#eeeeee',
	'bgMColor'	=> '#b1cff0',
	'bgFColor'	=> '#e9daf1'
);

//-- This section defines variables for the pedigree chart
$bwidth = 225;		// -- width of boxes on pedigree chart
$bheight = 80;		// -- height of boxes on pedigree chart
$bsosawidth = 20;	// -- width of column containing SOSA numbers and up/down arrow icon
$baseyoffset = 10;	// -- position the entire pedigree tree relative to the top of the page
$basexoffset = 10;	// -- position the entire pedigree tree relative to the left of the page
$bxspacing = 0;		// -- horizontal spacing between boxes on the pedigree chart
$byspacing = 5;		// -- vertical spacing between boxes on the pedigree chart
$brborder = 1;		// -- box right border thickness

// -- global variables for the descendancy chart
$Dbaseyoffset = 0;	// -- position the entire descendancy tree relative to the top of the page
$Dbasexoffset = 0;		// -- position the entire descendancy tree relative to the left of the page
$Dbxspacing = 0;		// -- horizontal spacing between boxes
$Dbyspacing = 1;		// -- vertical spacing between boxes
$Dbwidth = 270;			// -- width of DIV layer boxes
$Dbheight = 80;			// -- height of DIV layer boxes
$Dindent = 15;			// -- width to indent descendancy boxes
$Darrowwidth = 15;		// -- additional width to include for the up arrows

// -- global variables for positioning the popup menus on the Ancestry chart
//    kinda kludgy -- JavaScript doesn't cut it here
$AncStyle1RootBoxPosn = 32;		// -- Position of the leftmost Person Box (style 1)
$AncStyle1ColumnWidth = 16;		// -- Spacing between adjacent columns (style 1)
$AncStyle2aRootBoxPosn = 29;	// -- Position of the leftmost Person Box (style 2 - parents)
$AncStyle2aColumnWidth = 42;	// -- Spacing between adjacent columns (style 2 - parents)
$AncStyle2bRootBoxPosn = 29;	// -- Position of the leftmost Person Box (style 2 - children)
$AncStyle2bColumnWidth = 48;	// -- Spacing between adjacent columns (style 2 - children)

// -- global variables for positioning the popup menus on the Descendancy chart
//    kinda kludgy -- JavaScript doesn't cut it here
$DesStyle1RootBoxPosn = 30;		// -- Position of the leftmost Person Box (style 1)
$DesStyle1ColumnWidth = 15;		// -- Spacing between adjacent columns (style 1)
$DesStyle2aRootBoxPosn = 64;	// -- Position of the leftmost Person Box (style 2 - parents)
$DesStyle2aColumnWidth = 77;	// -- Spacing between adjacent columns (style 2 - parents)
$DesStyle2bRootBoxPosn = 64;	// -- Position of the leftmost Person Box (style 2 - children)
$DesStyle2bColumnWidth = 48;	// -- Spacing between adjacent columns (style 2 - children)

// -- global variables for positioning the popup menus on the Family Book chart
//    kinda kludgy -- JavaScript doesn't cut it here
$FamARootBoxPosn = 7;			// -- Position of the leftmost Person Box (descendant side)
$FamAColumnWidth = 16;			// -- Spacing between adjacent columns (descendant side)
$FamBColumnWidth = 6;			// -- Spacing in front of last column (ancestor side)

// -- global variables for positioning the popup menus on the Hourglass chart
//    kinda kludgy -- JavaScript doesn't cut it here
$HouARootBoxPosn = 25;			// -- Position of the leftmost Person Box (descendant side)
$HouAColumnWidth = 16;			// -- Spacing between adjacent columns (descendant side)
$HouALastBoxAdj  = 2;			// -- Correction to last box position (the actual Root person box)
$HouBColumnWidth = 16;			// -- Spacing between adjacent columns (ancestor side)

$CHARTS_CLOSE_HTML = true;		//-- should the charts, pedigree, descendacy, etc close the HTML on the page
$PGV_DXHTMLTAB_COLORS = "#d6e0ea,white";

// --  The largest possible area for charts is 300,000 pixels. As the maximum height or width is 1000 pixels
$PGV_STATS_S_CHART_X = "440";
$PGV_STATS_S_CHART_Y = "125";
$PGV_STATS_L_CHART_X = "900";
// --  For map charts, the maximum size is 440 pixels wide by 220 pixels high
$PGV_STATS_MAP_X = "440";
$PGV_STATS_MAP_Y = "220";

$PGV_STATS_CHART_COLOR1 = "ffffff";
$PGV_STATS_CHART_COLOR2 = "9ca3d4";
$PGV_STATS_CHART_COLOR3 = "e5e6ef";

// Arrow symbol or icon for up-page links on Help pages
// This icon is referred to in Help text by: #GLOBALS[UpArrow]#
if (file_exists($PGV_IMAGE_DIR."/uarrow3.gif")) $UpArrow = "<img src=\"{$PGV_IMAGE_DIR}/uarrow3.gif\" class=\"icon\" border=\"0\" alt=\"^\" />";
else $UpArrow = "<b>^^&nbsp;&nbsp;</b>";

?>
