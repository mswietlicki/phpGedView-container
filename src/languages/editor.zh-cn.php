<?php
/**
 * Chinese (Simplified) texts
 *
 * phpGedView: Genealogy Viewer
 * Copyright (C) 2019 PGV Development Team.  All rights reserved.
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
 *
 * @author PGV Developers
 * @package PhpGedView
 * @subpackage Languages
 * @version $Id: editor.zh-cn.php 7223 2019-01-31 11:23:54Z canajun2eh $
 * @translation mr_bobwang
 */

if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

$pgv_lang["accept_changes"]		= "批准更改";
$pgv_lang["replace"]				= "替换记录";
$pgv_lang["append"] 				= "添加记录";
$pgv_lang["review_changes"]		= "批淮家谱的变化";
$pgv_lang["remove_object"]			= "取消文件";
$pgv_lang["remove_links"]			= "取消连接";
$pgv_lang["media_not_deleted"]		= "多媒体文件夹没有被删除。";
$pgv_lang["thumbs_not_deleted"]		= "缩略图文件夹没有被删除。";
$pgv_lang["thumbs_deleted"]			= "缩略图文件夹成功被删除。";
$pgv_lang["show_thumbnail"]			= "显示缩略图";
$pgv_lang["link_media"]				= "连接媒体";
$pgv_lang["to_person"]				= "到个人";
$pgv_lang["to_family"]				= "到家庭";
$pgv_lang["to_source"]				= "到信息源";
$pgv_lang["edit_fam"]				= "编辑家庭";
$pgv_lang["copy"]					= "拷贝";
$pgv_lang["cut"]					= "剪切";
$pgv_lang["sort_by_birth"]			= "按生日排列";
$pgv_lang["reorder_children"]		= "重新排列孩子";
$pgv_lang["add_from_clipboard"]		= "加到剪贴板：";
$pgv_lang["record_copied"]			= "记录复制到剪贴板";
$pgv_lang["add_unlinked_person"]	= "加入一个没有联接的个人";
$pgv_lang["add_unlinked_source"]	= "加入一个没有联接的来源";
$pgv_lang["server_file"]				= "在服务器上的文件名";
$pgv_lang["server_file_advice"]			= "不要更改源文件名";
$pgv_lang["server_file_advice2"]		= "请输入一个开头为 &laquo;http://&raquo; 的地址。";
$pgv_lang["add_asso"]				= "增加关联人";
$pgv_lang["edit_sex"]				= "更改性别";
$pgv_lang["add_obje"]				= "增加媒体文件";
$pgv_lang["add_name"]				= "增加名字";
$pgv_lang["edit_raw"]				= "更改家谱编程源文件";
$pgv_lang["label_add_remote_link"]  = "增加连接";
$pgv_lang["label_gedcom_id"]        = "数据库ID";
$pgv_lang["label_local_id"]         = "个人ID";
$pgv_lang["accept"] 				= "接受更改";
$pgv_lang["accept_all"] 			= "接受所有更改";
$pgv_lang["accept_gedcom"]		= "确定每个更改是接受还是拒绝。<br /><br />要一次接受所有更改，请单击下面的框中的<b>“接受所有更改”</b>。<br />要获得有关更改的更多信息，请单击<b>“查看更改差异”</b>以查看差异，<br />或单击<b>“查看GEDCOM记录”</b>以GEDCOM格式查看新数据。。";
$pgv_lang["accept_successful"]		= "变化成功加入到数据库";
$pgv_lang["add_child"]			= "添加儿女";
$pgv_lang["add_child_to_family"]	= "添加孩子到这个家庭";
$pgv_lang["add_fact"]			= "添加情况";
$pgv_lang["add_father"] 			= "添加父亲";
$pgv_lang["add_husb"]			= "添加丈夫";
$pgv_lang["add_husb_to_family"]		= "添加一个丈夫到这个家庭";
$pgv_lang["add_media"]				= "添加媒体文件";
$pgv_lang["add_media_lbl"]			= "添加媒体";
$pgv_lang["add_mother"] 			= "添加母亲";
$pgv_lang["add_new_chil"] = "添加儿女";
$pgv_lang["add_new_husb"]		= "添加一个丈夫";
$pgv_lang["add_new_wife"]		= "添加一个妻子";
$pgv_lang["add_note"]			= "添加来源说明";
$pgv_lang["add_note_lbl"]			= "添加笔记";
$pgv_lang["add_sibling"]			= "添加兄弟姐妹";
$pgv_lang["add_son_daughter"]		= "添加儿女";
$pgv_lang["add_source"]			= "添加来源";
$pgv_lang["add_source_lbl"] 		= "添加资料源";
$pgv_lang["add_wife"]			= "添加妻子";
$pgv_lang["add_wife_to_family"]		= "添加一个妻子到这个家庭";
$pgv_lang["advanced_search_discription"] = "详细搜索";
$pgv_lang["auto_thumbnail"]			= "自动缩略图";
$pgv_lang["basic_search"]			= "搜索";
$pgv_lang["basic_search_discription"] = "简单搜索";
$pgv_lang["birthdate_search"]		= "出生日：";
$pgv_lang["birthplace_search"]		= "出生地：";
$pgv_lang["change"]					= "改变";
$pgv_lang["change_family_instr"]	= "用此页改变或删除家庭成员。<br /><br />每个人都可以用改变连接替换为其它人。你可以用删除连接把此人从家庭抽出。<br /><br />但你完成后，请按保存以保存变化。";
$pgv_lang["change_family_members"]	= "改变家庭成员";
$pgv_lang["changes_occurred"]		= "下面这条记录发生更改:";
$pgv_lang["create_repository"]		= "创建新的档案";
$pgv_lang["create_source"]			= "创建新的来源纪录";
$pgv_lang["current_person"]         = "保存为现在的样子";
$pgv_lang["date"]			= "日期";
$pgv_lang["deathdate_search"]		= "去世日期：";
$pgv_lang["deathplace_search"]		= "去世地点：";
$pgv_lang["delete_dir_success"]		= "媒体和缩略图成功删除。";
$pgv_lang["delete_file"]			= "删除文件";
$pgv_lang["delete_repo"] = "删除存储库";
$pgv_lang["directory_not_empty"]	= "文件夹不是空的。";
$pgv_lang["directory_not_exist"]	= "文件夹不存在。";
$pgv_lang["family"]			= "家";
$pgv_lang["file_missing"]		= "文件丢失，请重新上传。";
$pgv_lang["file_partial"]		= "文件只被上传部分了, 请重试";
$pgv_lang["file_success"]		= "文件成功上传";
$pgv_lang["file_too_big"]		= "被上传的文件超出允许的大小";
$pgv_lang["folder"]		 			= "服务器上的文件夹";
$pgv_lang["gedcomid"]			= "GEDCOM 记录身份证";
$pgv_lang["gedrec_deleted"]		= "GEDCOM 记录被删除";
$pgv_lang["gen_thumb"]				= "创建缩略图";
$pgv_lang["gender_search"]			= "性别：";
$pgv_lang["generate_thumbnail"]		= "自动创建缩略图";
$pgv_lang["hide_changes"]			= "隐蔽变化纪录";
$pgv_lang["highlighted"]			= "突出显示";
$pgv_lang["illegal_chars"]			= "名字里有不允许的字母或是空的";
$pgv_lang["label_password_id2"]		= "密码：";
$pgv_lang["label_site"]             = "网站";
$pgv_lang["label_username_id2"]		= "用户名：";
$pgv_lang["media_file"]			= "媒体文件";
$pgv_lang["must_provide"]		= "您必须提供 ";
$pgv_lang["name_search"]			= "名字：";
$pgv_lang["no_temple"]			= "没有寺庙-居住法令";
$pgv_lang["photo_replace"] = "您想要用这一个替换一张更旧的相片吗?";
$pgv_lang["show_changes"]		= "这个记录被更新了。  点击这裡显示更改。";
$pgv_lang["thumb_genned"]			= "缩略图自动生成了。";
$pgv_lang["thumbgen_error"]			= "无法生成缩略图为 ";
$pgv_lang["thumbnail"]			= "缩略图";
$pgv_lang["undo"]			= "撤销";
$pgv_lang["undo_all"]				= "撤销所有更改";
$pgv_lang["undo_all_confirm"]		= "您确定要撤消此GEDCOM的所有更改吗？";
$pgv_lang["undo_successful"]		= "撤销修改成功";
$pgv_lang["update_successful"]		= "更新成功";
$pgv_lang["upload"]					= "上传";
$pgv_lang["upload_error"]		= "上传错误。";
$pgv_lang["upload_media"]		= "上传多媒体";
$pgv_lang["upload_media_help"]		= "~#pgv_lang[upload_media]#~<br /><br />选择上传的文件。所有文件会上传到<b>#MEDIA_DIRECTORY#</b> 或其分目录。<br /><br />这些文件名会到#MEDIA_DIRECTORY#。 例如，#MEDIA_DIRECTORY#myfamily。 如果制图目录不存在，会被自动创建。";
$pgv_lang["upload_successful"]		= "文件上传成果";
$pgv_lang["view_change_diff"]		= "查看更改后差异处";
$pgv_lang["add_marriage"]			= "增加婚姻";
$pgv_lang["edit_concurrency_change"] = "这个纪录上次被<i>#CHANGEUSER#</i>在#CHANGEDATE#改过";
$pgv_lang["edit_concurrency_msg2"]	= "该纪录号#PID#在你打开后已被其它人更改过";
$pgv_lang["edit_concurrency_msg1"]	= "当创造文件时出现错误。可能在你打开文件后不久有其它人更改过此文件。";
$pgv_lang["edit_concurrency_reload"]	= "请刷新你的浏览器以保证你再变最新的纪录。";
$pgv_lang["admin_override"]			= "管理条目";
$pgv_lang["no_update_CHAN"]			= "不要更改CHAN纪录";
$pgv_lang["select_events"]			= "选择事情";
$pgv_lang["source_events"]			= "联系事务到此资源";
$pgv_lang["advanced_name_fields"]	= "更多的名字 （昵称，婚后名，等。）";
$pgv_lang["to_note"] = "共享笔记";
$pgv_lang["to_repository"] = "到知识库";
$pgv_lang["edit_repo"] = "编辑存储库";
$pgv_lang["reorder_media"] = "重新订购媒体";
$pgv_lang["reorder_media_title"] = "拖放缩略图以重新排序媒体条目";
$pgv_lang["reorder_media_window"] = "重新排序媒体（窗口）";
$pgv_lang["reorder_media_window_title"] = "点击一行，然后拖放即可重新排序媒体";
$pgv_lang["reorder_media_save"] = "将已排序的媒体保存到数据库";
$pgv_lang["reorder_media_reset"] = "重置为默认排序";
$pgv_lang["reorder_media_cancel"] = "退出并返回";
$pgv_lang["add_unlinked_note"] = "添加一个不相关的注释";
$pgv_lang["add_unlinked"] = "无关联记录";
$pgv_lang["server_folder_advice"] = "您最多可以输入#GLOBALS[MEDIA_DIRECTORY_LEVELS]#文件夹名称，以遵循默认&laquo;#GLOBALS[MEDIA_DIRECTORY]#&raquo;。<br />请勿输入&laquo;#GLOBALS[MEDIA_DIRECTORY]#&raquo;部分内容目标文件夹名称。";
$pgv_lang["server_folder_advice2"] = "如果您在文件名字段中输入了URL，则会忽略此条目。";
$pgv_lang["add_linkid_advice"] = "输入或搜索此媒体条目应链接到的人员，家人或来源的ID。";
$pgv_lang["use_browse_advice"] = "使用&laquo;浏览&raquo;按钮在本地计算机上搜索所需的文件。";
$pgv_lang["add_media_other_folder"] = "其他文件夹......请输入";
$pgv_lang["add_media_file"] = "服务器上的现有媒体文件";
$pgv_lang["main_media_ok1"] = "主媒体文件<b>#GLOBALS[oldMediaName]#</b>已成功重命名为<b>#GLOBALS[newMediaName]#</b>。";
$pgv_lang["main_media_ok2"] = "主媒体文件<b>#GLOBALS[oldMediaName]#</b>已成功从<b>#GLOBALS[oldMediaFolder]#</b>移至<b>#GLOBALS[newMediaFolder]#</b>。";
$pgv_lang["main_media_ok3"] = "主媒体文件已成功移动并从<b>#GLOBALS[oldMediaFolder]##GLOBALS[oldMediaName]#</b>重命名为<b>#GLOBALS[newMediaFolder]##GLOBALS[newMediaName]#</b>。" ;
$pgv_lang["main_media_fail0"] = "主媒体文件<b>#GLOBALS[oldMediaFolder]##GLOBALS[oldMediaName]#</b>不存在。";
$pgv_lang["main_media_fail1"] = "主媒体文件<b>#GLOBALS[oldMediaName]#</b>无法重命名为<b>#GLOBALS[newMediaName]#</b>。";
$pgv_lang["main_media_fail2"] = "主媒体文件<b>#GLOBALS[oldMediaName]#</b>无法从<b>#GLOBALS[oldMediaFolder]#</b>移至<b>#GLOBALS[newMediaFolder]#</b>。";
$pgv_lang["main_media_fail3"] = "无法移动主媒体文件并将其从<b>#GLOBALS[oldMediaFolder]##GLOBALS[oldMediaName]#</b>重命名为<b>#GLOBALS[newMediaFolder]##GLOBALS[newMediaName]#</b> 。";
$pgv_lang["resn_disabled"] = "注意：您必须启用'使用GEDCOM（RESN）隐私限制'功能才能使此设置生效。";
$pgv_lang["thumb_media_ok1"] = "缩略图文件<b>#GLOBALS[oldMediaName]#</b>已成功重命名为<b>#GLOBALS[newMediaName]#</b>。";
$pgv_lang["thumb_media_ok2"] = "缩略图文件<b>#GLOBALS[oldMediaName]#</b>已成功从<b>#GLOBALS[oldThumbFolder]#</b>移至<b>#GLOBALS[newThumbFolder]#</b>。";
$pgv_lang["thumb_media_ok3"] = "缩略图文件已成功移动并从<b>#GLOBALS[oldThumbFolder]##GLOBALS[oldMediaName]#</b>重命名为<b>#GLOBALS[newThumbFolder]##GLOBALS[newMediaName]#</b>。";
$pgv_lang["thumb_media_fail0"] = "缩略图文件<b>#GLOBALS[oldThumbFolder]##GLOBALS[oldMediaName]#</b>不存在。";
$pgv_lang["thumb_media_fail1"] = "缩略图文件<b>#GLOBALS[oldMediaName]#</b>无法重命名为<b>#GLOBALS[newMediaName]#</b>。";
$pgv_lang["thumb_media_fail2"] = "缩略图文件<b>#GLOBALS[oldMediaName]#</b>无法从<b>#GLOBALS[oldThumbFolder]#</b>移至<b>#GLOBALS[newThumbFolder]#</b>。" ;
$pgv_lang["thumb_media_fail3"] = "无法移动缩略图文件并将其从<b>#GLOBALS[oldThumbFolder]##GLOBALS[oldMediaName]#</b>重命名为<b>#GLOBALS[newThumbFolder]##GLOBALS[newMediaName]#</b>。";
$pgv_lang["add_opf_child"] = "加上一个孩子来创建一个单亲家庭";
$pgv_lang["add_shared_note"] = "添加新的共享笔记";
$pgv_lang["add_shared_note_lbl"] = "添加共享注释";
$pgv_lang["confirm_remove"] = "你确定要把这个人从家里搬走吗？";
$pgv_lang["confirm_remove_object"] = "你确定要从数据库中删除这个对象吗？";
$pgv_lang["shared_note_assisted"] = "使用助手共享笔记";
$pgv_lang["create_shared_note"] = "创建一个新的共享笔记";
$pgv_lang["create_shared_note_assisted"] = "使用助手创建新的共享笔记";
$pgv_lang["add_new_event_assisted"] = "使用助手创建新活动";
$pgv_lang["error_remote"] = "你选择了一个远程站点。";
$pgv_lang["error_same"] = "你选择了同一个网站。";
$pgv_lang["external_file"] = "此媒体对象不作为此服务器上的文件存在。无法删除，移动或重命名。";
$pgv_lang["file_no_temp_dir"] = "缺少PHP临时目录";
$pgv_lang["file_cant_write"] = "PHP无法写入磁盘";
$pgv_lang["file_bad_extension"] = "PHP通过扩展程序阻止了文件";
$pgv_lang["file_unkown_err"] = "未知文件上传错误代码#pgv_lang[global_num1]#。请将此报告为错误。";
$pgv_lang["gen_missing_thumbs"] = "创建缺少的缩略图";
$pgv_lang["gen_missing_thumbs_lbl"] = "缺少缩略图";
$pgv_lang["hebrew_givn"] = "希伯来名字";
$pgv_lang["hebrew_surn"] = "希伯来姓氏";
$pgv_lang["invalid_search_multisite_input"] = "请输入以下其中一项：姓名，出生日期，出生地，去世日期，去世地点和性别";
$pgv_lang["invalid_search_multisite_input_gender"] = "请再次搜索除了性别之外的更多信息";
$pgv_lang["label_diff_server"] = "新的远程站点";
$pgv_lang["label_location"] = "地点坐标";
$pgv_lang["label_rel_to_current"] = "与当前人的关系";
$pgv_lang["label_same_server"] = "本地网站";
$pgv_lang["label_site_url"] = "网站网址：";
$pgv_lang["lbl_server_list"] = "现有远程站点";
$pgv_lang["lbl_type_server"] = "输入新网站。";
$pgv_lang["link_as_child"] = "将这个人作为孩子与现有家庭联系起来";
$pgv_lang["link_as_husband"] = "将此人作为丈夫与现有家庭联系起来";
$pgv_lang["link_success"] = "成功添加链接";
$pgv_lang["link_to_existing_media"] = "链接到现有的媒体条目";
$pgv_lang["max_media_depth"] = "你只能输入#GLOBALS[MEDIA_DIRECTORY_LEVELS]#子目录名称";
$pgv_lang["max_upload_size"] = "最大上传大小：";
$pgv_lang["media_deleted"] = "媒体目录已成功删除。";
$pgv_lang["media_exists"] = "媒体文件已经存在。";
$pgv_lang["media_file_deleted"] = "媒体文件已成功删除。";
$pgv_lang["media_file_moved"] = "媒体文件移动了。";
$pgv_lang["media_file_not_moved"] = "无法移动媒体文件。";
$pgv_lang["media_file_not_renamed"] = "无法移动或重命名媒体文件。";
$pgv_lang["media_thumb_exists"] = "媒体缩略图已经存在。";
$pgv_lang["multiple_gedcoms"] = "此文件链接到此服务器上的另一个系谱数据库。在删除这些链接之前，无法删除，移动或重命名。";
$pgv_lang["new_repo_created"] = "创建了新的存储库";
$pgv_lang["new_shared_note_created"] = "成功创建新共享笔记。";
$pgv_lang["shared_note_updated"] = "成功更新共享笔记。";
$pgv_lang["new_source_created"] = "成功创建新来源。";
$pgv_lang["no_changes"] = "目前没有任何更改需要审核。";
$pgv_lang["no_known_servers"] = "没有已知的服务器<br />没有找到结果";
$pgv_lang["no_upload"] = "不允许上传媒体文件，因为已禁用多媒体条目或因为媒体目录不可写。";
$pgv_lang["paste_id_into_field"] = "将以下ID粘贴到编辑字段中以引用新创建的记录";
$pgv_lang["paste_rid_into_field"] = "将以下存储库ID粘贴到您的编辑字段中以引用此存储库";
$pgv_lang["record_marked_deleted"] = "管理员批淮后，此记录已标记为删除。";
$pgv_lang["replace_with"] = "用。。。来代替";
$pgv_lang["title_remote_link"] = "添加远程链接";
$pgv_lang["copy_error"] = "无法从#GLOBALS[whichFile1]#复制#GLOBALS[whichFile2]#文件";
$pgv_lang["family"] = 	 "家";
$pgv_lang["gedcomid"] = "GEDCOM 记录ID";
$pgv_lang["photo_replace"] = "您想要用这一个替换一张更旧的相片吗?";
?>
