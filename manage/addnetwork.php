<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];
}    



$context['page_title'] = 'Forum Rankings - Add Network';
$context['smarty_template'] = 'manage/addnetwork.htm';


DisplayPage();

?>