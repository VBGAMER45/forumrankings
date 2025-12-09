<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);
$smarty->assign("errors","");


$id = (int) $_REQUEST['id'];
$result = $systemDB->query("SELECT ID_SITE,ID_USER,ID_CAT,ID_SOFTWARE,ID_NETWORK,title,description,url,sellads,datecreated 
FROM sites
WHERE ID_SITE = $id AND removed = 0 AND ID_USER = $ID_MEMBER",__FILE__,__LINE__,$db);
$siteRow = $systemDB->fetch_assoc($result);
if (empty($siteRow['ID_SITE']))
    fatal_error("You do not have permission to access this site");

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];
    
    if ($action == 'verify')
    {
        $id = (int) $_REQUEST['id'];
        
        $result = ForumRank_GetSiteStats($id);
        
        if ($result == true)
        {
            
           Redirect("{$ez_site_url}manage/index.php");
           exit;
        }
        else
        {
            if (substr($siteRow['url'],-1,1) != '/')
                $siteRow['url'] .= '/';
            
            $smarty->assign("errors","We were unable to verify the site. Make sure you have uploaded the verification script to root directory of your forum and the file is located at " . $siteRow['url'] . 'forumrankcheck.php');
        }
        
    }
}    


	$result = $systemDB->query("
	SELECT 
		 ID_SOFTWARE,title,hasdownloads
	FROM  software 
    WHERE ID_SOFTWARE = " . $siteRow['ID_SOFTWARE'] . "
			 ",__FILE__,__LINE__,$db);
    $softwareRow = $systemDB->fetch_assoc($result);


if ($softwareRow['hasdownloads'] == 1)
{
    if (substr($siteRow['url'],-1,1) != '/')
        $siteRow['url'] .= '/';
    
    $downloadStep = '
    <h2>Step 1 Download Verification Script</h2>
    Next, click <a href="' . $ez_site_url . 'manage/downloads.php?action=download&id=' . $siteRow['ID_SOFTWARE'] . '" class="btn btn-primary">Download Script</a> and extract the file to the root directory of your forum.<br>
    The file should be located at: ' . $siteRow['url'] . 'forumrankcheck.php<br>
    This script will work for any of your ' . $softwareRow['title'] . ' forums
    <br>
    <h2>Step 2 Last Step Verification</h2>
    To verify your site please click <a href="' . $ez_site_url . 'manage/verifynow.php?action=verify&id=' . $id . '" class="btn btn-success">Verify Forum Now</a>
    
    ';
    $smarty->assign("downloadnote",$downloadStep);
}
else
{
    $smarty->assign("downloadnote","Sorry we do not have a verification script yet for " . $softwareRow['title'] . " if you would like to see a script please contact us or take a look at our scripts in the downloads area and build your own");
}





$context['page_title'] = 'Forum Rankings - Verify Now';
$context['smarty_template'] = 'manage/verifynow.htm';


DisplayPage();

?>