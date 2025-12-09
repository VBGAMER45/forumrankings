<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage","");

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];
}    



$context['page_title'] = 'Forum Rankings - Networks';
$context['smarty_template'] = 'manage/networks.htm';


DisplayPage();

?>