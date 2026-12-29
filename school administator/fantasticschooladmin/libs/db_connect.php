<?php
	if (!function_exists('db_connect')) {
		include_once(dirname(__DIR__) . '/db.php');
	}
	$con = db_link();
	if (!$con) {
		$con = db_connect();
		if (!$con) {
			echo "Failed to connect to database: " . db_error($con, true);
		}
	}
?>
