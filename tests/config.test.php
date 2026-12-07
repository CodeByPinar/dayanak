<?php
// Test yapılandırması. Ortam değişkenleriyle ezilebilir (CI).
$host = getenv('DAYANAK_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('DAYANAK_TEST_DB_PORT') ?: '3306';
$dsn = "mysql:host=$host;port=$port;dbname=dayanak_test;charset=utf8mb4";

return [
    'db'         => ['dsn' => $dsn, 'user' => 'dayanak_test_app', 'pass' => getenv('DAYANAK_TEST_APP_PASS') ?: 'app-test-pass'],
    'db_migrate' => ['dsn' => $dsn, 'user' => 'dayanak_test_migrate', 'pass' => getenv('DAYANAK_TEST_MIGRATE_PASS') ?: 'migrate-test-pass'],
    'data_dir' => getenv('DAYANAK_TEST_DATA_DIR') ?: sys_get_temp_dir() . '/dayanak-test-data',
    'base_url' => 'https://dayanak.test',
    'mail' => ['transport' => 'off'],
    'secure_cookies' => false,
    'debug' => true,
];
