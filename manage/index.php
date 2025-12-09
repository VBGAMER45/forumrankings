<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];
    
    if ($action == 'emailconfirmed')
    {
        $smarty->assign("message","Your email address has been confirmed!");
    }
}


	$columns = array();
	$columns[] = array("name" =>'checkbox','title' => '', 'key' => 'ID_SITE',  'type' => 'checkbox');
	$columns[] = array("name" =>'ID_SITE','title' => 'Site ID');
	$columns[] = array("name" =>'title','title' => 'Title');
	$columns[] = array("name" =>'rank','title' => 'Rank');
	
	$columns[] = array("name" =>'forumsoftware','title' => 'Forum Software');
	$columns[] = array("name" =>'cattitle','title' => 'Category');
	$columns[] = array("name" =>'posts','title' => 'Posts');
	$columns[] = array("name" =>'members','title' => 'Members');
	$columns[] = array("name" =>'laststateupdatedate','title' => 'Last Stat Update');
    
    
 	$buttons = array();
	$buttons[] = array("title" => 'Add Forum', "type" => 'link',"href" => $ez_site_url . 'manage/addsite.php');
	$buttons[] = array("title" => 'Delete', "type" => 'push', 'action' => 'delete', 'dialog' => 'yes', 'dialogbody' => 'Delete selected forums?', 'javacode' => '//Nothing');
	

	
	$htmlCode = BuildToolBar($buttons);



	// Do Count
	$context['start'] = (int) $_REQUEST['start'];
	$result = $systemDB->query("
	SELECT count(*) AS total 
	FROM  sites
	WHERE ID_USER = $ID_MEMBER and removed = 0 
	",__FILE__,__LINE__,$db);
	$totalRow = $systemDB->fetch_assoc($result);
	
	// All Data
	$result = $systemDB->query("
	SELECT 
		 s.ID_SITE,s.rank,s.title,s.views,s.members,s.posts,s.laststateupdatedate,
         c.title cattitle,f.title forumsoftware,s.verified,
         r.rank lastrank,r.members lastmembers,r.posts lastposts 
	FROM  sites as s
        LEFT JOIN categories as c ON (c.ID_CAT = s.ID_CAT)
        LEFT JOIN software as f ON (f.ID_SOFTWARE = s.ID_SOFTWARE)
        LEFT JOIN rankreport as r ON (r.ID_RANKREPORT = s.LAST_ID_RANKREPORT)
	WHERE s.ID_USER = $ID_MEMBER AND  s.removed = 0 
	ORDER BY s.ID_SITE DESC 	LIMIT $context[start],$itemsPerPage
			 ",__FILE__,__LINE__,$db);
	$rows = array();
	while($row = $systemDB->fetch_assoc($result))
	{

        if (empty($row['laststateupdatedate']))
            $row['laststateupdatedate'] = 'Never';
        else
            $row['laststateupdatedate'] = timeformat($row['laststateupdatedate']);

		$row['link'] = $ez_site_url . 'manage/editsite.php?id=' . $row['ID_SITE'];
        
        if ($row['verified'] == 1)
        {
            $row['title'] .= '<br><font color="#008000">Verified</font>';
        }
        else
        {
            $row['title'] .= '<br><font color="#FF0000"><a href="' . $ez_site_url . 'manage/verifynow.php?id=' . $row['ID_SITE'] . '">Verify Now</a></font>';
        }



        $postsPostfix = '';
        $membersPostfix = '';
        $rankPostfix = '';
        
        if ($row['posts'] > $row['lastposts'])
             $postsPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($row['posts'] < $row['lastposts'])
             $postsPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';

        $row['posts'] = number_format($row['posts']);
        $row['posts'] .= $postsPostfix;
        
        if ($row['members'] > $row['lastmembers'])
             $membersPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($row['members'] < $row['lastmembers'])
             $membersPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';
        
        $row['members'] = number_format($row['members']);
        $row['members'] .= $membersPostfix;      
        
        if ($row['rank'] < $row['lastrank'])
             $rankPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($row['rank'] > $row['lastrank'])
             $rankPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';

        $row['rank'] = number_format($row['rank']);
        $row['rank'] .= $rankPostfix;   
        
		
		$rows[] = $row;
	}
	
	$smarty->assign("TABLEHEADER",CreateTableHeader($columns,$ez_site_url . 'manage/index.php',$htmlCode));
	$smarty->assign("TABLEDATA",CreateTableRows($rows,$columns));
	$smarty->assign("TABLEFOOTER",CreateTableFooter());
	$smarty->assign("PAGING",CreatePaging($ez_site_url  . 'manage/index.php',$context['start'],$totalRow['total'],$itemsPerPage));





$context['page_title'] = 'Forum Rankings - Manage Forum Sites';
$context['smarty_template'] = 'manage/index.htm';


DisplayPage();

?>