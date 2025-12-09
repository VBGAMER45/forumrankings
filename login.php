<?php
/*
Copyright: Jonathan Valentin
*/
//ini_set("display_errors",1);
require 'core.php';
$smarty->assign("ErrorMessage","");
// Check if guest
if ($user_info['is_guest'])
{
    $ip = htmlspecialchars($_SERVER['REMOTE_ADDR'],ENT_QUOTES);



    $captcha = 0;
    if (isset($_SESSION['login_failure']))
    {
        if ($_SESSION['login_failure'] >= 5)
        {
            $captcha = 1;
        }
    }

	if (isset($_REQUEST['user_name']))
	{


	$username = trim($_REQUEST['user_name']);
	$password = trim($_REQUEST['user_password']);

	// Lookup the username/password
	$encryptedpassword = sha1(strtolower($username) . $password);
	$ip = htmlspecialchars($_SERVER['REMOTE_ADDR'],ENT_QUOTES);
	$username = addslashes($username);

	$result = $systemDB->query("
		SELECT
				u.ID_USER, u.email, u.username, u.ipaddress, u.locked, u.locktime, u.enabled
		FROM users as u
		WHERE u.username = '$username' AND u.password = '$encryptedpassword' AND u.removed = 0 LIMIT 1
		",  __FILE__, __LINE__, $db);
	$memRow = $systemDB->fetch_assoc($result);

    $t = time();
    if (!empty($memRow['locked']) && $t < $memRow['locktime'])
    {
        $smarty->assign("ErrorMessage",'<div class="alert alert-danger">Account Locked. Too many login failures in short time try again later.</div>');
     	$context['page_title'] = 'Manage your Account';
    	$context['smarty_template'] = 'login.htm';

    	DisplayPage();
        exit;
    }
    else
    {
        if (!empty($memRow['locked']) && $t > $memRow['locktime'])
        {
            $_SESSION['login_failure'] = 0;
             $systemDB->query("
			UPDATE users
				SET locked = 0, locktime = 0
			WHERE username = '$username' LIMIT 1",  __FILE__, __LINE__, $db);

        }
    }



	if (empty($memRow['ID_USER']))
	{
		$_SESSION['login_failure'] = @$_SESSION['login_failure'] + 1;
		LogAction("login","failure: $username :: " . base64_encode($password));

		if ($_SESSION['login_failure'] >= 5)
		{

 		     // Too many login attempts lock out the account for 30 minutes
             $t = time() + (60*30);
            $systemDB->query("
			UPDATE users
				SET locked = 1, locktime = $t
			WHERE username = '$username' LIMIT 1",  __FILE__, __LINE__, $db);

            $smarty->assign("ErrorMessage",'<div class="alert alert-danger">Account Locked. Too many login failures in short time try again later.</div>');

		}
        else
        {
		// Password invalid
		$smarty->assign("ErrorMessage",'<div class="alert alert-danger">Invalid password or username</div>');
        }

	}
	else
	{
		LogAction("login","loginok id:" . $memRow['ID_USER'],$memRow['ID_USER']);
		if ($memRow['enabled'] == 0)
		{

			     fatal_error("This account has been disabled.");
		}

		// Password valid now what




			// Ok account is active
			setLoginCookie(60 * 3153600, $memRow['ID_USER'], sha1($encryptedpassword));
			if (isset($_SESSION['login_failure']))
				unset($_SESSION['login_failure']);

			$t = time();
			$systemDB->query("
			UPDATE users
				SET ipaddress = '$ip', lastlogin = '$t', locked = 0, locktime = 0
			WHERE ID_USER = " . $memRow['ID_USER']
		,  __FILE__, __LINE__, $db);


			// Delete guest session
			$systemDB->query("
				DELETE FROM sessions
				WHERE session = '$ip'
				",  __FILE__, __LINE__, $db);


			$_SESSION['log_time'] = 0;
			LogAction("login","loginsuccess: id:" .  $memRow['ID_USER'],$memRow['ID_USER']);
			// Redirect to check cookie
			Redirect("manage/index.php");

		}

	}

	$context['page_title'] = 'Login to your Account';
	$context['smarty_template'] = 'login.htm';

	DisplayPage();
}
else
{
	// Redirect
	Redirect("index.php");
}

?>