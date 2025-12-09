<?php
/*
ForumRanking.net - Forum Rank Stats check Script
*/

$rankCheckVersion = 1.0;
$rankCheckApiKey = '{KEY}';

$rankCheckForumSoftware = 'fluxbb';


if ($_REQUEST['checkkey'] != $rankCheckApiKey)
    die("Invalid Access");

define('PUN_ROOT', './');
require PUN_ROOT.'include/common.php';


// Collect some statistics from the database
$result = $db->query('SELECT COUNT(id)-1 FROM '.$db->prefix.'users') or error('Unable to fetch total user count', __FILE__, __LINE__, $db->error());
$stats['total_users'] = $db->result($result);

$result = $db->query('SELECT SUM(num_topics), SUM(num_posts) FROM '.$db->prefix.'forums') or error('Unable to fetch topic/post count', __FILE__, __LINE__, $db->error());
list($stats['total_topics'], $stats['total_posts']) = $db->fetch_row($result);
    

ob_clean();

$jsonArray = array();
$jsonArray['totalposts'] = $stats['total_posts'];
$jsonArray['totaltopics'] = $stats['total_topics'];
$jsonArray['totalmembers'] = $stats['total_users'];
$jsonArray['forumsoftware'] = $rankCheckForumSoftware;
$jsonArray['forumversion'] = $pun_config['o_cur_version'];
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