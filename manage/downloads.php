<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];
    
    if ($action == 'download')
    {
        $id = (int) $_REQUEST['id'];
    	$result = $systemDB->query("
    	SELECT 
    		 ID_SOFTWARE,title,seourl
    	FROM software 
        WHERE hasdownloads = 1 AND ID_SOFTWARE = $id
    			 ",__FILE__,__LINE__,$db);
        $softwareRow = $systemDB->fetch_assoc($result);
        
        if (empty($softwareRow['ID_SOFTWARE']))
        {
            fatal_error("That forum software does not have any downloads");
        }
        
        
        $data = file_get_contents($ez_full_path  . "downloads/" . $softwareRow['seourl'] . "/forumrankcheck.php");
        
        $magicKey = sha1($ID_MEMBER . '-' . DOWNLOADS_MAGICKEY);
        $data = str_replace("{KEY}",$magicKey,$data);
        
        //ob_clean();
        
        header("Pragma: no-cache");
        header('Content-Disposition: attachment; filename="forumrankcheck.php";');
        header("Content-Length: " . strlen($data));
        header("Content-Transfer-Encoding: binary");
        header("Content-Type: application/force-download");
            
        echo $data;
            
        
        
        exit;
                 
    }
    
    
}    

$columns = array();
$columns[] = array("name" =>'title','title' => 'Forum Software');
$columns[] = array("name" =>'downloadsupports','title' => 'Supported Versions');
$columns[] = array("name" =>'options','title' => 'Options');
    
	$result = $systemDB->query("
	SELECT 
		 ID_SOFTWARE,title,downloadsupports
	FROM  software 
    WHERE hasdownloads = 1 order by title ASC
			 ",__FILE__,__LINE__,$db);
	$rows = array();
	while($row = $systemDB->fetch_assoc($result))
	{
        $row['link'] = $ez_site_url . 'manage/downloads.php?action=download&id=' . $row['ID_SOFTWARE'];
        $row['options'] = '<a href="' . $ez_site_url . 'manage/downloads.php?action=download&id=' . $row['ID_SOFTWARE'] . '" class="btn btn-primary">Download Software</a>';
		$rows[] = $row;
	}
	
	$smarty->assign("TABLEHEADER",CreateTableHeader($columns,$ez_site_url . 'manage/downloads.php',""));
	$smarty->assign("TABLEDATA",CreateTableRows($rows,$columns));
	$smarty->assign("TABLEFOOTER",CreateTableFooter());
	$smarty->assign("PAGING","");

$context['page_title'] = 'Forum Rankings - Downloads';
$context['smarty_template'] = 'manage/downloads.htm';


DisplayPage();

?>