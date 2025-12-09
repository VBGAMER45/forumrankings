<?php

$dbserver = '127.0.0.1';
$dbname = '';
$dbusername = '';
$dbpassword = '';


$ez_full_path ="c:/inetpub/wwwroot/forumrankings.net/";

$ez_tmp_path = $ez_full_path . "temp/";

$ez_thumbnails_path = $ez_full_path . "thumbnails/";

$ez_site_url = 'https://www.forumrankings.net/';
$ez_site_path = dirname(__FILE__) . "/";
$cookiename = 'frank';
define("CONTACT_EMAIL_ADDRESS",'sales@visualbasiczone.com');

$itemsPerPage = 25;

//cloudflare ip detection
if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) { $_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_CF_CONNECTING_IP']; }


define('GROUP_USER',0);
define('GROUP_ADMIN',1);


define("EMAIL_TIMEZONE","America/Chicago");
define("SUPPORT_EMAIL_HOST","");
define("SUPPORT_EMAIL","");


define("SCREENSHOT_APIKEY","");


define("DOWNLOADS_MAGICKEY","");









?>