<?php
ini_set('max_execution_time',0);
require "c:/inetpub/wwwroot/forumrankings.net/simplecore.php";

echo 'Processing Forum Stats';
$result = $systemDB->query("SELECT ID_SITE 
FROM sites
WHERE removed = 0 AND verified = 0 AND scapesite_failed = 0 AND scapesite = 0  AND ID_SOFTWARE != 10",__FILE__,__LINE__,$db);
while($siteRow = $systemDB->fetch_assoc($result))
{
    echo $siteRow['ID_SITE'] . '<br>' . "\n";
    ForumRank_ScapeGetSiteStats($siteRow['ID_SITE']);

}

RecountRanksForAllForums();

echo 'Finished';