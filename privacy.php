<?php
/*
Copyright: Jonathan Valentin
*/
//ini_set("display_errors",1);
require 'core.php';

$smarty->assign("activemanage","");

$context['page_title'] = 'ForumRankings.net - Privacy Policy';
$context['page_description'] = 'Privacy Policy';
$context['smarty_template'] = 'privacy.htm';


DisplayPage();

?>