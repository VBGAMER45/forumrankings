<?php
/*
Copyright: Jonathan Valentin
*/
//ini_set("display_errors",1);
require 'core.php';
$smarty->assign("activemanage","");

$id = (int) $_REQUEST['id'];

$result = $systemDB->query("SELECT 
s.ID_SITE,s.rank,s.title,s.views,s.members,s.posts,s.topics,s.laststateupdatedate,s.thumbnaildone, 
         c.title cattitle,f.title forumsoftware,s.verified,s.url,s.sellads,s.description,
         r.rank lastrank,r.members lastmembers,r.posts lastposts, r.topics lasttopics,
         c.seourl caturl, f.seourl softwareurl, s.scaped_success  
FROM sites as s
        LEFT JOIN categories as c ON (c.ID_CAT = s.ID_CAT)
        LEFT JOIN software as f ON (f.ID_SOFTWARE = s.ID_SOFTWARE)
        LEFT JOIN rankreport as r ON (r.ID_RANKREPORT = s.LAST_ID_RANKREPORT)
WHERE s.ID_SITE = $id AND s.removed = 0 AND s.laststateupdatedate != 0",__FILE__,__LINE__,$db);
$siteRow = $systemDB->fetch_assoc($result);
if (empty($siteRow['ID_SITE']))
    fatal_error("You do not have permission to access this site",404);
    
    
        if (empty($siteRow['laststateupdatedate']))
            $siteRow['laststateupdatedate'] = 'Never';
        else
            $siteRow['laststateupdatedate'] = timeformat($siteRow['laststateupdatedate']);
            
            
        $postsPostfix = '';
        $membersPostfix = '';
        $rankPostfix = '';
        $topicsPrefix = '';
        
        if ($siteRow['posts'] > $siteRow['lastposts'])
             $postsPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($siteRow['posts'] < $siteRow['lastposts'])
             $postsPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';

        $siteRow['posts'] = number_format($siteRow['posts']);
        $siteRow['posts'] .= $postsPostfix;
        
        if ($siteRow['members'] > $siteRow['lastmembers'])
             $membersPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($siteRow['members'] < $siteRow['lastmembers'])
             $membersPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';
        
        $siteRow['members'] = number_format($siteRow['members']);
        $siteRow['members'] .= $membersPostfix;      
        
        if ($siteRow['rank'] < $siteRow['lastrank'])
             $rankPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($siteRow['rank'] > $siteRow['lastrank'])
             $rankPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';

        $siteRow['rank'] = number_format($siteRow['rank']);
        $siteRow['rank'] .= $rankPostfix;       
        
        $topicsPostfix = '';
        
        if ($siteRow['topics'] > $siteRow['lasttopics'])
             $topicsPostfix = ' <img src="' . $ez_site_url . 'images/greenup.png" alt="Increase" />';
        if ($siteRow['topics'] < $siteRow['lasttopics'])
             $topicsPostfix = ' <img src="' . $ez_site_url . 'images/reddown.png" alt="Decrease" />';

        $siteRow['topics'] = number_format($siteRow['topics']);
        $siteRow['topics'] .= $topicsPostfix;     
        
        
        $siteRow['description'] = nl2br($siteRow['description']);
            
        if ($siteRow['verified'] == 0  && $siteRow['scaped_success'] == 0)
        {
           $siteRow['rank'] = 'N/A';
           $siteRow['members'] = 'N/A';
           $siteRow['posts'] = 'N/A';
           $siteRow['topics'] = '';
        }   
        
    
$smarty->assign("siteinfo",$siteRow);


$context['page_title'] = 'ForumRankings.net - Forum Information for ' . $siteRow['title'];
$context['page_description'] = $siteRow['title'] . ' - ' . $siteRow['description'];
$context['smarty_template'] = 'forumdetail.htm';


DisplayPage();

?>