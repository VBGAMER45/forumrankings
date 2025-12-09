<?php
/*
Copyright: Jonathan Valentin
*/
require 'core.php';


	$_SESSION['log_time'] = 0;
	setLoginCookie(-3600, 0);
	LogAction("logout","");
	Redirect("index.php");
	
?>