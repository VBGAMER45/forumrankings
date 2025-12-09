<?php
/*
ForumRanking.net - Forum Rank Stats check Script
*/

$rankCheckVersion = 1.0;
$rankCheckApiKey = '{KEY}';

$rankCheckForumSoftware = 'vbulletin';


if ($_REQUEST['checkkey'] != $rankCheckApiKey)
    die("Invalid Access");



if (file_exists('./includes/vb5/autoloader.php'))
{
    if (!defined('VB_ENTRY'))
    {
    	define('VB_ENTRY', 1);
    }
    
    
    require_once('./includes/vb5/autoloader.php');
    vB5_Autoloader::register(dirname(dirname(__FILE__)));
    
    $app = vB5_Frontend_Application::init('config.php');
    $config = vB5_Config::instance();
    
    die("not built yet for vbulletin 5.0");
}
else
{
    // vbulletin 3/4

    $specialtemplates = array('userstats'); //added to grab membernumbers
    require_once('./global.php');
    $vbversion = @$vbulletin->versionnumber;
    
    if (function_exists("cache_ordered_forums"))
    	cache_ordered_forums(1); //added to allow pulling post and thread stats
    
        // get total threads & posts from the forumcache
        $totalthreads = 0;
        $totalposts = 0;
        if (is_array($vbulletin->forumcache))
        {
            foreach ($vbulletin->forumcache AS $forum)
            {
                $totalthreads += $forum['threadcount'];
                $totalposts += $forum['replycount'];
            }
        }
    
        // get total members and newest member from template
        $numbermembers = $vbulletin->userstats['numbermembers'];
    
    
    ob_clean();
    
    $jsonArray = array();
    $jsonArray['totalposts'] = $totalposts;
    $jsonArray['totaltopics'] = $totalthreads;
    $jsonArray['totalmembers'] = $numbermembers;
    $jsonArray['forumsoftware'] = $rankCheckForumSoftware;
    $jsonArray['forumversion'] = $vbversion;
    $jsonArray['apiversion'] = $rankCheckVersion;
    $jsonArray['verified'] = 1;
    
    
    echo json_encode($jsonArray);
    
    exit;
    
    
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