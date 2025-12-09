<?php
 function audit() {
   if(!isset($_SESSION))
    {
        session_start();
    }

  if (!empty($_SESSION['digit']))
  	$digit = $_SESSION['digit'];
  else
	  $digit = '';

  $userdigit = $_POST['userdigit'];
  session_destroy();

  if (($digit == $userdigit) && ($digit > 1)) {
    return true;
  } else {
    return false;
  }

}
?>