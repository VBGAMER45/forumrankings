<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);
			$smarty->assign("errors","");

            $smarty->assign("title","");
            $smarty->assign("description","");
            $smarty->assign("url","");
            $smarty->assign("sellads","");;
$forumsoftware = 0;
$category = 0;
$network = 0;
$forumlanguage = 'EN';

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
     
     if (!empty($url))
     {
            	$result = $systemDB->query("SELECT COUNT(*) as total FROM sites
                WHERE removed = 0 and url = '$url'
				 ",__FILE__,__LINE__,$db);
                 $totalRow = $systemDB->fetch_assoc($result);
                 
                 if ($totalRow['total'] > 0)
                    $errors[] = 'A site with this url is already in our system';
                 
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
			$datecreated = time();

            	$systemDB->query("INSERT INTO sites
                (ID_USER,ID_CAT,ID_SOFTWARE,ID_NETWORK,title,description,url,sellads,datecreated,rank,forumlanguage)
                VALUES
                ('$ID_MEMBER','$category','$forumsoftware','$network','$title','$description','$url','$sellads','$datecreated',99999,'$forumlanguage')
				 ",__FILE__,__LINE__,$db);
                 $siteID = $systemDB->insert_id($db);

            $systemDB->query("UPDATE users 
            SET totalsites = totalsites + 1 WHERE ID_USER = $ID_MEMBER
				 ",__FILE__,__LINE__,$db);
                 
            RecountForumSoftware($forumsoftware);
            RecountForumCategory($category);
            RecountForumNetwork($network);



            Redirect("{$ez_site_url}manage/verifynow.php?id=" . $siteID);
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


$languages = GetLanguages();
$smarty->assign("languages",$languages);
$smarty->assign("forumlanguage",$forumlanguage);

$context['page_title'] = 'Forum Rankings - Add Site';
$context['smarty_template'] = 'manage/addsite.htm';


DisplayPage();

?>