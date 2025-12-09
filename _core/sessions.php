<?php




function setLoginCookie($cookie_length, $id, $password = '')
{
	global $cookiename, $ez_site_url, $gallerySettings, $systemDB;

	$gallerySettings['globalCookies'] = 1;
	// If changing state force them to re-address some permission caching.
	$_SESSION['mc']['time'] = 0;

	// The cookie may already exist, and have been set with different options.
	$cookie_state = (empty($gallerySettings['localCookies']) ? 0 : 1) | (empty($gallerySettings['globalCookies']) ? 0 : 2);
	if (isset($_COOKIE[$cookiename]) && preg_match('~^a:[34]:\{i:0;(i:\d{1,6}|s:[1-8]:"\d{1,8}");i:1;s:(0|40):"([a-fA-F0-9]{40})?";i:2;[id]:\d{1,14};(i:3;i:\d;)?\}$~', $_COOKIE[$cookiename]) === 1)
	{
		$array = safe_unserialize($_COOKIE[$cookiename]);

		// Out with the old, in with the new!
		if (isset($array[3]) && $array[3] != $cookie_state)
		{
			$cookie_url = url_parts($array[3] & 1 > 0, $array[3] & 2 > 0);
			setcookie($cookiename, serialize(array(0, '', 0)), time() - 3600, $cookie_url[1], $cookie_url[0], !empty($gallerySettings['secureCookies']));
		}
	}

	// Get the data and path to set it on.
	$data = serialize(empty($id) ? array(0, '', 0) : array($id, $password, time() + $cookie_length, $cookie_state));
	$cookie_url = url_parts(!empty($gallerySettings['localCookies']), !empty($gallerySettings['globalCookies']));

	// Set the cookie, $_COOKIE, and session variable.
	setcookie($cookiename, $data, time() + $cookie_length, $cookie_url[1], $cookie_url[0], !empty($gallerySettings['secureCookies']));

	// If subdomain-independent cookies are on, unset the subdomain-dependent cookie too.
	if (empty($id) && !empty($gallerySettings['globalCookies']))
		setcookie($cookiename, $data, time() + $cookie_length, $cookie_url[1], '', !empty($gallerySettings['secureCookies']));



	$_COOKIE[$cookiename] = $data;

	// Make sure the user logs in with a new session ID.
	if (!isset($_SESSION['login_' . $cookiename]) || $_SESSION['login_' . $cookiename] !== $data)
	{
		// Backup and remove the old session.
		$oldSessionData = $_SESSION;
		$_SESSION = array();
		if (session_status() === PHP_SESSION_ACTIVE)
			session_destroy();

		// Recreate and restore the new session.
		loadSession();
		session_regenerate_id();
		$_SESSION = $oldSessionData;

		// Version 4.3.2 didn't store the cookie of the new session.
		if (version_compare(PHP_VERSION, '4.3.2') === 0 || (isset($_COOKIE[session_name()]) && $_COOKIE[session_name()] != session_id()))
		{
			$sessionCookieLifetime = @ini_get('session.cookie_lifetime');
			setcookie(session_name(), session_id(), time() + (empty($sessionCookieLifetime) ? $cookie_length : $sessionCookieLifetime), $cookie_url[1], $cookie_url[0], !empty($gallerySettings['secureCookies']));
		}

		$_SESSION['login_' . $cookiename] = $data;
	}
}


// Get the domain and path for the cookie...
function url_parts($local, $global)
{
	global $ez_site_url;

	// Parse the URL with PHP to make life easier.
	$parsed_url = parse_url($ez_site_url);

	// Is local cookies off?
	if (empty($parsed_url['path']) || !$local)
		$parsed_url['path'] = '';

	// Globalize cookies across domains (filter out IP-addresses)?
	if ($global && preg_match('~^\d{1,3}(\.\d{1,3}){3}$~', $parsed_url['host']) == 0 && preg_match('~(?:[^\.]+\.)?([^\.]{2,}\..+)\z~i', $parsed_url['host'], $parts) == 1)
			$parsed_url['host'] = '.' . $parts[1];

	// We shouldn't use a host at all if both options are off.
	elseif (!$local && !$global)
		$parsed_url['host'] = '';

	// The host also shouldn't be set if there aren't any dots in it.
	elseif (!isset($parsed_url['host']) || strpos($parsed_url['host'], '.') === false)
		$parsed_url['host'] = '';

	return array($parsed_url['host'], $parsed_url['path'] . '/');
}

