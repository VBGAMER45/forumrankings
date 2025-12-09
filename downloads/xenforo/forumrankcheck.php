<?php
/*
ForumRanking.net - Forum Rank Stats check Script
*/

$rankCheckVersion = 1.0;
$rankCheckApiKey = '{KEY}';

$rankCheckForumSoftware = 'xenforo';


if ($_REQUEST['checkkey'] != $rankCheckApiKey)
    die("Invalid Access");




require(dirname(__FILE__) . '/library/XenForo/Autoloader.php');
XenForo_Autoloader::getInstance()->setupAutoloader(dirname(__FILE__) . '/library');
XenForo_Application::initialize(dirname(__FILE__) . '/library', dirname(__FILE__));

$stats =  XenForo_Model::create('XenForo_Model_DataRegistry')->get('boardTotals');

@ob_clean();

$jsonArray = array();
$jsonArray['totalposts'] = $stats['messages'];
$jsonArray['totaltopics'] = $stats['discussions'];
$jsonArray['totalmembers'] = $stats['users'];
$jsonArray['forumsoftware'] = $rankCheckForumSoftware;
$jsonArray['forumversion'] = XenForo_Application::$version;
$jsonArray['apiversion'] = $rankCheckVersion;
$jsonArray['verified'] = 1;


echo json_encode($jsonArray);

exit;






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