<?php
/*
Copyright: Jonathan Valentin
*/
require 'core.php';

$smarty->assign("errors","");
$smarty->assign("activemanage","");
$smarty->assign("fullname","");
$smarty->assign("email","");;
$smarty->assign("subject","");
 $smarty->assign("comments","");
$errors = array();

	if (isset($_REQUEST['action']))
	{
        if ($_REQUEST['action'] == 'thanks')
        {
            $smarty->assign("message","We have received your information and will check it out.");
        }
        else
        {


            		include "audit.php";
            		if (audit())
            		{

                    }
                    else
                    {
                        $errors[] = 'Image verification failed';
                    }


                	$fullname = htmlspecialchars(trim($_REQUEST['fullname']),ENT_QUOTES);
                	$subject = htmlspecialchars(trim($_REQUEST['subject']),ENT_QUOTES);
                    $comments = htmlspecialchars(trim($_REQUEST['comments']),ENT_QUOTES);
                    $code = htmlspecialchars(trim($_REQUEST['code']),ENT_QUOTES);

                    if ($code != 'forums')
                    	$errors[] = 'Invalid question check';

                	$email = trim($_REQUEST['email']);

                    if (empty($fullname))
                        $errors[] = 'Name is required';

                      if (empty($subject))
                        $errors[] = 'Subject is required';


                    if (empty($comments))
                        $errors[] = 'Comment is required';

                    if (empty($email))
                        $errors[] = 'Email is required';



                    $email = strtolower($email);



                    // Check if the email is in use
                    if (!empty($email))
                    {


                        if (IsValidEmail($email) == false)
                            $errors[] = "Invalid Email Address";

                     }


            		if (!empty($errors))
            		{
            			$errorList = '';
            			foreach($errors as $error)
            			{
            				$errorList  .= $error . '<br />';
            			}

            			$smarty->assign("errors",$errorList);

                        $smarty->assign("fullname",$fullname);
                        $smarty->assign("email",$email);
                        $smarty->assign("subject",$subject);
                        $smarty->assign("comments",$comments);


            		}
            		else
            		{
            			$datecreated = time();

                        $ip = $_SERVER['REMOTE_ADDR'];
                        $body = "Full Name: $fullname <br>
            Email: $email <br>
            Subject: $subject <br>
            IP: $ip <br>
            Comments: $comments<br>

            ";


                       SendEmail(CONTACT_EMAIL_ADDRESS,"ForumRankings.net - Contact Form",$body);




            			Redirect("{$ez_site_url}contactus.php?action=thanks");
            		}
		}
	}


$context['page_title'] = 'ForumRankings.net - Contact Us';
$context['page_description'] = 'Have a question or comment about Forum Rankings? Then feel free to contact us!';
$context['smarty_template'] = 'contactus.htm';


DisplayPage();

?>