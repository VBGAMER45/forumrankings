<?php
/*
ForumRanking.net - Forum Rank Stats check Script
*/

$rankCheckVersion = 1.0;
$rankCheckApiKey = '{KEY}';

$rankCheckForumSoftware = 'elkarte';


if ($_REQUEST['checkkey'] != $rankCheckApiKey)
    die("Invalid Access");

global $ssi_guest_access;
$ssi_guest_access = 1;
require(dirname(__FILE__) . '/SSI.php');
    

ob_clean();

$jsonArray = array();
$jsonArray['totalposts'] = $modSettings['totalMessages'];
$jsonArray['totaltopics'] = $modSettings['totalTopics'];
$jsonArray['totalmembers'] = $modSettings['totalMembers'];
$jsonArray['forumsoftware'] = $rankCheckForumSoftware;
$jsonArray['forumversion'] = RankCheck_ScanFileVersion();
$jsonArray['apiversion'] = $rankCheckVersion;
$jsonArray['verified'] = 1;


echo json_encode($jsonArray);

exit;



function RankCheck_ScanFileVersion()
{
    $finalVersion = '';
    $fp = fopen(dirname(__FILE__) . '/index.php','r');
    $buffer = '';
	while (!feof($fp))
	{
		$buffer = fgets($fp, 4096);
		$buffer = trim($buffer);
		
        if (substr_count($buffer,'const FORUM_VERSION') > 0)
        {
            $finalVersion = str_replace('const FORUM_VERSION','',$buffer);
            $finalVersion = str_replace('=','',$finalVersion);
            $finalVersion = str_replace('"','',$finalVersion);
            $finalVersion = str_replace(';','',$finalVersion);
            $finalVersion = str_replace("'",'',$finalVersion);
            $finalVersion = str_replace("ElkArte ",'',$finalVersion);


            $finalVersion = trim($finalVersion);
            break;
        }		
		
		
        if (substr_count($buffer,'$forum_version') > 0)
        {
            $finalVersion = str_replace('$forum_version','',$buffer);
            $finalVersion = str_replace('=','',$finalVersion);
            $finalVersion = str_replace('"','',$finalVersion);
            $finalVersion = str_replace(';','',$finalVersion);
            $finalVersion = str_replace("'",'',$finalVersion);
            $finalVersion = str_replace("ElkArte ",'',$finalVersion);


            $finalVersion = trim($finalVersion);
            break;
        }

	}
    fclose($fp);
    
    return $finalVersion;
}



// http://us2.php.net/manual/en/function.json-decode.php#100740
if (!function_exists('json_encode'))
{
  function json_encode($a=false)
  {
    if (is_null($a)) return 'null';
    if ($a === false) return 'false';
    if ($a === true) return 'true';
    if (is_scalar($a))
    {
      if (is_float($a))
      {
        // Always use "." for floats.
        return floatval(str_replace(",", ".", strval($a)));
      }

      if (is_string($a))
      {
        static $jsonReplaces = array(array("\\", "/", "\n", "\t", "\r", "\b", "\f", '"'), array('\\\\', '\\/', '\\n', '\\t', '\\r', '\\b', '\\f', '\"'));
        return '"' . str_replace($jsonReplaces[0], $jsonReplaces[1], $a) . '"';
      }
      else
        return $a;
    }
    $isList = true;
    for ($i = 0, reset($a); $i < count($a); $i++, next($a))
    {
      if (key($a) !== $i)
      {
        $isList = false;
        break;
      }
    }
    $result = array();
    if ($isList)
    {
      foreach ($a as $v) $result[] = json_encode($v);
      return '[' . join(',', $result) . ']';
    }
    else
    {
      foreach ($a as $k => $v) $result[] = json_encode($k).':'.json_encode($v);
      return '{' . join(',', $result) . '}';
    }
  }
}
?>