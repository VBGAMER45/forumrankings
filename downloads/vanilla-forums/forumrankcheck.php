<?php
/*
ForumRanking.net - Forum Rank Stats check Script
*/

$rankCheckVersion = 1.0;
$rankCheckApiKey = '{KEY}';

$rankCheckForumSoftware = 'vanilla-forums';


if ($_REQUEST['checkkey'] != $rankCheckApiKey)
    die("Invalid Access");

define('APPLICATION', 'Vanilla');

define('DS', '/');
define('PATH_ROOT', getcwd());

require_once(PATH_ROOT.'/bootstrap.php');


ob_clean();



    $DiscussionModel = new DiscussionModel();
    $topics = (int) $DiscussionModel->GetCount();
    
    
    $CommentModel = new CommentModel();
    
    $messages = (int) $CommentModel->GetCountWhere();
    
    $UserModel = new UserModel();
    $users = (int) $UserModel->GetCountWhere();

$jsonArray = array();
$jsonArray['totalposts'] = $messages;
$jsonArray['totaltopics'] = $topics;
$jsonArray['totalmembers'] = $users;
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
        if (substr_count($buffer,"define('APPLICATION_VERSION', '") > 0)
        {
            $finalVersion = str_replace("define('APPLICATION_VERSION', '", '',$buffer);
            
            $finalVersion = str_replace("');",'',$finalVersion);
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