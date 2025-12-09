<?php
/*
Copyright: Jonathan Valentin
*/
//ini_set("display_errors",1);
require 'core.php';
$smarty->assign("activemanage","");
$smarty->assign("activeforumsoftware",1);

$seourl = htmlspecialchars($_REQUEST['id'],ENT_QUOTES);

$result = $systemDB->query("select ID_SOFTWARE,title,totalsites,seourl from software where seourl = '$seourl' LIMIT 1",  __FILE__, __LINE__, $db);
$softwareRow = $systemDB->fetch_assoc($result);

if (empty($softwareRow['ID_SOFTWARE']))
{
    fatal_error("That forum software does not exist!",true);
}

$smarty->assign("softwarerow",$softwareRow);



	$columns = array();
    $columns[] = array("name" =>'rank','title' => 'Rank');
	$columns[] = array("name" =>'title','title' => 'Title');
	

	$columns[] = array("name" =>'cattitle','title' => 'Category');
	$columns[] = array("name" =>'posts','title' => 'Posts');
	$columns[] = array("name" =>'members','title' => 'Members');
	$columns[] = array("name" =>'laststateupdatedate','title' => 'Last Stat Update');
    
    
 	$buttons = array();
    if ($user_info['is_guest'])
	   $buttons[] = array("title" => 'Add Forum', "type" => 'link',"href" => $ez_site_url . 'login.php');
    else
        $buttons[] = array("title" => 'Add Forum', "type" => 'link',"href" => $ez_site_url . 'manage/addsite.php');
        
    
	$htmlCode = BuildToolBar($buttons);

	// Do Count
	$context['start'] = (int) $_REQUEST['start'];
	$result = $systemDB->query("
	SELECT count(*) AS total 
	FROM  sites
	WHERE ID_SOFTWARE = " . $softwareRow['ID_SOFTWARE'] . " and removed = 0  AND laststateupdatedate != 0
	",__FILE__,__LINE__,$db);
	$totalRow = $systemDB->fetch_assoc($result);
	
	// All Data
	$result = $systemDB->query("
	SELECT 
		 s.ID_SITE,s.rank,s.title,s.views,s.members,s.posts,s.laststateupdatedate,
         c.title cattitle,f.title forumsoftware, s.verified, 
         r.rank lastrank,r.members lastmembers,r.posts lastposts, s.scaped_success  
	FROM  sites as s
        LEFT JOIN categories as c ON (c.ID_CAT = s.ID_CAT)
        LEFT JOIN software as f ON (f.ID_SOFTWARE = s.ID_SOFTWARE)
        LEFT JOIN rankreport as r ON (r.ID_RANKREPORT = s.LAST_ID_RANKREPORT)
	WHERE s.ID_SOFTWARE = " . $softwareRow['ID_SOFTWARE'] . "  AND s.removed = 0 AND s.laststateupdatedate != 0
	ORDER BY s.rank ASC 	LIMIT $context[start],$itemsPerPage
			 ",__FILE__,__LINE__,$db);
	$rows = array();
	while($row = $systemDB->fetch_assoc($result))
	{
		//$row['datecreated'] = timeformat($row['datecreated']);
        
        if (empty($row['laststateupdatedate']))
            $row['laststateupdatedate'] = 'Never';
        else
            $row['laststateupdatedate'] = timeformat($row['laststateupdatedate']);

		$row['link'] = $ez_site_url . 'forums/forum' . $row['ID_SITE'];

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
        
        if ($row['verified'] == 0 && $row['scaped_success'] == 0)
        {
            $row['rank'] = 'N/A';
            $row['members'] = 'N/A';
            $row['posts'] = 'N/A';
        }
        	
		$rows[] = $row;
	}
	
	$smarty->assign("TABLEHEADER",CreateTableHeader($columns,$ez_site_url . 'software/' . $softwareRow['seourl'],$htmlCode));
	$smarty->assign("TABLEDATA",CreateTableRows($rows,$columns));
	$smarty->assign("TABLEFOOTER",CreateTableFooter());
	$smarty->assign("PAGING",CreatePaging($ez_site_url  . 'software/' . $softwareRow['seourl'],$context['start'],$totalRow['total'],$itemsPerPage));




$context['page_title'] = 'ForumRankings.net - ' . $softwareRow['title'] . ' Top Ranked Forums and Message Boards';
$context['page_description'] = 'Top Ranked Forums using the ' . $softwareRow['title'] . ' forum software on ForumRankings.net';
$context['smarty_template'] = 'forumsoftware.htm';


DisplayPage();

?>