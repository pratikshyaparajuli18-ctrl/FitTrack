<?php
//connect to the db

$local = [];
if (in_array(PHP_SAPI, ['cli', 'cli-server'], true) && is_readable(__DIR__ . '/.env')) {
    $local = @parse_ini_file(__DIR__ . '/.env', false, INI_SCANNER_RAW);
    if ($local === false) {
        error_log('FitTrack could not parse backend/.env.');
        $local = [];
    }
}

$host = getenv('HOST', true) ?: ($local['HOST'] ?? '');
$port = getenv('PORT', true) ?: ($local['PORT'] ?? '');
$db = getenv('DATABASE', true) ?: ($local['DATABASE'] ?? '');
$user = getenv('USERNAME', true) ?: ($local['USERNAME'] ?? '');
$pass = getenv('PASSWORD', true);
if ($pass === false) {
    $pass = $local['PASSWORD'] ?? '';
}

if ($host === '' || $db === '' || $user === ''
    || !filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
    error_log('FitTrack needs HOST, PORT, DATABASE, and USERNAME for PostgreSQL. For local PHP, use backend/.env or set the environment variables.');
    http_response_code(503);
    echo 'PostgreSQL connection settings are missing or invalid.';
    exit(1);
}

$connString = "pgsql:host=$host;port=$port;dbname=$db;";

DEFINE("host", $connString);
DEFINE("user", $user);
DEFINE("pass", $pass);
DEFINE("db", $db);

try {
    $pdo = new PDO($connString, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(503);
    echo 'Database connection error.';
    exit(1);
}

/*
$dbconn = new mysqli(host, user, pass, db);
	
	if(mysqli_connect_errno()) {
		printf("Cannot connect." %s\n, mysqli_connect_error());
	}
*/	

?>