// Put this user in the online log.
function writeLog($force = false)
{
	global $user_info, $db, $ID_MEMBER, $systemDB;

	// Don't mark them as online more than every so often.
	if (!empty($_SESSION['log_time']) && $_SESSION['log_time'] >= (time() - 8) && !$force)
		return;



	$serialized = $_GET + array('USER_AGENT' => $_SERVER['HTTP_USER_AGENT'],'URL' => $_SERVER['REQUEST_URI']);


        unset($serialized['sesc']);
        
        
		$serialized = serialize($serialized);
		
		$serialized = addslashes($serialized);


	// Guests use 0, members use their session ID.
	$session_id = $user_info['is_guest'] ? 'ip' . $user_info['ip'] : session_id();

	// Grab the last all-of-SMF-specific log_online deletion time.
	$do_delete = 30 < time() - 30;

	// If the last click wasn't a long time ago, and there was a last click...
	if (!empty($_SESSION['log_time']) && $_SESSION['log_time'] >= time() - 1 * 20)
	{
		if ($do_delete)
		{
			/*
			$systemDB->query("
			DELETE FROM sessions
			WHERE date < " . (time() - $gallerySettings['lastActive'] * 60) . "
					AND session != '$session_id'"
		,  __FILE__, __LINE__, $db);
*/

		}

		$t = time();
		$systemDB->query("
			UPDATE sessions
				SET date = '$t', ip = '" . $user_info['ip'] . "', url = '$serialized'
			WHERE session = '$session_id'"
		,  __FILE__, __LINE__, $db);

        if (!empty($ID_MEMBER))
        {
            $systemDB->query("
			UPDATE users SET lastlogin = '$t'
			WHERE ID_USER = $ID_MEMBER"
		,  __FILE__, __LINE__, $db);

        }



		// Guess it got deleted.
		if ($systemDB->affected_rows($db) == 0)
			$_SESSION['log_time'] = 0;
	}
	else
		$_SESSION['log_time'] = 0;

	// Otherwise, we have to delete and insert.
	if (empty($_SESSION['log_time']))
	{
		if ($do_delete || !empty($ID_MEMBER))
		$systemDB->query("
			DELETE FROM sessions
			WHERE " . ($do_delete ? 'date < ' . (time() - 15 * 60) : '') . ($do_delete && !empty($ID_MEMBER) ? ' OR ' : '') . (empty($ID_MEMBER) ? '' : 'id_member = ' . $ID_MEMBER)
		,  __FILE__, __LINE__, $db);

		$t = time();


        $serialized = addslashes($serialized);

		if ($do_delete)
		$systemDB->query("
			INSERT IGNORE INTO sessions
			(session,ID_MEMBER,date,ip,url)
			VALUES
			('$session_id','$ID_MEMBER','$t','" . $user_info['ip'] . "','$serialized')
			"
		,  __FILE__, __LINE__, $db);
		else
			$systemDB->query("
			REPLACE INTO sessions
			(session,ID_MEMBER,date,ip,url)
			VALUES
			('$session_id','$ID_MEMBER','$t','" . $user_info['ip'] . "','$serialized')
			"
		,  __FILE__, __LINE__, $db);


	}

	// Mark your session as being logged.
	$_SESSION['log_time'] = time();


	// Set their login time, if not already done within the last minute.
	if (!empty($user_info['lastlogin']) && $user_info['lastlogin'] < time() - 60)
	{


		$t = time();
			$systemDB->query("
			UPDATE users
				SET ipaddress = '" .  $user_info['ip'] . "', lastlogin = '$t'
			WHERE ID_USER = " . $ID_MEMBER
		,  __FILE__, __LINE__, $db);

	}
}


function loadSession()
{
	global $gallerySettings, $ez_site_url;

	// Attempt to change a few PHP settings.
	@ini_set('session.use_cookies', true);
	@ini_set('session.use_only_cookies', false);
	@ini_set('url_rewriter.tags', '');
	@ini_set('session.use_trans_sid', false);
	@ini_set('arg_separator.output', '&amp;');

	if (!empty($gallerySettings['globalCookies']))
	{
		$parsed_url = parse_url($ez_site_url);

		if (preg_match('~^\d{1,3}(\.\d{1,3}){3}$~', $parsed_url['host']) == 0 && preg_match('~(?:[^\.]+\.)?([^\.]{2,}\..+)\z~i', $parsed_url['host'], $parts) == 1)
			@ini_set('session.cookie_domain', '.' . $parts[1]);
	}
	// !!! Set the session cookie path?

	// If it's already been started... probably best to skip this.
	if ((@ini_get('session.auto_start') == 1 && !empty($gallerySettings['databaseSession_enable'])) || session_id() == '')
	{
		// Attempt to end the already-started session.
		if (@ini_get('session.auto_start') == 1)
			@session_write_close();

		// This is here to stop people from using bad junky PHPSESSIDs.
		if (isset($_REQUEST[session_name()]) && preg_match('~^[A-Za-z0-9]{16,32}$~', $_REQUEST[session_name()]) == 0 && !isset($_COOKIE[session_name()]))
		{
			$session_id = md5(md5('smf_sess_' . time()) . mt_rand());
			$_REQUEST[session_name()] = $session_id;
			$_GET[session_name()] = $session_id;
			$_POST[session_name()] = $session_id;
		}

		// Use database sessions? (they don't work in 4.1.x!)
		if (!empty($gallerySettings['databaseSession_enable']) && @version_compare(PHP_VERSION, '4.2.0') != -1)
		{
			session_set_save_handler('sessionOpen', 'sessionClose', 'sessionRead', 'sessionWrite', 'sessionDestroy', 'sessionGC');
			@ini_set('session.gc_probability', '1');
		}
		elseif (@ini_get('session.gc_maxlifetime') <= 1440 && !empty($gallerySettings['databaseSession_lifetime']))
			@ini_set('session.gc_maxlifetime', max($gallerySettings['databaseSession_lifetime'], 60));


		session_start();

		// Change it so the cache settings are a little looser than default.
		if (!empty($gallerySettings['databaseSession_loose']))
			header('Cache-Control: private');
	}


	// Set the randomly generated code.
	/* Session security checks
    
    if (!isset($_SESSION['session_var']))
	{
		$_SESSION['session_value'] = md5(session_id() . mt_rand());
		$_SESSION['session_var'] = substr(preg_replace('~^\d+~', '', sha1(mt_rand() . session_id() . mt_rand())), 0, rand(7, 12));
	}
	$sc = $_SESSION['session_value'];
    */
    
}


