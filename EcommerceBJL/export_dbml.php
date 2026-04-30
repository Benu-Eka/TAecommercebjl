<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $tablesObj = \Illuminate\Support\Facades\DB::select('SHOW TABLES');
    $dbName = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
    $key = 'Tables_in_' . $dbName;
    
    $output = "";
    foreach ($tablesObj as $tableObj) {
        $table = $tableObj->$key;
        $output .= 'Table ' . $table . ' {' . PHP_EOL;
        $columnsObj = \Illuminate\Support\Facades\DB::select('DESCRIBE `' . $table . '`');
        foreach ($columnsObj as $col) {
            $output .= '  ' . $col->Field . ' ' . $col->Type;
            if ($col->Key === 'PRI') $output .= ' [pk]';
            $output .= PHP_EOL;
        }
        $output .= '}' . PHP_EOL . PHP_EOL;
    }
    file_put_contents(__DIR__.'/schema_dump.txt', $output);
    echo "Success!";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage();
}
