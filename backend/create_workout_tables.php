<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/db.php';

$tablesExist = "SELECT to_regclass('workout_routines') IS NOT NULL
                AND to_regclass('workout_history') IS NOT NULL";

if (!$pdo->query($tablesExist)->fetchColumn()) {
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false
        || !preg_match('/^-- BEGIN WORKOUT TABLES\R(.+?)^-- END WORKOUT TABLES[ \r]*$/ms', $schema, $workoutSql)) {
        fwrite(STDERR, "Could not read the workout tables from schema.sql.\n");
        exit(1);
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec($workoutSql[1]);
        $pdo->commit();
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (!$pdo->query($tablesExist)->fetchColumn()) {
            throw $error;
        }
    }
}

echo "Workout tables are ready.\n";