function LoadUserSettings()
{
	global $cookiename, $ID_MEMBER, $ID_ACCOUNT_PARENT, $ID_ACCOUNT, $user_settings, $db, $gallerySettings, $user_info, $context, $systemDB;

    $ip = $_SERVER['REMOTE_ADDR'];

    if (isset($_REQUEST['procookie']))
    {

    		$_COOKIE[$cookiename] = base64_decode(urldecode($_REQUEST['procookie']));
    		$ID_MEMBER = 0;
    }


	if (empty($ID_MEMBER) && isset($_COOKIE[$cookiename]))
	{


		// Fix a security hole in PHP 4.3.9 and below...
		if (preg_match('~^a:[34]:\{i:0;(i:\d{1,6}|s:[1-8]:"\d{1,8}");i:1;s:(0|40):"([a-fA-F0-9]{40})?";i:2;[id]:\d{1,14};(i:3;i:\d;)?\}$~i', $_COOKIE[$cookiename]) == 1)
		{
			list ($ID_MEMBER, $password) = safe_unserialize($_COOKIE[$cookiename]);

			$ID_MEMBER = !empty($ID_MEMBER) && strlen($password) > 0 ? (int) $ID_MEMBER : 0;
		}
		else
		{

			$ID_MEMBER = 0;
		}
	}
	elseif (empty($ID_MEMBER) && isset($_SESSION['login_' . $cookiename]) && ($_SESSION['USER_AGENT'] == $_SERVER['HTTP_USER_AGENT'] || !empty($gallerySettings['disableCheckUA'])))
	{

		// !!! Perhaps we can do some more checking on this, such as on the first octet of the IP?
		list ($ID_MEMBER, $password, $login_span) = safe_unserialize($_SESSION['login_' . $cookiename]);
		$ID_MEMBER = !empty($ID_MEMBER) && strlen($password) == 40 && $login_span > time() ? (int) $ID_MEMBER : 0;
	}

$oldGroupID = 0;
$oldParentID = 0;

	// Only load this stuff if the user isn't a guest.
	if ($ID_MEMBER != 0)
	{



			$request = $systemDB->query("
				SELECT mem.*
				FROM users AS mem
				WHERE mem.ID_USER = $ID_MEMBER  AND mem.removed = 0 AND mem.enabled = 1
				LIMIT 1", __FILE__, __LINE__, $db);

			$user_settings = $systemDB->fetch_assoc($request);
			$systemDB->free_result($request);


		// Did we find 'im?  If not, junk it.
		if (!empty($user_settings))
		{
				// SHA-1 passwords should be 40 characters long.
			if (strlen($password) == 40)
				$check = sha1($user_settings['password'] ) == $password;
			else
				$check = false;

			// Wrong password or not activated - either way, you're going nowhere.
			if ($check  == false)
				$ID_MEMBER = 0;
			else
				$ID_MEMBER = $user_settings['ID_USER'];

		}
		else
			$ID_MEMBER = 0;




	}

    if ($ID_MEMBER != 0)
    {

	   $user_info = $user_settings;
        $context['user']['is_guest'] = false;
        $user_info['is_guest'] = false;
    }






	if ($ID_MEMBER != 0)
	{



	}
	else
	{
		if (isset($_COOKIE[$cookiename]))
			$_COOKIE[$cookiename] = '';

		$user_info['groups'][0]  = -1;

	}
}