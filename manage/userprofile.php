<?php

require '../core.php';
CheckBasicPageViewPermission();

$smarty->assign("activemanage",1);

$result = $systemDB->query("SELECT ID_USER,username,notify_rankreports,notify_forumreleases,email
FROM users
WHERE ID_USER = $ID_MEMBER",__FILE__,__LINE__,$db);
$userRow = $systemDB->fetch_assoc($result);

$smarty->assign("email",$userRow['email']);
$smarty->assign("errors","");
$smarty->assign("notify_rankreports",$userRow['notify_rankreports']);
$smarty->assign("notify_forumreleases",$userRow['notify_forumreleases']);


if (isset($_REQUEST['updated']))
{
    $smarty->assign("message","Your profile has been updated");
}

if (isset($_REQUEST['action']))
{
    $action = $_REQUEST['action'];

    $errors = array();

    $notify_rankreports = isset($_REQUEST['notify_rankreports']) ? 1 : 0;
    $notify_forumreleases = isset($_REQUEST['notify_forumreleases']) ? 1 : 0;

    $changepassword = $_REQUEST['changepassword'];

			if(!empty($changepassword ))
			{
			  if (!password_validate($changepassword )) {
			    $errors[] = 'Password needs to be at least 8 characters long with upper and lowercase characters';
			  }
			 }


    $encryptedpassword = sha1(strtolower($userRow['username']) . $changepassword);

    $email = htmlspecialchars($_REQUEST['email'],ENT_QUOTES);
    $email = strtolower($email);
    if (empty($email))
        $errors[] = 'Email is required';

    if (IsValidEmail($email) == false)
        $errors[] = "Invalid Email Address";



		if (!empty($errors))
		{
			$errorList = '';
			foreach($errors as $error)
			{
				$errorList  .= $error . '<br />';
			}

			$smarty->assign("errors",$errorList);
            $smarty->assign("email",$email);
            $smarty->assign("notify_rankreports",$notify_rankreports);
            $smarty->assign("notify_forumreleases",$notify_forumreleases);

		}
		else
		{
			if (!empty($changepassword ))
            {
                        			$systemDB->query("
			UPDATE users
				SET password = '$encryptedpassword'
			WHERE ID_USER = " . $ID_MEMBER
		,  __FILE__, __LINE__, $db);

            }

            if ($userRow['email'] != $email)
            {

                $code = sha1($userRow['ID_USER'] . $userRow['username']);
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
					<a href="http://www.forumrankings.net" style=\'text-decoration:none;color:white;font-family: "Verdana", "sans-serif";font-size:28px;font-weight:bold;margin-left:20px;line-height:70px;\'>ForumRankings.net</a>
				</p>
			</td>
		</tr>
		<tr>
			<td valign=top style=\'border: none; padding: 0 7.5px;\'>
				<h1 style=\'line-height:16px;font-size:16px;font-family:"Calibri";font-weight:500;color:black;\'>Dear ' . $userRow['username'] . ' user,</h1>
				<p style=\'width:560px;font-family:"Calibri";font-size:16px;color:black;margin-bottom:15px;\'>This email is in response to a change email request from this email address.<br />
<br />
Please click the link below to confirm your email address:<br />
<a href="http://www.forumrankings.net/register.php?action=confirm&id=' . $ID_MEMBER. '&code=' . $code .'">http://www.forumrankings.net/register.php?action=confirm&id=' . $ID_MEMBER . '&code=' . $code .'</a><br />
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

           			$systemDB->query("
			UPDATE users
				SET emailconfirmed = 0
			WHERE ID_USER = " . $ID_MEMBER
		,  __FILE__, __LINE__, $db);

            }

            	$systemDB->query("UPDATE users SET
                email = '$email', notify_rankreports = '$notify_rankreports', notify_forumreleases = '$notify_forumreleases'
                WHERE ID_USER = $ID_MEMBER
				 ",__FILE__,__LINE__,$db);
                 $siteID = $systemDB->insert_id($db);


            Redirect("{$ez_site_url}manage/userprofile.php?updated=1");
        }
}



$context['page_title'] = 'Forum Rankings - User Profile';
$context['smarty_template'] = 'manage/userprofile.htm';


DisplayPage();

?>