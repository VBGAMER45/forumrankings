<?php
/*
Copyright: Jonathan Valentin
*/
require 'core.php';
$smarty->assign("activemanage","");
$smarty->assign("ErrorMessage",'');
// Check if guest
if ($user_info['is_guest'])
{
	$context['page_title'] = 'Forgot Your Password';
	$context['smarty_template'] = 'forgot.htm';

	if (isset($_REQUEST['user_name']))
	{
		$username = trim($_REQUEST['user_name']);
        $username = addslashes($username);
		$result = $systemDB->query("
			SELECT
					ID_USER, email,username, ipaddress
			FROM users
			WHERE username = '$username' AND removed = 0 LIMIT 1
			",  __FILE__, __LINE__, $db);
		$memRow = $systemDB->fetch_assoc($result);

		if (empty($memRow['ID_USER']))
		{
			LogAction("forgot","forgotfail: $username");
			// User not found
			$smarty->assign("ErrorMessage",'<div class="alert alert-danger">Invalid username</div>');

		}
		else
		{

			// Ok Lets set a reset key
			// Generate Validation Code
			$validation_code = createRandomPassword(8);
			// Update members table with validation code
				$systemDB->query("
			UPDATE  users SET resetkey = '$validation_code'
			WHERE ID_USER = " . $memRow['ID_USER'] . " LIMIT 1 ",  __FILE__, __LINE__, $db);



			$ip = $_SERVER['REMOTE_ADDR'];

			$body = 'Forgot Password change request. If you have requested a password change please follow the link below otherwise disregard this email.
			<br />
			Please click the following link to reset the password for the account<br />
			' . $ez_site_url  . 'forgot.php?action=reset&code=' . $validation_code  . '<br />
			<br />
			<br />
			IP of request: ' . $ip .'
				';

			SendEmail($memRow['email'],"Forgot Password Request",$body);

			LogAction("forgot","forgotsent: $username");

			$context['page_title'] = 'Forgot Your Password Link Sent Check Email';
			$context['smarty_template'] = 'forgotsent.htm';
		}
	} // end isset username

	// action
	if (isset($_REQUEST['action']))
	{
		$action = $_REQUEST['action'];

		if ($action == 'reset')
		{
			$code = htmlspecialchars($_REQUEST['code'],ENT_QUOTES);
			$smarty->assign("resetkey",$code);

			$context['page_title'] = 'Reset your Password';
			$context['smarty_template'] = 'forgotreset.htm';
		}

		if ($action == 'reset2')
		{
			$resetkey  = htmlspecialchars($_REQUEST['resetkey'],ENT_QUOTES);
			$password = trim($_REQUEST['password']);
			$password2 = trim($_REQUEST['password2']);

			$resetError = false;

			if (empty($password))
			{
				$resetError = true;
				$smarty->assign("ErrorMessage",'<div class="alert alert-danger">You did not enter a password</div>');

			}

			if ($password != $password2)
			{
				$resetError = true;
				$smarty->assign("ErrorMessage",'<div class="alert alert-danger">Passwords do not match</div>');


			}


			$result = $systemDB->query("
				SELECT
						ID_USER, email,username, ipaddress
				FROM users
				WHERE resetkey = '$resetkey' AND removed = 0 LIMIT 1
				",  __FILE__, __LINE__, $db);
			$userRow = $systemDB->fetch_assoc($result);

			if (empty($userRow['ID_USER']))
			{
				$resetError = true;
				$smarty->assign("ErrorMessage",'<div class="alert alert-danger">Resetkey not found</div>');
				LogAction("forgot","resetfail: $resetkey");
			}
			else
			{
				// Reset the password
				$encryptedpassword = sha1(strtolower($userRow['username']) . $password);
					$systemDB->query("UPDATE users
				SET password = '$encryptedpassword', resetkey = ''

				WHERE ID_USER = " . $userRow['ID_USER'] . "
					 ",__FILE__,__LINE__,$db);

					LogAction("forgot","resetgood: " . $userRow['ID_USER']);

			}



			if ($resetError == false)
			{
				$context['page_title'] = 'Reset your Password Completed';
				$context['smarty_template'] = 'forgotresetdone.htm';

			}
			else
			{
				$smarty->assign("resetkey",$resetkey);

				$context['page_title'] = 'Reset your Password';
				$context['smarty_template'] = 'forgotreset.htm';
			}
		}

	}






	DisplayPage();

}
?>