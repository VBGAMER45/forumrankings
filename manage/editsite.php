<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);

$id = (int) $_REQUEST['id'];
$result = $systemDB->query("SELECT ID_SITE,ID_USER,ID_CAT,ID_SOFTWARE,ID_NETWORK,title,description,url,sellads,datecreated, verified,
forumlanguage   
FROM sites
WHERE ID_SITE = $id AND removed = 0 AND ID_USER = $ID_MEMBER",__FILE__,__LINE__,$db);
$siteRow = $systemDB->fetch_assoc($result);
if (empty($siteRow['ID_SITE']))
    fatal_error("You do not have permission to access this site");
    
$smarty->assign("id",$id);

$forumsoftware = $siteRow['ID_SOFTWARE'];
$category = $siteRow['ID_CAT'];
$network = $siteRow['ID_NETWORK'];
$forumlanguage = $siteRow['forumlanguage'];
            
$smarty->assign("title",$siteRow['title']);
$smarty->assign("description",$siteRow['description']);
$smarty->assign("url",$siteRow['url']);
$smarty->assign("sellads",$siteRow['sellads']);
$smarty->assign("errors","");

            
if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];

    $errors = array();

    $title = htmlspecialchars($_REQUEST['title'],ENT_QUOTES);

    if (empty($title))
        $errors[] = 'Title is required';

    $url = htmlspecialchars($_REQUEST['url'],ENT_QUOTES);

    if (empty($url))
        $errors[] = 'Url is required';

    // Check if url is in right format
    if (substr($url,0,7) != 'http://' && substr($url,0,8) != 'https://')
        $errors[] = 'Forum must start with http:// or https://';
        
     // Clean up url if ends with index.php
     if (substr($url, -9, 9) == 'index.php')
     {
        $url = substr($url,0,strlen($url -9));
     }     
    

    $description = htmlspecialchars($_REQUEST['description'],ENT_QUOTES);

    if (empty($description))
        $errors[] = 'Forum description is required';

    $forumsoftware = (int) $_REQUEST['forumsoftware'];
    if (empty($forumsoftware))
        $errors[] = 'Forum Software is required';

    $category = (int) $_REQUEST['category'];
    if (empty($category))
        $errors[] = 'Category is required';


    $network = (int) $_REQUEST['network'];
    $sellads = isset($_REQUEST['sellads']) ? 1 : 0;
    $forumlanguage = htmlspecialchars($_REQUEST['forumlanguage'],ENT_QUOTES);


		if (!empty($errors))
		{
			$errorList = '';
			foreach($errors as $error)
			{
				$errorList  .= $error . '<br />';
			}

			$smarty->assign("errors",$errorList);

            $smarty->assign("title",$title);
            $smarty->assign("description",$description);
            $smarty->assign("url",$url);
            $smarty->assign("sellads",$sellads);

		}
		else
		{
		  
            $verified = $siteRow['verified'];
            
            if ($siteRow['ID_SOFTWARE'] != $forumsoftware)
                $verified = 0;
            
            if ($siteRow['url'] != $url)
                $verified = 0;


            	$systemDB->query("UPDATE sites
                SET 
                    ID_CAT = '$category',ID_SOFTWARE = '$forumsoftware',ID_NETWORK = '$network',
                    title = '$title',description = '$description',url = '$url',sellads = '$sellads',
                    verified = $verified, forumlanguage = '$forumlanguage'  
               WHERE ID_SITE = $id 
				 ",__FILE__,__LINE__,$db);
 

            if ($siteRow['ID_SOFTWARE'] != $forumsoftware)
                RecountForumSoftware($siteRow['ID_SOFTWARE']);
            
            
            
            RecountForumCategory($category);

            if ($siteRow['ID_CAT'] != $category)
                RecountForumCategory($siteRow['ID_CAT']);
            
            RecountForumNetwork($network);
            
            if ($siteRow['ID_NETWORK'] != $network)
                RecountForumNetwork($network);


            if ($verified == 0)
                Redirect("{$ez_site_url}manage/verifynow.php?id=" . $id);
            else
                Redirect("{$ez_site_url}manage/index.php");
                
        }

}  





    // Load forum software
$forumSoftware = array();
	   $result = $systemDB->query("select * from software ORDER by title ASC"
		,  __FILE__, __LINE__, $db);
        while ($row = $systemDB->fetch_assoc($result))
        {
			$row['selected'] = 0;
            if ($row['ID_SOFTWARE'] == $forumsoftware)
                $row['selected'] = 1;
            
            
            $forumSoftware[] = $row;
        }
    $smarty->assign("forumsoftware",$forumSoftware);
    
    
$forumcategories = array();
        
	   $result = $systemDB->query("select * from categories ORDER by title ASC"
		,  __FILE__, __LINE__, $db);
        while ($row = $systemDB->fetch_assoc($result))
        {
            $row['selected'] = 0;

            if ($row['ID_CAT'] == $category)
                $row['selected'] = 1;
            
            
            $forumcategories[] = $row;
        }

$smarty->assign("forumcategories",$forumcategories);



$forumnetworks = array();
        
	   $result = $systemDB->query("select * from network WHERE ID_USER = $ID_MEMBER ORDER by title ASC"
		,  __FILE__, __LINE__, $db);
        while ($row = $systemDB->fetch_assoc($result))
        {
            $row['selected'] = 0;

            if ($row['ID_NETWORK'] == $network)
                $row['selected'] = 1;
            
            $forumnetworks[] = $row;
        }

$smarty->assign("forumnetworks",$forumnetworks);
    

$context['page_title'] = 'Forum Rankings - Edit Site';
$context['smarty_template'] = 'manage/editsite.htm';

$languages = GetLanguages();
$smarty->assign("languages",$languages);
$smarty->assign("forumlanguage",$forumlanguage);

DisplayPage();

?>