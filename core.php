<?php
/*
Copyright: Jonathan Valentin
*/

require dirname(__FILE__) . '/config.php';
require dirname(__FILE__) . '/_core/class.database.php';
global $smarty, $user_info, $context, $ID_MEMBER, $ID_ACCOUNT;

if (!defined('SIMPLECORE'))
SetupSite();

if (!empty($user_info['default_items_per_page']))
	$itemsPerPage = $user_info['default_items_per_page'];

	if (isset($_REQUEST['perpage']))
	{
		$itemsPerPage = (int) $_REQUEST['perpage'];

		if ($itemsPerPage <= 0)
			$itemsPerPage = 10;

		if ($itemsPerPage > 1000)
			$itemsPerPage = 1000;
	}

function SetupSite()
{
	global $smarty, $user_info, $ID_ACCOUNT, $context, $ID_MEMBER, $ID_ACCOUNT_PARENT, $ez_site_path, $db, $systemDB, $dbserver, $dbusername, $dbname, $dbpassword, $ez_site_url, $GEOIP_REGION_NAME;

	require ($ez_site_path . '/_core/sessions.php');
	require ($ez_site_path . '/_core/request.php');
	require ($ez_site_path . '/_core/table.php');
	require ($ez_site_path . '/_core/toolbar.php');
	$user_info['is_admin'] = false;

	date_default_timezone_set(EMAIL_TIMEZONE);

	// Setup templates
	require 'smarty/Smarty.class.php';

	$smarty = new Smarty;

	$smarty->compile_check = true;
	$smarty->muteUndefinedOrNullWarnings();
	//$smarty->debugging = true;
	$smarty->template_dir =  $ez_site_path . "templates";
	$smarty->compile_dir =   $ez_site_path . "cache/templates_c";
	$smarty->cache_dir =   $ez_site_path . "cache/smartycache";
	// set some global variables from smarty
	$smarty->assign("message",'');
	$smarty->assign("activeforumsoftware",'');
	$smarty->assign("TOOLBAR",'');
	$smarty->assign("forumsoftwarechart",'');


	$smarty->assign("activecat",0);



	// Intialize some vairaibles
	$user_info['is_guest'] = true;

	$context['page_title'] = '';
    $context['page_description'] = '';
	$context['current_tab'] = '';
	$context['html_headers'] = '';

	$ID_MEMBER = 0;


 	$systemDB = new SystemMySQLDatabase($dbserver, $dbusername, $dbpassword);
	$db = $systemDB->getConnection();

	if (!$db)
	{
		$db = $systemDB->connect($dbserver, $dbusername, $dbpassword);

		if (!$db)
			DBError('We are experiencing database connection issues at this time and currently working on resolving the issue');

	}

	$selectDB = $systemDB->setDatabase($dbname);



	if ($selectDB == false)
	{
		DBError('DB Error: Unable to select the main database');
	}

	if (!defined('SKIPFIXREQUEST'))
	FixRequest();

	loadSession();
	LoadUserSettings();


    // Load forum software
	$forumSoftware = SystemGetCache("forumsoftware");
	if (!empty($forumSoftware))
	   $forumSoftware = unserialize($forumSoftware);
    else
    {
        $forumSoftware = array();

	   $result = $systemDB->query("select * from software ORDER by title ASC"
		,  __FILE__, __LINE__, $db);
        while ($row = $systemDB->fetch_assoc($result))
        {
            $forumSoftware[] = $row;
        }

        SystemWriteCache("forumsoftware",serialize($forumSoftware));
    }

    $smarty->assign("forumsoftware",$forumSoftware);


    // Load Forum Categories
	$forumcategories = SystemGetCache("forumcategories");
	if (!empty($forumcategories))
	   $forumcategories = unserialize($forumcategories);
    else
    {
        $forumcategories = array();

	   $result = $systemDB->query("select * from categories ORDER by title ASC"
		,  __FILE__, __LINE__, $db);
        while ($row = $systemDB->fetch_assoc($result))
        {
            $forumcategories[] = $row;
        }

        SystemWriteCache("forumcategories",serialize($forumcategories));
    }

    $smarty->assign("forumcategories",$forumcategories);



	$user_info['ip'] = htmlspecialchars($_SERVER['REMOTE_ADDR'],ENT_QUOTES);
	writeLog();


}

function DBError($error = '')
{
	global $smarty, $context, $ez_logs_path;

//	error_log(date("m-d-Y, g:i:s a") . " " . $error . "\n" ,3,$ez_logs_path . 'dberr.txt');

    if (defined('SIMPLECORE'))
    {
        die("Error: " . $error);
        exit();
    }

	$context['page_title'] = 'System Database Issue';
	$context['smarty_template'] = 'message.htm';

	$smarty->assign("MESSAGE",$error);

	DisplayPage();
	exit();
}

function DisplayPage()
{
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1');
    header('X-Content-Type-Options: nosniff');
	obExit(null, null, true);
}

function template_header()
{
	global $smarty;

	$smarty->display('header.htm');

}

function template_footer()
{
	global $smarty;

	$smarty->display('footer.htm');

};

function obExit($header = null, $do_footer = null, $from_index = false)
{
	global $context, $settings, $ez_site_path, $user_info, $txt, $ez_site_url, $smarty, $user_settings;
	static $header_done = false, $footer_done = false;

	$smarty->assign("PAGE_TITLE", $context['page_title']);
    $smarty->assign("PAGE_DESCRIPTION", $context['page_description']);
	$smarty->assign("CURRENT_TAB", $context['current_tab']);
	$smarty->assign("SCRIPTURL", $ez_site_url );
	$smarty->assign("USERINFO",$user_info);
	$smarty->assign("RANDOM", time());
	$smarty->assign("HTML_HEADERS", $context['html_headers']);



	$do_header = $header === null ? !$header_done : $header;
	if ($do_footer === null)
		$do_footer = $do_header;


	if ($do_header)
	{

		template_header();
		$header_done = true;
	}


	if ($do_footer)
	{

		if (isset($context['smarty_template']))
		{
		//	if (file_exists($smarty->template_dir . "/" . $context['smarty_template']))
				$smarty->display($context['smarty_template']);

		}


		if (!$footer_done)
		{
			$footer_done = true;
			template_footer();

		}
	}
	// Store user agent for checks later for session checks
	$_SESSION['USER_AGENT'] = $_SERVER['HTTP_USER_AGENT'];


}

function Redirect($url)
{

	header("Location: $url");
	exit;
}

function CheckBasicPageViewPermission($perm = 'home')
{
	global $user_info, $context, $ez_site_url;

	// No guests allowed
	if ($user_info['is_guest'])
	{
		$context['html_headers'] = '<meta http-equiv="refresh" content="5;url=' . $ez_site_url . 'login.php" />';

		fatal_error("You are not logged into the website. Please login in order to access this page");
	}

}

function AdminOnly()
{
	global $user_info, $context, $ez_site_url;

	if (!$user_info['is_admin'])
	{
		$context['html_headers'] = '<meta http-equiv="refresh" content="5;url=' . $ez_site_url . '" />';

		fatal_error("You do not have permission to access this page!");
	}

}

function isAllowedTo($permission = '')
{
	global $txt;

	$perm = allowedTo($permission);
	if ($perm)
		return true;
	else
		fatal_error($txt['cannot_' . $permission],false);

}

function allowedTo($permission = '')
{
	global $ezcPermissions, $user_info;

	if (isset($user_info['is_admin']) && $user_info['is_admin'])
		return true;

	foreach($ezcPermissions as $perm)
	{
		if ($perm['title'] == $permission)
		{
			if ($perm['allow'])
				return true;
			else
				return false;
		}
	}


	return true;
}

