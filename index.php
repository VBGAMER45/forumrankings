<?php

require 'core.php';
$smarty->assign("activemanage","");



	$columns = array();
    $columns[] = array("name" =>'rank','title' => 'Rank');
	$columns[] = array("name" =>'title','title' => 'Title');
	$columns[] = array("name" =>'posts','title' => 'Posts');
	$columns[] = array("name" =>'members','title' => 'Members');
    $columns[] = array("name" =>'forumsoftware','title' => 'Software');
    $columns[] = array("name" =>'cattitle','title' => 'Category');
//	$columns[] = array("name" =>'laststateupdatedate','title' => 'Last Stat Update');
    
    
 	$buttons = array();
//	$buttons[] = array("title" => 'Add Forum', "type" => 'link',"href" => $ez_site_url . 'manage/addsite.php');
    $addlink =  '';
    if ($user_info['is_guest'])
	   $addlink =  $ez_site_url . 'login.php';
    else
        $addlink =  $ez_site_url . 'manage/addsite.php';
    
    $smarty->assign("addlink",$addlink);

	// Do Count
	$context['start'] = (int) $_REQUEST['start'];
	$result = $systemDB->query("
	SELECT count(*) AS total 
	FROM  sites
	WHERE removed = 0 AND laststateupdatedate != 0
	",__FILE__,__LINE__,$db);
	$totalRow = $systemDB->fetch_assoc($result);
	
	// All Data
	$result = $systemDB->query("
	SELECT 
		 s.ID_SITE,s.rank,s.title,s.views,s.members,s.posts,s.laststateupdatedate,
         c.title cattitle,f.title forumsoftware, s.verified,
         r.rank lastrank,r.members lastmembers,r.posts lastposts,
         s.scaped_success  
	FROM  sites as s
        LEFT JOIN categories as c ON (c.ID_CAT = s.ID_CAT)
        LEFT JOIN software as f ON (f.ID_SOFTWARE = s.ID_SOFTWARE)
        LEFT JOIN rankreport as r ON (r.ID_RANKREPORT = s.LAST_ID_RANKREPORT)
	WHERE s.removed = 0 AND s.laststateupdatedate != 0
	ORDER BY s.rank ASC 	LIMIT $context[start],$itemsPerPage
			 ",__FILE__,__LINE__,$db);
	$rows = array();
	while($row = $systemDB->fetch_assoc($result))
	{
	//	$row['datecreated'] = timeformat($row['datecreated']);
        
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
	$htmlCode = '';
	$smarty->assign("TABLEHEADER",CreateTableHeader($columns,$ez_site_url . 'index.php',$htmlCode));
	$smarty->assign("TABLEDATA",CreateTableRows($rows,$columns));
	$smarty->assign("TABLEFOOTER",CreateTableFooter());
	$smarty->assign("PAGING",CreatePaging($ez_site_url  . 'index.php',$context['start'],$totalRow['total'],$itemsPerPage));
    
    
    
// Do main Chart
//LoadChartsJavascript();

	$result = $systemDB->query("
	SELECT count(*) AS total,f.title 
	FROM  sites as s
        LEFT JOIN software as f on (f.ID_SOFTWARE = s.ID_SOFTWARE)
        
	WHERE s.removed = 0 and verified = 1 GROUP BY s.ID_SOFTWARE
	",__FILE__,__LINE__,$db);
    $forumSoftwareChartData = array();
	while($row = $systemDB->fetch_assoc($result))
    {
        $forumSoftwareChartData[] = $row;
    }
	



$chartHtmlJavasript = '
<script language="javascript">
//Flot Pie Chart
$(function() {

    var data = [';
    $counter =0;
    
    foreach($forumSoftwareChartData as $row)
    {
        if ($counter != 0)
            $chartHtmlJavasript .= ',';
            
            
        $chartHtmlJavasript .= '{
        label: "' .  $row['title'] . '",
        data: ' . $row['total'] . '
    }';
        
        $counter++;
    }
    
$chartHtmlJavasript .=  '];

    var plotObj = $.plot($("#flot-pie-chart"), data, {
        series: {
            pie: {
                show: true
            }
        },
        grid: {
            hoverable: true
        },
        tooltip: true,
        tooltipOpts: {
            content: "%p.0%, %s", // show percentages, rounding to 2 decimal places
            shifts: {
                x: 20,
                y: 0
            },
            defaultTheme: false
        }
    });

});

</script>';

//$smarty->assign("chartjavascriptlast",$chartHtmlJavasript);


$chartHtmlJavasript = '
<br />
 <div class="panel panel-default">
                        <div class="panel-heading">
                            By Forum Software
                        </div>
       <div class="panel-body">
                            <div class="flot-chart">
                                <div style="padding: 0px; position: relative;" class="flot-chart-content" id="flot-pie-chart">
                                <canvas eight="400" width="750" class="base"></canvas>
                                <canvas style="position: absolute; left: 0px; top: 0px;" height="400" width="750" class="overlay"></canvas>
                                <div class="legend">
                                <div style="position: absolute; width: 54px; height: 63px; top: 5px; right: 5px; background-color: rgb(255, 255, 255); opacity: 0.85;"> </div>
                                <table style="position:absolute;top:5px;right:5px;;font-size:smaller;color:#545454"><tbody>
                                
                                ';
                                
                                 foreach($forumSoftwareChartData as $row)
                                {
                                    $chartHtmlJavasript .= '<tr><td class="legendColorBox">
                                <div style="border:1px solid #ccc;padding:1px">
                                <div style="width:4px;height:0;border:5px solid rgb(237,194,64);overflow:hidden"></div></div></td>
                                <td class="legendLabel">' . $row['title'] . '</td></tr>';
                                }
                                
                                $chartHtmlJavasript .= '
                               
                                
                                
                                </tbody></table></div></div>
                            </div>
                        </div>
       </div>
 </div>
';

//$smarty->assign("forumsoftwarechart",$chartHtmlJavasript);



$context['page_title'] = 'ForumRankings.net - Rankings for online forums by posts, members, category and forum software';
$context['page_description'] = 'Forums are ranked and compared based on number of posts, forum members, category and forum software that they use. Find the top online forums using ForumRankings.net';
$context['smarty_template'] = 'index.htm'; 


DisplayPage();

?>