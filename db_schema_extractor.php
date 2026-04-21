<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=db_ecommercebjl;port=3306', 'root', '');
$stmt = $pdo->query('SHOW TABLES');
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

$schema = [];
foreach ($tables as $table) {
    if (in_array($table, ['migrations', 'personal_access_tokens', 'failed_jobs', 'password_reset_tokens', 'sessions', 'password_resets'])) continue;
    // get columns
    $desc = $pdo->query("DESCRIBE `$table`");
    $columns = $desc->fetchAll(PDO::FETCH_ASSOC);
    
    // get foreign keys
    $fkQuery = $pdo->query("
        SELECT 
            COLUMN_NAME, 
            REFERENCED_TABLE_NAME, 
            REFERENCED_COLUMN_NAME
        FROM 
            INFORMATION_SCHEMA.KEY_COLUMN_USAGE
        WHERE 
            TABLE_SCHEMA = 'db_ecommercebjl' AND 
            TABLE_NAME = '$table' AND 
            REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $fks = $fkQuery->fetchAll(PDO::FETCH_ASSOC);

    $schema[$table] = [
        'columns' => $columns,
        'foreign_keys' => $fks
    ];
}
echo json_encode($schema, JSON_PRETTY_PRINT);
