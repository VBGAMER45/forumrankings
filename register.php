<?php
/*
Copyright: Jonathan Valentin
*/
require 'core.php';
$smarty->assign("activemanage","");
$smarty->assign("errors","");
$smarty->assign("registeruser","");
$smarty->assign("email","");
$smarty->assign("email2","");

$errors = array();

	if (isset($_REQUEST['action']))
	{
        if ($_REQUEST['action'] == 'confirm')
        {
            $id = (int) $_REQUEST['id'];
            $code = htmlspecialchars($_REQUEST['code'],ENT_QUOTES);

            $result = $systemDB->query("
        		SELECT
      				username
        		FROM users
        		WHERE ID_USER = $id LIMIT 1
        		",  __FILE__, __LINE__, $db);
        	$memRow = $systemDB->fetch_assoc($result);
            $code2 = sha1($id . $memRow['username']);

            if ($code != $code2)
                fatal_error("Unable to confirm the email address");


			$systemDB->query("
			UPDATE users
				SET emailconfirmed = 1
			WHERE ID_USER = " . $id
		,  __FILE__, __LINE__, $db);


            Redirect("{$ez_site_url}manage/index.php?action=emailconfirmed");
        }



		include "audit.php";
		if (audit())
		{

        }
        else
        {
            $errors[] = 'Image verification failed';
        }


    	$username = htmlspecialchars(trim($_REQUEST['registeruser']),ENT_QUOTES);
    	$password = trim($_REQUEST['registerpassword']);
        $password2 = trim($_REQUEST['registerpassword2']);

    	$email = trim($_REQUEST['email']);
        $email2 = trim($_REQUEST['email2']);


    	// Lookup the username/password
    	$encryptedpassword = sha1(strtolower($username) . $password);
    	$ip = htmlspecialchars($_SERVER['REMOTE_ADDR'],ENT_QUOTES);
    	
    	
        $privacyagree = isset($_REQUEST['privacyagree']) ? 1 : 0;

        if (empty($privacyagree))
			$errors[] = 'You have to agree to our privacy policy in order to use our service';



        if (empty($username))
            $errors[] = 'Username is required';

        if (empty($password) || empty($password2))
            $errors[] = 'Password is required';
        else
        {
            if ($password != $password2)
                $errors[] = 'Passwords do not match';
        }

			if(!empty($password))
			{
			  if (!password_validate($password)) {
			    $errors[] = 'Password needs to be at least 8 characters long with upper and lowercase characters';
			  }
			 }


        if (empty($email) || empty($email2))
            $errors[] = 'Email is required';
        else
        {
            if ($email != $email2)
                $errors[] = 'Emails do not match';
        }





    	$username = addslashes($username);
        $email = addslashes($email);
        $email = strtolower($email);

        // Check if the username has been used
        if (!empty($username))
        {
        	$result = $systemDB->query("
        		SELECT
      				COUNT(*) as total
        		FROM users as u
        		WHERE u.username = '$username' LIMIT 1
        		",  __FILE__, __LINE__, $db);
        	$memRow = $systemDB->fetch_assoc($result);

            if ($memRow['total'] != 0)
                $errors[] = 'Username is already in use. Choose a different one.';
        }

        // Check if the email is in use
        if (!empty($email))
        {

        	$result = $systemDB->query("
        		SELECT
      				COUNT(*) as total
        		FROM users as u
        		WHERE u.email = '$email' LIMIT 1
        		",  __FILE__, __LINE__, $db);
        	$memRow = $systemDB->fetch_assoc($result);

            if ($memRow['total'] != 0)
                $errors[] = 'Email is already in use';

            if (IsValidEmail($email) == false)
                $errors[] = "Invalid Email Address";

         }


			$spamurl = 'http://api.stopforumspam.org/api?ip='. $ip .'&email='. $email .'&username=' . $username .'&f=json';

			$spamdata = @file_get_contents($spamurl);

			$spamdata = json_decode($spamdata);
			if((isset($spamdata->error)) || ($spamdata == Null))
			{

			}
			else
			{
				if ($spamdata->ip->appears)
				{
					$errors[] = "Signups disabled please contact us";
				}

				if ($spamdata->email->appears)
				{
					$errors[] = "Signups disabled please contact us";
				}
			}


		if (!empty($errors))
		{

			shapeSpace_block_proxy_visits();

			if (IsTorExitPoint())
			{
				die("Signups disabled at this time");
			}

			if (CheckIsProxyIP())
			{
				die("Signups disabled at this time!");
			}

			$errorList = '';
			foreach($errors as $error)
			{
				$errorList  .= $error . '<br />';
			}

			$smarty->assign("errors",$errorList);

            $smarty->assign("registeruser",$username);
            $smarty->assign("email",$email);
            $smarty->assign("email2",$email2);


		}
		else
		{
			$datecreated = time();

				$systemDB->query("INSERT INTO users
                (username,password,email,datecreated,ipaddress)
                VALUES
                ('$username','$encryptedpassword','$email','$datecreated','$ip')
				 ",__FILE__,__LINE__,$db);

            $userID = $systemDB->insert_id($db);

            $code = sha1($userID . $username);

           // Send Email to the user with confirmation link
           $body = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
</head>
<body>
	<table align="center"  cellspacing="0" cellpadding="0"	style="width: 630px; background: white; border: solid #88A919 1.0px">
		<tr>
			<td valign=top style=\'border:none;padding:7.5px;font-family:"Verdana","sans-serif";color:#2F2F2F;\'>
				<p style="line-height:25pt;background-color:#0A456D;height:70px;">
					<a href="https://www.forumrankings.net" style=\'text-decoration:none;color:white;font-family: "Verdana", "sans-serif";font-size:28px;font-weight:bold;margin-left:20px;line-height:70px;\'>ForumRankings.net</a>
				</p>
			</td>
		</tr>
		<tr>
			<td valign=top style=\'border: none; padding: 0 7.5px;\'>
				<h1 style=\'line-height:16px;font-size:16px;font-family:"Calibri";font-weight:500;color:black;\'>Dear ' . $username . ' user,</h1>
				<p style=\'width:560px;font-family:"Calibri";font-size:16px;color:black;margin-bottom:15px;\'>This email is in response to a register request from this email address.<br />
<br />
Please click the link below to confirm your email address:<br />
<a href="https://www.forumrankings.net/register.php?action=confirm&id=' . $userID . '&code=' . $code .'">https://www.forumrankings.net/register.php?action=confirm&id=' . $userID . '&code=' . $code .'</a><br />
<br />
<br />
Thank you,
ForumRankings.net<br />
</p>
				<p style=\'font-family:"Verdana","sans-serif";font-size:4px;line-height:4px;color:black;heigth:20px;\'>&nbsp;</p>
			</td>
		</tr>
	</table>
</body>
</html>';


           SendEmail("$email","ForumRankings.net - Confirm Email Address",$body);


           // Auto Login the user

			setLoginCookie(60 * 3153600, $userID, sha1($encryptedpassword));
			if (isset($_SESSION['login_failure']))
				unset($_SESSION['login_failure']);

			$t = time();
			$systemDB->query("
			UPDATE users
				SET ipaddress = '$ip', lastlogin = '$datecreated', locked = 0, locktime = 0
			WHERE ID_USER = " . $userID
		,  __FILE__, __LINE__, $db);

			// Delete guest session
			$systemDB->query("
				DELETE FROM sessions
				WHERE session = '$ip'
				",  __FILE__, __LINE__, $db);


			Redirect("{$ez_site_url}manage/index.php");
		}

	}


$context['page_title'] = 'Forum Rankings - Registration';
$context['page_description'] = 'Register on ForumRankings.net and add your forum to our ranking list of top forums today!';
$context['smarty_template'] = 'register.htm';


DisplayPage();

?>