function Countries()
{
	return array(
		 "US" =>"United States",
		 "CA" =>"Canada",
		 "AF" =>"Afghanistan",
		 "AL" =>"Albania",
		 "DZ" =>"Algeria",
		 "AS" =>"American Samoa",
		 "AD" =>"Andorra",
		 "AI" =>"Anguilla",
		 "AQ" =>"Antarctica",
		 "AG" =>"Antiqua and Barbuda",
		 "AR" =>"Argentina",
		 "AM" =>"Armenia",
		 "AW" =>"Aruba",
		 "AU" =>"Australia",
		 "AT" =>"Austria",
		 "AZ" =>"Azerbaijan",
		 "BS" =>"Bahamas",
		 "BH" =>"Bahrain",
		 "BD" =>"Bangladesh",
		 "BB" =>"Barbados",
		 "BY" =>"Belarus",
		 "BE" =>"Belgium",
		 "BZ" =>"Belize",
		 "BJ" =>"Benin",
		 "BM" =>"Bermuda",
		 "BT" =>"Bhutan",
		 "BO" =>"Bolivia",
		 "BV" =>"Bouvet Islands",
		 "BR" =>"Brazil",
		 "IO" =>"British Indian Ocean Territory",
		 "VI" =>"British Virgin Islands",
		 "BN" =>"Brunei",
		 "BG" =>"Bulgaria",
		 "BF" =>"Burkina Faso",
		 "BI" =>"Burundi",
		 "KH" =>"Cambodia",
		 "CM" =>"Cameroon",
		 "CV" =>"Cape Verde",
		 "KY" =>"Cayman Islands",
		 "CF" =>"Central African Republic",
		 "TD" =>"Chad",
		 "CL" =>"Chile",
		 "CN" =>"China",
		 "CO" =>"Colombia",
		 "KM" =>"Comoros",
		 "CG" =>"Congo",
		 "CR" =>"Costa Rica",
		 "CI" =>"Cote D'Ivoire",
		 "HR" =>"Croatia",
         "CW" => "Curacao",
		 "CY" =>"Cyprus",
		 "CZ" =>"Czech Republic",
		 "DK" =>"Denmark",
		 "DJ" =>"Djibouti",
		 "DM" =>"Dominica",
		 "DO" =>"Dominican Republic",
		 "EG" =>"Egypt",
		 "SV" =>"El Salvador",
		 "EC" =>"Equador",
		 "GQ" =>"Equatorial Guinea",
		 "ER" =>"Eritrea",
		 "EE" =>"Estonia",
		 "ET" =>"Ethiopia",
		 "FK" =>"Falkland Islands",
		 "FO" =>"Faroe Islands",
		 "FM" =>"Federated States of Micronesia",
		 "FJ" =>"Fiji",
		 "FI" =>"Finland",
		 "FR" =>"France",
		 "GF" =>"French Guiana",
		 "PF" =>"French Polynesia",
		 "GA" =>"Gabon",
		 "GM" =>"Gambia",
		 "GE" =>"Georgia",
		 "DE" =>"Germany",
		 "GH" =>"Ghana",
		 "GI" =>"Gibraltar",
		 "GR" =>"Greece",
		 "GL" =>"Greenland",
		 "GD" =>"Grenada",
		 "GP" =>"Guadeloupe",
		 "GU" =>"Guam",
		 "GT" =>"Guatemala",
		 "GN" =>"Guinea",
		 "GW" =>"Guinea-Bissau",
		 "GY" =>"Guyana",
		 "HT" =>"Haiti",
		 "HN" =>"Honduras",
		 "HK" =>"Hong Kong",
		 "HU" =>"Hungary",
		 "IS" =>"Iceland",
		 "IN" =>"India",
		 "ID" =>"Indonesia",
		 "IR" => "Iran",
		 "IQ" => "Iraq",
		 "IE" =>"Ireland",
		 "IL" =>"Israel",
		 "IT" =>"Italy",
		 "JM" =>"Jamaica",
		 "JP" =>"Japan",
		 "JO" =>"Jordan",
		 "KZ" =>"Kazakhstan",
		 "KE" =>"Kenya",
		 "KI" =>"Kiribati",
		 "KW" =>"Kuwait",
		 "KG" =>"Kyrgyzstan",
		 "LA" =>"Laos",
		 "LV" =>"Latvia",
		 "LB" =>"Lebanon",
		 "LS" =>"Lesotho",
		 "LR" =>"Liberia",
		 "LI" =>"Liechtenstein",
		 "LT" =>"Lithuania",
		 "LU" =>"Luxembourg",
		 "MO" =>"Macau",
		 "MG" =>"Madagascar",
		 "MW" =>"Malawi",
		 "MY" =>"Malaysia",
		 "MV" =>"Maldives",
		 "ML" =>"Mali",
		 "MT" =>"Malta",
		 "MH" =>"Marshall Islands",
		 "MQ" =>"Martinique",
		 "MK" =>"Macedonia",
		 "MR" =>"Mauritania",
		 "YT" =>"Mayotte",
		 "FX" =>"Metropolitan France",
		 "MX" =>"Mexico",
		 "MD" =>"Moldova",
		 "MN" =>"Mongolia",
		 "MA" =>"Morocco",
		 "MZ" =>"Mozambique",
		 "NA" =>"Namibia",
		 "NR" =>"Nauru",
		 "NP" =>"Nepal",
		 "NL" =>"Netherlands",
		 "AN" =>"Netherlands Antilles",
		 "NC" =>"New Caledonia",
		 "NZ" =>"New Zealand",
		 "NI" =>"Nicaragua",
		 "NE" =>"Niger",
		 "NG" =>"Nigeria",
		 "MP" =>"Northern Mariana Islands",
		 "NO" =>"Norway",
		 "OM" =>"Oman",
		 "PK" =>"Pakistan",
		 "PW" =>"Palau",
		 "PA" =>"Panama",
		 "PG" =>"Papua New Guinea",
		 "PY" =>"Paraguay",
		 "PE" =>"Peru",
		 "PE" =>"Peru",
		 "PH" =>"Philippines",
		 "PN" =>"Pitcairn",
		 "PL" =>"Poland",
		 "PT" =>"Portugal",
		 "PR" =>"Puerto Rico",
		 "QA" =>"Qatar",
		 "KR" =>"Republic of Korea",
		 "RE" =>"Reunion",
		 "RO" =>"Romania",
		 "RU" =>"Russia",
		 "ST" =>"Sao Tome and Principe",
		 "SA" =>"Saudi Arabia",
		 "SN" =>"Senegal",
		 "SC" =>"Seychelles",
		 "SL" =>"Sierra Leone",
		 "SG" =>"Singapore",
		 "SK" =>"Slovakia",
		 "SI" =>"Slovenia",
		 "SB" =>"Solomon Islands",
		 "SO" =>"Somalia",
		 "ZA" =>"South Africa",
		 "ES" =>"Spain",
		 "LK" =>"Sri Lanka",
		 "SH" =>"St. Helena",
		 "KN" =>"St. Kitts and Nevis",
		 "LC" =>"St. Lucia",
		 "VC" =>"St. Vincent and the Grenadines",
		 "SD" =>"Sudan",
		 "SR" =>"Suriname",
		 "SJ" =>"Svalbard and Jan Mayen Islands",
		 "SZ" =>"Swaziland",
		 "SE" =>"Sweden",
		 "CH" =>"Switzerland",
		 "SY" =>"Syria",
		 "TW" =>"Taiwan",
		 "TJ" =>"Tajikistan",
		 "TZ" =>"Tanzania",
		 "TH" =>"Thailand",
		 "TG" =>"Togo",
		 "TO" =>"Tonga",
		 "TT" =>"Trinidad and Tobago",
		 "TR" =>"Turkey",
		 "TM" =>"Turkmenistan",
		 "TC" =>"Turks and Caicos Islands",
		 "TV" =>"Tuvalu",
		 "UG" =>"Uganda",
		 "UA" =>"Ukraine",
		 "AE" =>"United Arab Emirates",
		 "UK" =>"United Kingdom",
		 "UY" =>"Uruguay",
		 "UZ" =>"Uzbekistan",
		 "VU" =>"Vanuatu",
		 "VA" =>"Vatican City",
		 "VE" =>"Venezuela",
		 "VN" =>"Vietnam",
		 "EH" =>"Western Sahara",
		 "YE" =>"Yemen",
		 "YU" =>"Yugoslavia",
		 "ZR" =>"Zaire",
		 "ZM" =>"Zambia",
		 "ZW" =>"Zimbabwe")
		 ;
}

function States()
{
	return array(
		"AL" => "Alabama",
		"AK" => "Alaska",
		"AZ" => "Arizona",
		"AR" => "Arkansas",
		"CA" => "California",
		"CO" => "Colorado",
		"CT" => "Connecticut",
		"DE" => "Delaware",
		"DC" => "District of Columbia",
		"FL" => "Florida",
		"GA" => "Georgia",
		"HI" => "Hawaii",
		"ID" => "Idaho",
		"IL" => "Illinois",
		"IN" => "Indiana",
		"IA" => "Iowa",
		"KS" => "Kansas",
		"KY" => "Kentucky",
		"LA" => "Louisiana",
		"ME" => "Maine",
		"MD" => "Maryland",
		"MA" => "Massachusetts",
		"MI" => "Michigan",
		"MN" => "Minnesota",
		"MS" => "Mississippi",
		"MO" => "Missouri",
		"MT" => "Montana",
		"NE" => "Nebraska",
		"NV" => "Nevada",
		"NH" => "New Hampshire",
		"NJ" => "New Jersey",
		"NM" => "New Mexico",
		"NY" => "New York",
		"NC" => "North Carolina",
		"ND" => "North Dakota",
		"OH" => "Ohio",
		"OK" => "Oklahoma",
		"OR" => "Oregon",
		"PA" => "Pennsylvania",
		"RI" => "Rhode Island",
		"SC" => "South Carolina",
		"SD" => "South Dakota",
		"TN" => "Tennessee",
		"TX" => "Texas",
		"UT" => "Utah",
		"VT" => "Vermont",
		"VA" => "Virginia",
		"WA" => "Washington",
		"WV" => "West Virginia",
		"WI" => "Wisconsin",
		"WY" => "Wyoming",



        );
}

