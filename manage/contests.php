<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];
}    



$context['page_title'] = 'Forum Rankings - Contests';
$context['smarty_template'] = 'manage/contests.htm';


DisplayPage();

?>