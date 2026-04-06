<?php
	
	$db = mysqli_connect('localhost','Local5','208208','tdrive');
	
	mysqli_set_charset($db, 'utf-8');
		
	return $db;