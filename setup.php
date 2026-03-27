<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $conn = getDBConnection();
    $sql = file_get_contents(__DIR__ . '/database_schema.sql');

    if ($sql === false) {
        throw new RuntimeException('Unable to read database_schema.sql.');
    }

    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $filteredStatements = [];

    foreach ($statements as $statement) {
        if ($statement === '' || preg_match('/^--/', $statement)) {
            continue;
        }

        if (preg_match('/^CREATE DATABASE/i', $statement) || preg_match('/^USE /i', $statement)) {
            continue;
        }

        $filteredStatements[] = $statement;
    }

    foreach ($filteredStatements as $statement) {
        $conn->query($statement);
    }

    echo '<h1>Database Setup Complete</h1>';
    echo '<p>The configured database now contains the main project schema and sample car data.</p>';
    echo '<p><a href="' . e(base_url('index.php')) . '">Go to homepage</a></p>';
    echo '<p><strong>Security note:</strong> no default admin account is created.</p>';
    echo '<p>Create a regular account from the website, then promote it in phpMyAdmin with:</p>';
    echo "<pre>UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';</pre>";
} catch (Throwable $e) {
    error_log('Setup error: ' . $e->getMessage());
    echo '<h1>Database Setup Error</h1>';
    echo '<p>There was a problem while preparing the database schema.</p>';
    echo '<p>Please make sure XAMPP is running and MySQL is started.</p>';
}