function CanadianProvinces()
{
    return array(
        "ON" => "Ontario",
        "QC" => "Quebec",
        "NS" => "Nova Scotia",
        "NB" => "New Brunswick",
        "MB" => "Manitoba",
        "BC" => "British Columbia",
        "PE" => "Prince Edward Island",
        "SK" => "Saskatchewan",
        "AL" => "Alberta",
        "NL" => "Newfoundland and Labrador",

      );
}




function fatal_error($error = '', $is404error = false, $errorTitle = '')
{
	global $context, $txt, $smarty;


	if (defined('SIMPLECORE'))
	{
		die("$error");
		exit;
	}

	if (!empty($errorTitle))
		$context['page_title'] = $errorTitle;
	else
		$context['page_title'] = 'An error has occurred';

    if ($is404error == true)
        header("HTTP/1.0 404 Not Found");


	// Set no index tag
	$context['no_index'] = true;

	$context['smarty_template'] = 'message.htm';

	$smarty->assign("MESSAGE",$error);

	DisplayPage();
	exit();
}

function timeformat($log_time, $show_today = true, $offset_type = false)
{
	global $context, $user_info, $txt,  $gallerySettings, $smcFunc;

$txt['ezc_today'] = '<strong>Today</strong> at ';
$txt['ezc_yesterday'] = '<strong>Yesterday</strong> at ';
$txt['ezc_lang_locale'] = 'en_US';
$txt['lang_character_set'] = 'ISO-8859-1';
$txt['lang_rtl'] = false;
$txt['lang_capitalize_dates'] = true;
$txt['days'] = array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday');
$txt['days_short'] = array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat');
$txt['months'] = array(1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
$txt['months_titles'] = array(1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
$txt['months_short'] = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');

$user_info['time_format'] = '%B %d, %Y, %I:%M:%S %p';



	// Offset the time.
	if (!$offset_type)
		$time = $log_time + (  0) * 3600;
	// Just the forum offset?
	elseif ($offset_type == 'forum')
		$time = $log_time +  0 * 3600;
	else
		$time = $log_time;

	// We can't have a negative date (on Windows, at least.)
	if ($log_time < 0)
		$log_time = 0;


if (!empty($user_info['timezone']) && $user_info['is_admin'] == false)
{
//$offset = (!empty($user_info['timezone']) ? $user_info['timezone_offset'] : 0);
//$time = $log_time + ($offset +  0) * 3600;
    $time = zone_timezone_timestamp(true,$time);
}

	// Today and Yesterday?
	if ( $show_today === true)
	{
		// Get the current time.
		$nowtime = forum_time();

		$then = @getdate($time);
		$now = @getdate($nowtime);

		// Try to make something of a time format string...
		$s = strpos($user_info['time_format'], '%S') === false ? '' : ':%S';
		if (strpos($user_info['time_format'], '%H') === false && strpos($user_info['time_format'], '%T') === false)
		{
			$h = strpos($user_info['time_format'], '%l') === false ? '%I' : '%l';
			$today_fmt = $h . ':%M' . $s . ' %p';
		}
		else
			$today_fmt = '%H:%M' . $s;

		// Same day of the year, same year.... Today!
		if ($then['yday'] == $now['yday'] && $then['year'] == $now['year'])
			return $txt['ezc_today'] . timeformat($log_time, $today_fmt, $offset_type);

		// Day-of-year is one less and same year, or it's the first of the year and that's the last of the year...
		//if ( $gallerySettings['todayMod'] == '2' && (($then['yday'] == $now['yday'] - 1 && $then['year'] == $now['year']) || ($now['yday'] == 0 && $then['year'] == $now['year'] - 1) && $then['mon'] == 12 && $then['mday'] == 31))
		//	return $txt['ezc_yesterday'] . timeformat($log_time, $today_fmt, $offset_type);
	}

	$str = !is_bool($show_today) ? $show_today : $user_info['time_format'];

	if (setlocale(LC_TIME, $txt['ezc_lang_locale']))
	{
		foreach (array('%a', '%A', '%b', '%B') as $token)
			if (strpos($str, $token) !== false)
				$str = str_replace($token, !empty($txt['lang_capitalize_dates']) ? $smcFunc['ucwords'](strftime($token, $time)) : strftime($token, $time), $str);
	}
	else
	{
		// Do-it-yourself time localization.  Fun.
		foreach (array('%a' => 'days_short', '%A' => 'days', '%b' => 'months_short', '%B' => 'months') as $token => $text_label)
			if (strpos($str, $token) !== false)
				$str = str_replace($token, $txt[$text_label][(int) strftime($token === '%a' || $token === '%A' ? '%w' : '%m', $time)], $str);
		if (strpos($str, '%p'))
			$str = str_replace('%p', (strftime('%H', $time) < 12 ? 'am' : 'pm'), $str);
	}

	// Windows doesn't support %e; on some versions, strftime fails altogether if used, so let's prevent that.
	//if ($context['server']['is_windows'] && strpos($str, '%e') !== false)
	//	$str = str_replace('%e', ltrim(strftime('%d', $time), '0'), $str);

	// Format any other characters..
	return strftime($str, $time);
}

function forum_time($use_user_offset = true, $timestamp = null)
{
	global $user_info;

	if ($timestamp === null)
		$timestamp = time();
	elseif ($timestamp == 0)
		return 0;

	return $timestamp + (($use_user_offset ? 0 : 0)) * 3600;
}

function format_size($size, $round = 0)
{
    //Size must be bytes!
    $sizes = array('B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
    for ($i=0; $size > 1024 && $i < count($sizes) - 1; $i++) $size /= 1024;
    return round($size,$round).$sizes[$i];
}



function IsValidEmail($email)
{
	return preg_match('/^(?!(?:(?:\x22?\x5C[\x00-\x7E]\x22?)|(?:\x22?[^\x5C\x22]\x22?)){255,})(?!(?:(?:\x22?\x5C[\x00-\x7E]\x22?)|(?:\x22?[^\x5C\x22]\x22?)){65,}@)(?:(?:[\x21\x23-\x27\x2A\x2B\x2D\x2F-\x39\x3D\x3F\x5E-\x7E]+)|(?:\x22(?:[\x01-\x08\x0B\x0C\x0E-\x1F\x21\x23-\x5B\x5D-\x7F]|(?:\x5C[\x00-\x7F]))*\x22))(?:\.(?:(?:[\x21\x23-\x27\x2A\x2B\x2D\x2F-\x39\x3D\x3F\x5E-\x7E]+)|(?:\x22(?:[\x01-\x08\x0B\x0C\x0E-\x1F\x21\x23-\x5B\x5D-\x7F]|(?:\x5C[\x00-\x7F]))*\x22)))*@(?:(?:(?!.*[^.]{64,})(?:(?:(?:xn--)?[a-z0-9]+(?:-[a-z0-9]+)*\.){1,126}){1,}(?:(?:[a-z][a-z0-9]*)|(?:(?:xn--)[a-z0-9]+))(?:[a-z0-9]+)*)|(?:\[(?:(?:IPv6:(?:(?:[a-f0-9]{1,4}(?::[a-f0-9]{1,4}){7})|(?:(?!(?:.*[a-f0-9][:\]]){7,})(?:[a-f0-9]{1,4}(?::[a-f0-9]{1,4}){0,5})?::(?:[a-f0-9]{1,4}(?::[a-f0-9]{1,4}){0,5})?)))|(?:(?:IPv6:(?:(?:[a-f0-9]{1,4}(?::[a-f0-9]{1,4}){5}:)|(?:(?!(?:.*[a-f0-9]:){5,})(?:[a-f0-9]{1,4}(?::[a-f0-9]{1,4}){0,3})?::(?:[a-f0-9]{1,4}(?::[a-f0-9]{1,4}){0,3}:)?)))?(?:(?:25[0-5])|(?:2[0-4][0-9])|(?:1[0-9]{2})|(?:[1-9]?[0-9]))(?:\.(?:(?:25[0-5])|(?:2[0-4][0-9])|(?:1[0-9]{2})|(?:[1-9]?[0-9]))){3}))\]))$/iD', $email);
}


function SendEmail($to,$subject,$message,$fromemail = '',$fromname = 'ForumRankings.net',$bbcAddress = '', $peviewID = 0,$sendToList = array(),$onlyHTML = false, $charset = '')
{
	global $ez_site_path;

	if (empty($fromemail))
		$fromemail = SUPPORT_EMAIL;


	if (!empty($_SERVER['HTTP_HOST'])  && empty($peviewID))
	{


	   if (substr_count($fromemail,"@") === 0)
       {
        $fromemail = 'noreply@' . $fromemail;
       }
       else
       {

    	$emaildomain = $_SERVER['HTTP_HOST'];

    	$emaildomain = str_replace("www.","",$emaildomain);

    	$tmp = explode("@",$fromemail);

    	$fromemail = $tmp[0] . "@" . $emaildomain;
        }
	//echo $fromemail;
	}




	require_once ($ez_site_path . '/_core/class.phpmailer.php');
	require_once ($ez_site_path . '/_core/class.smtp.php');
	//include("class.smtp.php"); // optional, gets called from within class.phpmailer.php if not already loaded

	$mail             = new PHPMailer();

	$body             = $message;
	//$body             = eregi_replace("[\]",'',$body);

	$mail->IsSMTP(); // telling the class to use SMTP

   // if (SUPPORT_EMAIL == $fromemail)
	//   $mail->Host       =  MAIN_SYSTEM_IP; // SMTP server
   //else
   $mail->Host       =  '127.0.0.1';

	$mail->SMTPDebug  = 0;                     // enables SMTP debug information (for testing)
	                                           // 1 = errors and messages
	                                           // 2 = messages only

       // $mail->SMTPAuth   =  true;                  // enable SMTP authentication
	//$mail->SMTPSecure = "ssl";                 // sets the prefix to the servier
	$mail->Port       = 25;                   // set the SMTP port for the GMAIL server


    if (!empty($charset))
        $mail->CharSet = $charset;

    // Disable send grid
    //$peviewID = 0;


	$mail->SetFrom($fromemail, $fromname );



	$mail->Subject    = $subject;


	//$mail->AltBody    = "To view the message, please use an HTML compatible email viewer!"; // optional, comment out and test

	$mail->MsgHTML($body);
    if ($onlyHTML == true)
    {
        $mail->AltBody = "";
    }


	$mail->AddAddress($to, "");

    foreach($sendToList as $email)
    {
        $mail->AddAddress($email, "");
    }


	if (!empty($bbcAddress))
		$mail->AddBCC($bbcAddress);

	if(!$mail->Send()) {
	  return "Mailer Error: " . $mail->ErrorInfo;
	} else {
	  return 'Mail Sent';
	}


}



function IsLatinANSIString($str)
{
    return (preg_match("/^[\\x00-\\xFF]*$/u", $str) === 1);
}

function email_hash($email)
{
	return sprintf('%u', crc32(strtolower($email))) . strlen($email);
}



function AddToTaskLog($taskname = '')
{
    global $db;

    $taskname = addslashes($taskname);

    $t = time();
/*
    $systemDB->query("DELETE FROM task_log WHERE task = '$taskname'", __FILE__, __LINE__, $db);

    $systemDB->query("INSERT INTO task_log (task,lastruntime) VALUES ('$taskname','$t')", __FILE__, __LINE__, $db);
*/

}


function GetCountryFlag($countrycode)
{
	if ($countrycode != '')
	{
		return '<img src="/images/flags/' . $countrycode . '.png" alt="' . $countrycode . '" />';
	}
	else
		return '';

}



function SystemWriteCache($cacheKey, $data)
{
	global $ez_full_path;
	$contents = '<?php
	$data = ' . "'" . addcslashes($data, '\\\'') . "';
?>";
	file_put_contents($ez_full_path . 'cache/system/' . $cacheKey . '.php',$contents);


}

function SystemGetCache($cacheKey)
{
	global $ez_full_path;
	$filename = $ez_full_path . 'cache/system/' . $cacheKey . '.php';

	if (!file_exists($filename))
		return '';
	else
	{
		//include_once($filename);
		$data = '';
		$cacheData = file_get_contents($filename);
		//<?php
		$cacheData = substr($cacheData,5,-2);
		eval($cacheData);


		return $data;

	}

}



function createRandomPassword($maxLength = 7)
{

    $chars = "abcdefghijkmnpqrstuvwxyz23456789";

    srand((double)microtime()*1000000);

    $i = 0;

    $pass = '' ;



    while ($i <= $maxLength)
    {

        $num = rand() % 33;

        $tmp = substr($chars, $num, 1);

        $pass = $pass . $tmp;

        $i++;

    }



    return $pass;



}


function LogAction($action = 'login', $data = '', $accountID = 0)
{
	global $ID_ACCOUNT, $db, $user_info;

    if (empty($accountID))
        $accountID = $ID_ACCOUNT;

	if (empty($accountID))
		$accountID = 0;

	$ip = $_SERVER['REMOTE_ADDR'];

	$t = time();

	$isadmin = 0;
	if ($user_info['is_admin'])
		$isadmin = 1;

/*
			$systemDB->query("INSERT INTO log_actions
			(ID_ACCOUNT, ip, action, data, date,isadmin)
			VALUES ('$accountID', '$ip', '$action','$data','$t','$isadmin')",__FILE__,__LINE__,$db);
            */
}

function formatUrlsInText($text,$newWindow = true){


            $reg_exUrl = "/(http|https|ftp|ftps)\:\/\/[a-zA-Z0-9\-\.]+\.[a-zA-Z]{2,3}(\/\S*)?/";
            preg_match_all($reg_exUrl, $text, $matches);
            $usedPatterns = array();
            foreach($matches[0] as $pattern){
                if(!array_key_exists($pattern, $usedPatterns)){
                    $usedPatterns[$pattern]=true;
                    $text = str_replace  ($pattern, '<a href="' . $pattern . '" target="_blank">' . $pattern . '</a>', $text);
                }
            }
            return $text;
}


function RunCurlQuery($url,$fields = '',$sleep = 1)
{
	sleep($sleep);

	$ch = curl_init($url);
	curl_setopt($ch,    CURLOPT_RETURNTRANSFER, 1);
	//curl_setopt($ch,    CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
	//curl_setopt($ch,    CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
	curl_setopt($ch,    CURLOPT_FOLLOWLOCATION, 1);
	if (!empty($fields))
	curl_setopt($ch,    CURLOPT_POSTFIELDS, $fields);
	$data = trim(curl_exec($ch));



	return $data;

}

function get_passed_hours($startDate,$endDate)
{
    return round(($endDate - $startDate) / 3600,2);
}


function zone_utcTimestamp($logTime = 0)
{

	if($logTime <= 0)
		$logTime = time();

	$dayTimeSave = date("I", $logTime);
	$currentGMT = date("Z", $logTime);


	return ($logTime - $currentGMT - $dayTimeSave);
}

function zone_timezone_timestamp($use_user_offset = true, $timestamp = null)
{
	global $user_info, $modSettings;

	if ($timestamp === null)
		$timestamp = time();
	elseif ($timestamp <= 0)
		$timestamp = 0;

	$utcTimestamp = zone_utcTimestamp($timestamp);

	//Return the Userbased Time Offset?
	if($use_user_offset && !empty($user_info['timezone']))
		return $utcTimestamp + $user_info['timezone_offset'];

}


function Dot2LongIP ($IPaddr)
{
    if ($IPaddr == "")
    {
    return 0;
    } else {
     $ips = explode("\.", "$IPaddr");
     return ($ips[3] + $ips[2] * 256 + $ips[1] * 256 * 256 + $ips[0] * 256 * 256 * 256);
    	}
}


function get_websitethumbnail($url,$image_size = "100x120")
{
    $api_url = "http://api.page2images.com/restfullink";
    $apikey = SCREENSHOT_APIKEY;
    // URL can be those formats: http://www.google.com https://google.com google.com and www.google.com
    // But free rate plan does not support SSL link.
    //$url = "http://www.google.com";
    $device = 6; // 0 - iPhone4, 1 - iPhone5, 2 - Android, 3 - WinPhone, 4 - iPad, 5 - Android Pad, 6 - Desktop
    $loop_flag = TRUE;
    $timeout = 120; // timeout after 120 seconds
    set_time_limit($timeout+10);
    $start_time = time();
    $timeout_flag = false;

    while ($loop_flag) {
        // We need call the API until we get the screenshot or error message
        try {
            $para = array(
                "p2i_url" => $url,
                "p2i_key" => SCREENSHOT_APIKEY,
                "p2i_device" => $device,
                "p2i_screen" => "1024x768",
                "p2i_size" => $image_size,
                "p2i_imageformat" => "jpg",
            );

            $para2 = array();


            // connect page2images server
            $response = connect_screenshot($api_url, $para);

            if (empty($response)) {
                $loop_flag = FALSE;
                // something error
                echo "something error";
                return 0;
                break;
            } else {
                $json_data = json_decode($response);
                echo $response;
                if (empty($json_data->status)) {
                    $loop_flag = FALSE;
                    // api error
                    echo 'API Error';
                    return 0;
                    break;
                }
            }
            switch ($json_data->status) {
                case "error":
                    // do something to handle error
                    $loop_flag = FALSE;
                    echo $json_data->errno . " " . $json_data->msg;
                    echo 'Image errors';
                    return 0;
                    break;
                case "finished":
                    // do something with finished. For example, show this image
                    echo "<img src='$json_data->image_url'>";
                    // Or you can download the image from our server
                    $loop_flag = FALSE;
                    return $json_data->image_url;
                    break;
                case "processing":
                default:
                    if ((time() - $start_time) > $timeout) {
                        $loop_flag = false;
                        $timeout_flag = true; // set the timeout flag. You can handle it later.
                    } else {
                        echo 'processing';
                        sleep(3); // This only work on windows.
                    }
                    break;
            }
        } catch (Exception $e) {
            // Do whatever you think is right to handle the exception.
            $loop_flag = FALSE;
            echo 'Caught exception: ', $e->getMessage(), "\n";
            return 0;
        }
    }

    if ($timeout_flag) {
        // handle the timeout event here
        echo "Error: Timeout after $timeout seconds.";
        return 0;
    }
}
// curl to connect server
function connect_screenshot($url, $para)
{
    if (empty($para)) {
        return false;
    }

    //print_r($para);
   // echo $url;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($para));
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    $data = curl_exec($ch);
    curl_close($ch);
    return $data;
}


function RecountForumSoftware($forumsoftware  = 0)
{
    global $db, $systemDB;

    $result = $systemDB->query("select count(*) as total from sites where removed = 0 AND ID_SOFTWARE = $forumsoftware",  __FILE__, __LINE__, $db);
    $countRow = $systemDB->fetch_assoc($result);
    $systemDB->query("UPDATE software SET totalsites = " . $countRow['total'] . " where ID_SOFTWARE = $forumsoftware",  __FILE__, __LINE__, $db);
}

function RecountForumCategory($category = 0)
{
    global $db, $systemDB;
    $result = $systemDB->query("select count(*) as total from sites where removed = 0 AND ID_CAT = $category",  __FILE__, __LINE__, $db);
    $countRow = $systemDB->fetch_assoc($result);
    $systemDB->query("UPDATE categories SET totalsites = " . $countRow['total'] . " where ID_CAT = $category",  __FILE__, __LINE__, $db);
}

function RecountForumNetwork($network = 0)
{
    global $db, $systemDB;
    $result = $systemDB->query("select count(*) as total from sites where removed = 0 AND ID_NETWORK = $network",  __FILE__, __LINE__, $db);
    $countRow = $systemDB->fetch_assoc($result);
    $systemDB->query("UPDATE network SET totalsites = " . $countRow['total'] . " where ID_NETWORK = $network",  __FILE__, __LINE__, $db);
}

function ForumRank_GetSiteStats($id = 0)
{
    global $db, $systemDB;


    try
    {
        $result = $systemDB->query("SELECT ID_USER,ID_SITE,ID_SOFTWARE,url,members,posts,topics,rank,failedtimes,LAST_ID_RANKREPORT,CURRENT_ID_RANKREPORT
        FROM sites WHERE ID_SITE = $id AND removed = 0",__FILE__,__LINE__,$db);
        $siteRow = $systemDB->fetch_assoc($result);
        if (substr($siteRow['url'],-1,1) != '/')
            $siteRow['url'] .= '/';

        $magicKey = sha1($siteRow['ID_USER'] . '-' . DOWNLOADS_MAGICKEY);


        $url = $siteRow['url'] . 'forumrankcheck.php?checkkey=' . $magicKey;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        if (substr_count($url,"https://"))
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array("User-Agent: ForumRankings.net"));

        $data = curl_exec($ch);
        curl_close($ch);

        if (empty($data))
        {
            $systemDB->query("UPDATE sites SET failedtimes = failedtimes + 1 where ID_SITE = $id",  __FILE__, __LINE__, $db);
            return false;
        }



        $forumData = json_decode($data, true);

        if (empty($forumData))
        {
            $systemDB->query("UPDATE sites SET failedtimes = failedtimes + 1 where ID_SITE = $id",  __FILE__, __LINE__, $db);
            return false;
        }


        $totalPosts = (int) $forumData['totalposts'];
        $totalTopics = (int) $forumData['totaltopics'];
        $totalMembers = (int) $forumData['totalmembers'];

        $forumSoftware = htmlspecialchars($forumData['forumsoftware'],ENT_QUOTES);
        $forumVersion = htmlspecialchars($forumData['forumversion'],ENT_QUOTES);
        $apiVersion = htmlspecialchars($forumData['apiversion'],ENT_QUOTES);

        // Insert rank report
        $t = time();
            	$systemDB->query("INSERT INTO rankreport
                (ID_SITE,ID_SOFTWARE,reportdate,rank,members,posts,topics,apiversion,forumversion)
                VALUES
                ('$id','" . $siteRow['ID_SOFTWARE'] . "','$t','" . $siteRow['rank'] . "','$totalMembers','$totalPosts','$totalTopics','$apiVersion','$forumVersion')
				 ",__FILE__,__LINE__,$db);


        $rankReportID = $systemDB->insert_id($db);

        $lastRankReportID = $siteRow['CURRENT_ID_RANKREPORT'];

        if (empty($lastRankReportID))
            $lastRankReportID = $rankReportID;

        // Update the site
        $systemDB->query("UPDATE sites SET failedtimes = 0,verified = 1,laststateupdatedate = '$t', members = '$totalMembers',posts = '$totalPosts',topics = '$totalTopics',LAST_ID_RANKREPORT = $lastRankReportID,CURRENT_ID_RANKREPORT = $rankReportID where ID_SITE = $id",  __FILE__, __LINE__, $db);


        return true;
    }
    catch (Exception $e)
    {

    }

    $systemDB->query("UPDATE sites SET failedtimes = failedtimes + 1 where ID_SITE = $id",  __FILE__, __LINE__, $db);
    if ($siteRow['failedtimes']>=7)
    {
      $systemDB->query("UPDATE sites SET verified = 0 where ID_SITE = $id",  __FILE__, __LINE__, $db);
      // Notify user it failed....for over a week




    }

    return false;
}


function RecountRanksForAllForums()
{
    global $db, $systemDB;

    $systemDB->query("CREATE TEMPORARY TABLE IF NOT EXISTS  `tempranktable` (
      `ID_RANK` int(11) unsigned NOT NULL AUTO_INCREMENT,
   ID_SITE int(11) unsigned,
   PRIMARY KEY (`ID_RANK`),
  KEY `ID_SITE` (`ID_SITE`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1",__FILE__,__LINE__,$db);

// Insert the stuff into table
$systemDB->query("INSERT INTO `tempranktable` (ID_SITE) SELECT ID_SITE FROM sites where removed = 0 AND (verified = 1 or scaped_success =1) ORDER BY posts DESC",__FILE__,__LINE__,$db);

// Update the ranks
$systemDB->query("UPDATE sites as s, tempranktable as t SET rank = t.ID_RANK WHERE s.ID_SITE = t.ID_SITE",__FILE__,__LINE__,$db);

 $systemDB->query("DROP TEMPORARY TABLE tempranktable",__FILE__,__LINE__,$db);

  // No longer verified
  $systemDB->query("UPDATE sites SET rank = 99999 where removed = 0 AND (verified = 0 AND scaped_success = 0)",__FILE__,__LINE__,$db);
}


function LoadChartsJavascript()
{
    global $smarty;

    $chartJavascript = '<script src="https://www.forumrankings.net/js/plugins/flot/excanvas.min.js"></script>
    <script src="https://www.forumrankings.net/js/plugins/flot/jquery.flot.js"></script>
    <script src="https://www.forumrankings.net/js/plugins/flot/jquery.flot.pie.js"></script>
    <script src="https://www.forumrankings.net/js/plugins/flot/jquery.flot.resize.js"></script>
    <script src="https://www.forumrankings.net/js/plugins/flot/jquery.flot.tooltip.min.js"></script>';

    $smarty->assign("chartjavascript",$chartJavascript);
}


function ForumRank_ScapeGetSiteStats($id = 0)
{
    global $db, $systemDB;


    try
    {
        $result = $systemDB->query("SELECT ID_USER,ID_SITE,ID_SOFTWARE,url,members,posts,topics,rank,failedtimes,LAST_ID_RANKREPORT,CURRENT_ID_RANKREPORT
        FROM sites WHERE ID_SITE = $id AND removed = 0",__FILE__,__LINE__,$db);
        $siteRow = $systemDB->fetch_assoc($result);
        if (substr($siteRow['url'],-1,1) != '/')
            $siteRow['url'] .= '/';

       // $magicKey = sha1($siteRow['ID_USER'] . '-' . DOWNLOADS_MAGICKEY);

        $urls = array();


        ECHO "Software: " . $siteRow['ID_SOFTWARE'] . "\n";

        // SMF
        if ($siteRow['ID_SOFTWARE'] == 1)
        {

             $urls[] = $siteRow['url'] . 'SSI.php?ssi_function=boardStats';
             $urls[] = $siteRow['url'] . '?action=forum';

        }

        // MyBB
        if ($siteRow['ID_SOFTWARE'] == 2)
        {
            $urls[] = $siteRow['url'];
        }

        // phpBB
        if ($siteRow['ID_SOFTWARE'] == 3)
        {
            $urls[] = $siteRow['url'];
        }

        // FluxBB
        if ($siteRow['ID_SOFTWARE'] == 4)
        {
           $urls[] = $siteRow['url'];
        }



        // IPB
        if ($siteRow['ID_SOFTWARE'] == 5)
        {
            $urls[] = $siteRow['url'];
        }

        // NodeBB
        if ($siteRow['ID_SOFTWARE'] == 6)
        {
            $urls[] = $siteRow['url'];
        }

        // Vanilla
        if ($siteRow['ID_SOFTWARE'] == 7)
        {
            $urls[] = $siteRow['url'];
        }

        // vBulletin
        if ($siteRow['ID_SOFTWARE'] == 8)
        {
            $urls[] = $siteRow['url'];
        }




        // Xenforo
        if ($siteRow['ID_SOFTWARE'] == 9)
        {
            $urls[] = $siteRow['url'];
        }

        // Flarum
        if ($siteRow['ID_SOFTWARE'] == 11)
        {
            $urls[] = $siteRow['url'];
        }


        // Elkarte
        if ($siteRow['ID_SOFTWARE'] == 12)
        {
            $urls[] = $siteRow['url'];
        }

        // Wolt Burning board
        if ($siteRow['ID_SOFTWARE'] == 13)
        {
            $urls[] = $siteRow['url'];
        }


        if (empty($urls))
        {
            return false;
        }

        $complete = 0;

        $totalPosts = (int) 0;
        $totalTopics = (int) 0;
        $totalMembers = (int) 0;


        foreach($urls as $url)
        {
            if ($complete == 1)
                continue;



            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);

            //if (substr_count($url,"https://"))
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);



            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array("User-Agent: ForumRankings.net"));

            $data = curl_exec($ch);
            curl_close($ch);



            if (empty($data))
            {
               $systemDB->query("UPDATE sites SET scapesite_failed = scapesite_failed + 1 where ID_SITE = $id",  __FILE__, __LINE__, $db);
                //return false;
                continue;
            }

            echo $url;
			$orginalSoftwareVersion = $siteRow['ID_SOFTWARE'];
            $fingerSoftware = FindSoftwareFingerPrint($data);
            if (!empty($fingerSoftware))
            	$siteRow['ID_SOFTWARE'] = $fingerSoftware;

              // SMF
            if ($siteRow['ID_SOFTWARE'] == 1)
            {

                $lines = explode("\n",$data);

                foreach($lines as $line)
                {


                    $line = trim($line);
                    $line = str_replace(",","",$line);


                    if (substr_count($line,"Total Members:") > 0)
                    {
                        preg_match('/Total Members:(.*?)>([0-9,]*)</i',$line,$matches);
						if (isset($matches[2]))
						{
							$matches[2] = str_replace(",", "", $matches[2]);

							$totalMembers = (int)$matches[2];
						}
                    }

                    if (substr_count($line,"Total Warriors:") > 0)
                    {
                        preg_match('/Total Warriors:(.*?)>([0-9,]*)</i',$line,$matches);
						if (isset($matches[2]))
                        	$totalMembers = (int) $matches[2];
                    }

                    if (substr_count($line,"Total Posts:") > 0)
                    {
                        preg_match('/Total Posts: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }
                    if (substr_count($line,"Total Topics:") > 0)
                    {
                        preg_match('/Total Topics: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Total Threads: ") > 0)
                    {
                        preg_match('/Total Threads: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }


                    if (substr_count($line,"Utenti in totale:") > 0)
                    {
                        preg_match('/Utenti in totale:(.*?)>([0-9,]*)</i',$line,$matches);
						if (isset($matches[2]))
						{
							$matches[2] = str_replace(",", "", $matches[2]);
							$totalMembers = (int)$matches[2];
						}
                    }

                    if (substr_count($line,"Post in totale:") > 0)
                    {
                        preg_match('/Post in totale: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Topic in totale: ") > 0)
                    {
                        preg_match('/Topic in totale: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }



                    //
                    if (substr_count($line,"Total des membres:") > 0)
                    {
						if (isset($matches[2]))
						{
							preg_match('/Total des membres:(.*?)>([0-9,]*)</i', $line, $matches);
							$totalMembers = (int)$matches[2];
						}
                    }

                    if (substr_count($line,"Total des messages:") > 0)
                    {
                        preg_match('/Total des messages: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Total des sujets: ") > 0)
                    {
                        preg_match('/Total des sujets: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }

                    // Russian
					/*
                    if (substr_count($line,"????? ?????????????:") > 0)
                    {
                        preg_match('/????? ?????????????:(.*?)>([0-9,]*)</i',$line,$matches);
                        $totalMembers = (int) $matches[2];
                    }

                    if (substr_count($line,"????? ?????????:") > 0)
                    {
                        preg_match('/????? ?????????: ([0-9,]*)/i',$line,$matches);
                        $totalPosts  = (int) $matches[1];
                    }

                    if (substr_count($line,"????? ???: ") > 0)
                    {
                        preg_match('/????? ???: ([0-9,]*)/i',$line,$matches);
                        $totalTopics  = (int) $matches[1];
                    }
					*/


                    // Spanish
                    if (substr_count($line,"Total de Usuarios") > 0)
                    {
                        preg_match('/Total de Usuarios:(.*?)>([0-9,]*)</i',$line,$matches);
						if (isset($matches[2]))
                       	 $totalMembers = (int) $matches[2];
                    }

                    if (substr_count($line,"Total de Mensajes:") > 0)
                    {
                        preg_match('/Total de Mensajes: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Total de Temas: ") > 0)
                    {
                        preg_match('/Total de Temas: ([0-9,]*)/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }



                     if (substr_count($line," Threads by ") > 0)
                    {
                      //  echo 'w00t';
                       // echo $line;
                        preg_match('/([0-9,]*) Posts in ([0-9,]*) Threads by ([0-9,]*)/i',$line,$matches);
                        $matches[1] = str_replace(",","",$matches[1]);
                        $matches[2] = str_replace(",","",$matches[2]);
                        $matches[3] = str_replace(",","",$matches[3]);

                        $totalPosts  = (int) $matches[1];
                        $totalTopics  =  (int) $matches[2];
                        $totalMembers = (int) $matches[3];

                    }


                     if (substr_count($line," Posts in ") > 0)
                    {
                        preg_match('/([0-9,]*) Posts in ([0-9,]*) Topics by ([0-9,]*)/i',$line,$matches);
						if (isset($matches[3]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$matches[2] = str_replace(",", "", $matches[2]);
							$matches[3] = str_replace(",", "", $matches[3]);
							$totalPosts = (int)$matches[1];
							$totalTopics = (int)$matches[2];
							$totalMembers = (int)$matches[3];
						}

                    }


                }

            }



            // MyBB
            if ($siteRow['ID_SOFTWARE'] == 2)
            {
                $lines = explode("\n",$data);
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);
                    if (substr_count($line," members registered.") > 0)
                    {
                        preg_match('/We currently have ([0-9,]*) members registered/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}
                    }
                    if (substr_count($line,"Our members have made a total of ") > 0)
                    {
                        preg_match('/Our members have made a total of ([0-9,]*) posts in ([0-9,]*) threads/i',$line,$matches);
                        $matches[1] = str_replace(",","",$matches[1]);
                        $matches[2] = str_replace(",","",$matches[2]);
                        $totalPosts  = (int) $matches[1];
                        $totalTopics  =  (int) $matches[2];
                    }



                }

            }





            // PHPBB
            if ($siteRow['ID_SOFTWARE'] == 3)
            {
                $lines = explode("\n",$data);
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);

                    if (substr_count($line,"Total members") > 0)
                    {
                        preg_match('/Total members <strong>([0-9,]*)<\/strong>/i',$line,$matches);
                        $matches[1] = str_replace(",","",$matches[1]);
                        $totalMembers = (int) $matches[1];
                        preg_match('/Total topics <strong>([0-9,]*)<\/strong>/i',$line,$matches);
                        $matches[1] = str_replace(",","",$matches[1]);
                        $totalTopics = (int) $matches[1];
                          preg_match('/Total posts <strong>([0-9,]*)<\/strong>/i',$line,$matches);
                          $matches[1] = str_replace(",","",$matches[1]);
                        $totalPosts = (int) $matches[1];
                    }
                    $line = str_replace(".","",$line);
                    if (substr_count($line,"Nuestros usuarios han publicado un total de") > 0)
                    {
                        preg_match('/Nuestros usuarios han publicado un total de ([0-9,]*) mensajes en ([0-9,]*) temas/i',$line,$matches);
                        $totalTopics = (int) $matches[2];
                        $totalPosts = (int) $matches[1];
                    }

                     if (substr_count($line,"usuarios registrados") > 0)
                    {
                        preg_match('/Tenemos ([0-9,]*) usuarios registrados/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}
                    }


                     if (substr_count($line,"Totaal aantal leden") > 0)
                    {
                        preg_match('/Totaal aantal leden <b>([0-9,]*)<\/b>/i',$line,$matches);
                        $matches[1] = str_replace(",","",$matches[1]);
                        $totalMembers = (int) $matches[1];
                        preg_match('/Totaal aantal topics <b>([0-9,]*)<\/b>/i',$line,$matches);
                        $matches[1] = str_replace(",","",$matches[1]);
                        $totalTopics = (int) $matches[1];
                          preg_match('/Totaal aantal posts <b>([0-9,]*)<\/b>/i',$line,$matches);
                          $matches[1] = str_replace(",","",$matches[1]);
                        $totalPosts = (int) $matches[1];
                    }


                }




            }


            // FluxBB
            if ($siteRow['ID_SOFTWARE'] == 4)
            {
                $lines = explode("\n",$data);
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);
                    if (substr_count($line,"Total number of registered users") > 0)
                    {
                        preg_match('/Total number of registered users: <strong>([0-9,]*)<\/strong>/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Total number of topics:") > 0)
                    {
                        preg_match('/Total number of topics: <strong>([0-9,]*)<\/strong>/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Total number of posts:") > 0)
                    {
                          preg_match('/Total number of posts: <strong>([0-9,]*)<\/strong>/i',$line,$matches);
						  if (isset($matches[1]))
						  {
							  $matches[1] = str_replace(",", "", $matches[1]);
							  $totalPosts = (int)$matches[1];
						  }
                    }



                }
            }
            
            
            // Burning board
            if ($siteRow['ID_SOFTWARE'] == 13)
            {
                $lines = explode("\n",$data);
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);
                    if (substr_count($line," Members") > 0)
                    {
                       // echo 'hey1';
                        preg_match('/<li>([0-9,]*) Members<\/li>/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}


                    }

                    if (substr_count($line," Threads") > 0)
                    {
                         //echo 'hey2';
                        preg_match('/<li>([0-9,]*) Threads<\/li>/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }

                    if (substr_count($line," Posts") > 0)
                    {
                        // echo 'hey3';
                       //   preg_match('/<li>([0-9,]*) Posts/i',$line,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }



                }
            }




            // IPB
            if ($siteRow['ID_SOFTWARE'] ==5)
            {
                $lines = explode("\n",$data);
                $previousLine = '';
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);
                   // echo $line;
                    if (substr_count($line,"Total Members") > 0)
                    {
                        preg_match('/<span class="value">([0-9,]*)<\/span>/i',$previousLine,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}

                    }

                    if (substr_count($line," registered members") > 0)
                    {
                        preg_match('/We have ([0-9,]*) registered members/i',$previousLine,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}

                    }
                    if (substr_count($line,"Our members have made a total of ") > 0)
                    {
                        preg_match('/Our members have made a total of ([0-9,]*) posts/i',$previousLine,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }



                    if (substr_count($line,"Total Posts") > 0)
                    {
                        preg_match('/<span class="value">([0-9,]*)<\/span>/i',$previousLine,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }

                    if (substr_count($line,"Total Members") > 0 && empty($totalMembers))
                    {
                        preg_match('/<span class=\'value\'>([0-9,]*)<\/span>/i',$previousLine,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}

                    }

                    if (substr_count($line,"Total Posts") > 0 && empty($totalPosts))
                    {
                        preg_match('/<span class=\'value\'>([0-9,]*)<\/span>/i',$previousLine,$matches);
						if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }


                    $previousLine = $line;

                }

            }


            // vBulletin
            if ($siteRow['ID_SOFTWARE'] == 8)
            {

                $lines = explode("\n",$data);
                $previousLine = '';
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);
                    if (substr_count($line,"Members: ") > 0)
                    {
                        preg_match('/Members: ([0-9,]*)/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}
                    }
                    if (substr_count($line,"Posts: ") > 0)
                    {
                        preg_match('/Posts: ([0-9,]*)/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}
                    }
                    if (substr_count($line,"Threads: ") > 0)
                    {
                        preg_match('/Threads: ([0-9,]*)/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }


                    if (substr_count($previousLine,'<dt>Threads</dt>') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }

                    if (substr_count($previousLine,'<dt>Members</dt>') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}

                    }
                    if (substr_count($previousLine,'<dt>Posts</dt>') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}

                    }
                    if (empty($totalMembers))
                    {
                        if (substr_count($line,'<dt>Members</dt>') > 0)
                        {
                              $vCount = preg_match('/<dl> <dt>Threads<\/dt> <dd>([0-9,]*)<\/dd> <dt>Posts<\/dt> <dd>([0-9,]*)<\/dd> <dt>Members<\/dt> <dd>([0-9,]*)<\/dd> <\/dl>/i',$line,$matches);

                              if (!empty($vCount))
                              {
                                $totalTopics  = (int) $matches[1];
                                $totalPosts = (int) $matches[2];
                                $totalMembers = (int) $matches[3];
                              }
                        }
                    }


                    $previousLine = $line;


                }

            }


            // Xenforo
            if ($siteRow['ID_SOFTWARE'] == 9)
            {
                $lines = explode("\n",$data);
                $previousLine = '';
                foreach($lines as $line)
                {
                    $line = trim($line);
                    $line = str_replace(",","",$line);
                   // echo $line . "\n";
                   if (substr_count($previousLine,'<dt>Threads</dt>') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}

                    }



                   if (substr_count($previousLine,'class="discussionCount"') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalTopics = (int)$matches[1];
						}
                    }

                    if (substr_count($previousLine,'class="memberCount"') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}

                    }

                    if (substr_count($previousLine,'<dt>Members</dt>') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalMembers = (int)$matches[1];
						}

                    }

                    if (substr_count($previousLine,'class="messageCount"') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}

                    }


                    if (substr_count($previousLine,'<dt>Messages</dt>"') > 0)
                    {
                        preg_match('/<dd>([0-9,]*)<\/dd>/i',$line,$matches);
                        if (isset($matches[1]))
						{
							$matches[1] = str_replace(",", "", $matches[1]);
							$totalPosts = (int)$matches[1];
						}

                    }

                    $previousLine = $line;

                }

            }


            $data = '';

             if (empty($totalMembers) && empty($totalPosts) && empty($totalTopics))
             {

             }
             else
                $complete = 1;

         } // end foreach loop

		// Change software version
		if (!empty($fingerSoftware))
		{
			if ($orginalSoftwareVersion != $fingerSoftware)
			{
				echo ' Software Version was ' . $orginalSoftwareVersion . ' Now is: ' . $fingerSoftware . "\n";
				$systemDB->query("UPDATE sites SET ID_SOFTWARE = $fingerSoftware where ID_SITE = $id",  __FILE__, __LINE__, $db);
			}
		}
        // Check if we have anything
        if (empty($totalMembers) && empty($totalPosts) && empty($totalTopics))
        {
            $systemDB->query("UPDATE sites SET scapesite_failed = scapesite_failed + 1 where ID_SITE = $id",  __FILE__, __LINE__, $db);
            return false;
        }

        $apiVersion = '';
        $forumVersion = '';
        // Insert rank report
        $t = time();
            	$systemDB->query("INSERT INTO rankreport
                (ID_SITE,ID_SOFTWARE,reportdate,rank,members,posts,topics,apiversion,forumversion)
                VALUES
                ('$id','" . $siteRow['ID_SOFTWARE'] . "','$t','" . $siteRow['rank'] . "','$totalMembers','$totalPosts','$totalTopics','$apiVersion','$forumVersion')
				 ",__FILE__,__LINE__,$db);


        $rankReportID = $systemDB->insert_id($db);

        $lastRankReportID = $siteRow['CURRENT_ID_RANKREPORT'];

        if (empty($lastRankReportID))
            $lastRankReportID = $rankReportID;

        // Update the site
        $systemDB->query("UPDATE sites SET scapesite_failed = 0,scaped_success = 1,scapesite = 1,laststateupdatedate = '$t', members = '$totalMembers',posts = '$totalPosts',topics = '$totalTopics',LAST_ID_RANKREPORT = $lastRankReportID,CURRENT_ID_RANKREPORT = $rankReportID where ID_SITE = $id",  __FILE__, __LINE__, $db);


        return true;
    }
    catch (Exception $e)
    {

    }

    $systemDB->query("UPDATE sites SET scapesite_failed = scapesite_failed + 1 where ID_SITE = $id",  __FILE__, __LINE__, $db);
    if ($siteRow['scapesite_failed']>=7)
    {
      $systemDB->query("UPDATE sites SET scapesite = 0 where ID_SITE = $id",  __FILE__, __LINE__, $db);





    }

    return false;
}

function GetLanguages()
{


    $languages = array(
            'AF' => 'Afrikaans',
            'SQ' => 'Albanian',
            'AR' => 'Arabic',
            'HY' => 'Armenian',
            'EU' => 'Basque',
            'BN' => 'Bengali',
            'BG' => 'Bulgarian',
            'CA' => 'Catalan',
            'KM' => 'Cambodian',
            'ZH' => 'Chinese (Mandarin)',
            'HR' => 'Croatian',
            'CS' => 'Czech',
            'DA' => 'Danish',
            'NL' => 'Dutch',
            'EN' => 'English',
            'ET' => 'Estonian',
            'FJ' => 'Fiji',
            'FI' => 'Finnish',
            'FR' => 'French',
            'KA' => 'Georgian',
            'DE' => 'German',
            'EL' => 'Greek',
            'GU' => 'Gujarati',
            'HE' => 'Hebrew',
            'HI' => 'Hindi',
            'HU' => 'Hungarian',
            'IS' => 'Icelandic',
            'ID' => 'Indonesian',
            'GA' => 'Irish',
            'IT' => 'Italian',
            'JA' => 'Japanese',
            'JW' => 'Javanese',
            'KO' => 'Korean',
            'LA' => 'Latin',
            'LV' => 'Latvian',
            'LT' => 'Lithuanian',
            'MK' => 'Macedonian',
            'MS' => 'Malay',
            'ML' => 'Malayalam',
            'MT' => 'Maltese',
            'MI' => 'Maori',
            'MR' => 'Marathi',
            'MN' => 'Mongolian',
            'NE' => 'Nepali',
            'NO' => 'Norwegian',
            'FA' => 'Persian',
            'PL' => 'Polish',
            'PT' => 'Portuguese',
            'PA' => 'Punjabi',
            'QU' => 'Quechua',
            'RO' => 'Romanian',
            'RU' => 'Russian',
            'SM' => 'Samoan',
            'SR' => 'Serbian',
            'SK' => 'Slovak',
            'SL' => 'Slovenian',
            'ES' => 'Spanish',
            'SW' => 'Swahili',
            'SV' => 'Swedish ',
            'TA' => 'Tamil',
            'TT' => 'Tatar',
            'TE' => 'Telugu',
            'TH' => 'Thai',
            'BO' => 'Tibetan',
            'TO' => 'Tonga',
            'TR' => 'Turkish',
            'UK' => 'Ukrainian',
            'UR' => 'Urdu',
            'UZ' => 'Uzbek',
            'VI' => 'Vietnamese',
            'CY' => 'Welsh',
            'XH' => 'Xhosa',
            'ZZ' => 'Other'
    );


    return $languages;


}

function safe_unserialize($data)
{
	// There's no reason input should contain an object,
	// user is up to no good...
	if (preg_match('/(^|;|{|})O:([0-9]|\+|\-)+/', $data) === 0)
		return @unserialize($data);
}

function CleanMatch($msg)
{
	$msg = str_replace(",","",$msg);
	return $msg;
}

function FindSoftwareFingerPrint($data)
{

        // SMF
		if (substr_count($data,"simplemachines.org") > 0)
			return 1;

        // MyBB
		if (substr_count($data,"MyBB Group") > 0)
			return 2;

        // phpBB
		if (substr_count($data,"phpbb.com") > 0)
			return 3;

        // FluxBB
		if (substr_count($data,"fluxbb.com") > 0)
			return 4;

        // IPB
		if (substr_count($data,"invisioncommunity.com") >0)
			return 5;

        // NodeBB
		if (substr_count($data,"nodebb.com") > 0)
			return 6;

        // Vanilla
		if (substr_count($data,"vanillaforums.com") > 0)
			return 7;

        // vBulletin
		if (substr_count($data,"vbulletin.com") > 0)
			return 8;




        // Xenforo
		if (substr_count($data,"xenforo.com") > 0)
			return 9;


        // Flarum
		if (substr_count($data,"Flarum") > 0)
			return 11;


        // Elkarte
		if (substr_count($data,"elkarte.net") > 0)
			return 12;

        // Wolt Burning board
		if (substr_count($data,"woltlab.com") > 0)
			return 13;



	return 0;

}

function shapeSpace_block_proxy_visits() {

	$headers = array('CLIENT_IP','FORWARDED','FORWARDED_FOR','FORWARDED_FOR_IP','VIA','X_FORWARDED','X_FORWARDED_FOR','HTTP_CLIENT_IP','HTTP_FORWARDED','HTTP_FORWARDED_FOR','HTTP_FORWARDED_FOR_IP','HTTP_PROXY_CONNECTION','HTTP_VIA','HTTP_X_FORWARDED','HTTP_X_FORWARDED_FOR');

	foreach ($headers as $header){
		if (isset($_SERVER[$header])) {
			die('Proxy access not allowed.');
		}
	}
}



function CheckIsProxyIP()
{
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, 'https://api.ip2proxy.com/?' . http_build_query([
			'ip' => $_SERVER['REMOTE_ADDR'],
			'key' => 'APIKEYHERE',
			'package' => 'PX1',
		]));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);

	$response = curl_exec($ch);
	curl_close($ch);

	$jsonData = json_decode($response, true);


	if ($jsonData['isProxy'] == 'YES')
	{
		return true;
	} else
		return false;

}

function IsTorExitPoint(){
if (gethostbyname(ReverseIPOctets($_SERVER['REMOTE_ADDR']).".".$_SERVER['SERVER_PORT'].".".ReverseIPOctets($_SERVER['SERVER_ADDR']).".ip-port.exitlist.torproject.org")=="127.0.0.2") {
return true;
} else {
return false;
}
}

function ReverseIPOctets($inputip){
$ipoc = explode(".",$inputip);
return $ipoc[3].".".$ipoc[2].".".$ipoc[1].".".$ipoc[0];
}


function password_validate($password, $min_length=8, $min_lowercases=1, $min_uppercases=1, $min_numbers=1, $min_specials=0) {

    preg_replace('#[a-z]#', '', $password, -1, $lowercases);
    preg_replace('#[A-Z]#', '', $password, -1, $uppercases);
    preg_replace('#[0-9]#', '', $password, -1, $numbers);
    preg_replace('#[^\w]#', '', $password, -1, $specials);

    return (strlen($password) >= $min_length && $lowercases >= $min_lowercases && $uppercases >= $min_uppercases && $numbers >= $min_numbers && $specials >= $min_specials);
 }

?>