<?php
	session_start();
	
	require_once __DIR__ . '/../db.php';
	
	$username = trim($_POST['username']);
	$password = trim($_POST['password']);

	$query = $pdo->prepare('INSERT INTO users (username, pass) VALUES (:user, :pass)
		ON CONFLICT (username) DO NOTHING
		RETURNING uid');
	$query->execute([':user' => $username, ':pass' => $password]);
	$result = $query->fetch(PDO::FETCH_ASSOC);

	if(!empty($result)) {
		unset($_SESSION['retry2']);
		$_SESSION['userkey'] = $result['uid'];
		header("Location: /goals.php");
		exit();
	} 
	else {
		$_SESSION['retry2'] = 'retry';
		header("Location: /sign_up.php");
		exit();
	}
?>
