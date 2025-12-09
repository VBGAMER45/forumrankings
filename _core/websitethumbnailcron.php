<?php
ini_set('max_execution_time',5000);
require "c:/inetpub/wwwroot/forumrankings.net/simplecore.php";
echo 'Screenshot cron';

//require $ez_full_path . 'scripts/webthumbnail.php';

$result = $systemDB->query("SELECT ID_SITE,url
FROM sites
WHERE removed = 0 AND thumbnaildone = 0",__FILE__,__LINE__,$db);
while($siteRow = $systemDB->fetch_assoc($result))
{
    echo 'Doing: ' . $siteRow['url'] .'<br>' . "\n";
    
    try
    {
    	
    	if (!file_exists($ez_thumbnails_path . $siteRow['ID_SITE'] . '.jpg'))
    	{
	        $imgurl = get_websitethumbnail($siteRow['url']);
	        //echo 'test';
	        if (empty($imgurl))
	            throw new Exception("old site");
	        //echo 'test2';
	            
	        $imgData = file_get_contents($imgurl);
	        
	        file_put_contents($ez_thumbnails_path . $siteRow['ID_SITE'] . '.jpg',$imgData);
    	}
        
		// Create medium sized image        
        $imgurl = get_websitethumbnail($siteRow['url'],"300x300");
        //echo 'test';
        if (empty($imgurl))
            throw new Exception("old site");
        //echo 'test2';
            
        $imgData = file_get_contents($imgurl);
        
        file_put_contents($ez_thumbnails_path . 'medium'  .$siteRow['ID_SITE'] . '.jpg',$imgData);
        
        
        

        $t = time();
       $systemDB->query("UPDATE sites SET thumbnaildone = 1,thumbnaildate = $t
WHERE removed = 0 AND thumbnaildone = 0 AND ID_SITE = " . $siteRow['ID_SITE'],__FILE__,__LINE__,$db); 
        
    }
    catch (Exception $e)
    {
       $systemDB->query("UPDATE sites SET thumbnaildone = 2
WHERE removed = 0 AND thumbnaildone = 0 AND ID_SITE = " . $siteRow['ID_SITE'],__FILE__,__LINE__,$db); 
    }
}

echo 'End Screenshot cron';

echo 'Redoing stats';
$result = $systemDB->query("SELECT COUNT(*) as total 
FROM sites
WHERE removed = 0 AND rank = 99999",__FILE__,__LINE__,$db);
$totalRow = $systemDB->fetch_assoc($result);

if ($totalRow['total'] != 0)
{
    RecountRanksForAllForums();
}


echo 'End Stat recheck';