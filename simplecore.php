<?php
/*
Copyright: Jonathan Valentin
*/
define('SIMPLECORE',1);
require dirname(__FILE__) . '/core.php';
	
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
?>