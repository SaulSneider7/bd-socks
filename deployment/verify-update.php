<?php

// Integration test on a disposable local MySQL database, never on hosting.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root.'/backend/vendor/autoload.php';
$app = require $root.'/backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
});
$config = config('database.connections.mysql');
if (! in_array($config['host'], ['localhost', '127.0.0.1'], true)) throw new RuntimeException('Solo MySQL local.');
$pdo = Illuminate\Support\Facades\DB::connection('mysql')->getPdo();
$database = 'bd_update_test_'.bin2hex(random_bytes(5));
$workspace = $root.'/.tools/'.$database;
$private = $workspace.'/bd-socks-app';
$public = $workspace.'/bdecostore.com';
foreach ([$private, $public.'/storage', $private.'/bootstrap/cache', $private.'/storage/app/private', $private.'/storage/framework/cache/data', $private.'/storage/framework/views', $private.'/storage/framework/sessions', $private.'/storage/logs'] as $directory) mkdir($directory, 0775, true);
$pdo->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
try {
    foreach (['backend' => $private, 'frontend' => $public] as $name => $destination) {
        $zip = new ZipArchive;
        if ($zip->open(__DIR__.'/updates/20261205/'.$name.'-actualizacion.zip') !== true) throw new RuntimeException('ZIP ausente.');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (preg_match('~(^|/)(\.env(?:\..*)?|storage|node_modules|tests)(/|$)|\.sql$~', $entry)) throw new RuntimeException('Contenido no permitido: '.$entry);
            if ($name === 'backend' && preg_match('~^vendor/(phpunit|fakerphp|mockery)/~', $entry)) throw new RuntimeException('Dependencia dev incluida.');
            if ($name === 'frontend' && in_array($entry, ['index.php', '.htaccess'])) throw new RuntimeException('Sobrescribe entrada publica.');
        }
        if (! $zip->extractTo($destination)) throw new RuntimeException('Fallo al extraer.');
        $zip->close();
    }
    copy(__DIR__.'/templates/index.php', $public.'/index.php');
    $values = [
        'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_URL' => 'https://bdecostore.com', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => $config['host'],
        'DB_PORT' => $config['port'], 'DB_DATABASE' => $database, 'DB_USERNAME' => $config['username'], 'DB_PASSWORD' => $config['password'],
        'PUBLIC_UPLOADS_IN_WEBROOT' => 'true', 'CACHE_STORE' => 'database', 'SESSION_DRIVER' => 'database', 'QUEUE_CONNECTION' => 'sync',
    ];
    $env = '';
    foreach ($values as $key => $value) $env .= $key.'="'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], (string) $value)."\"\n";
    file_put_contents($private.'/.env', $env);
    $envHash = hash_file('sha256', $private.'/.env');
    $run = function (array $arguments) use ($private, $root): string {
        $command = [PHP_BINARY, '-c', $root.'/.tools/php.ini', ...$arguments];
        // Parent Laravel boot loaded local environment; clear those variables in the child.
        $childEnv = getenv();
        foreach (array_keys($childEnv) as $key) if (preg_match('/^(APP_|DB_|CACHE_|SESSION_|PUBLIC_|QUEUE_|FILESYSTEM_)/', $key)) unset($childEnv[$key]);
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $private, $childEnv);
        if (! is_resource($process)) throw new RuntimeException('No se pudo ejecutar PHP.');
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($process) !== 0) throw new RuntimeException($output);
        return $output;
    };
    // Reconstruct the schema of the original release using only its migrations.
    foreach (glob($private.'/database/migrations/*.php') as $migration) {
        if (basename($migration) >= '2026_11_24') continue;
        $run(['artisan', 'migrate', '--force', '--path=database/migrations/'.basename($migration)]);
    }
    $test = new PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname='.$database, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $test->exec("INSERT INTO users (name,email,password,is_admin) VALUES ('Existing admin','existing@example.test','preserved-hash',1)");
    $test->exec("INSERT INTO products (name,price,image) VALUES ('Existing product',39.90,'uploads/keep.txt')");
    $test->exec("INSERT INTO media_images (section,slot,path,alt) VALUES ('banner',1,'uploads/keep.txt','Existing banner')");
    file_put_contents($public.'/storage/keep.txt', 'Existing upload');
    echo $run(['update-cpanel.php', '--check']);
    echo $run(['update-cpanel.php', '--run']);
    echo $run(['update-cpanel.php', '--run']);
    if ($test->query('SELECT COUNT(*) FROM migrations')->fetchColumn() != 7) throw new RuntimeException('Migraciones incompletas.');
    if ($test->query('SELECT password FROM users')->fetchColumn() !== 'preserved-hash') throw new RuntimeException('Cambio de usuario.');
    if ($test->query('SELECT name FROM products')->fetchColumn() !== 'Existing product') throw new RuntimeException('Cambio de producto.');
    if ($test->query('SELECT alt FROM media_images')->fetchColumn() !== 'Existing banner') throw new RuntimeException('Cambio de banner.');
    if ($test->query("SELECT COUNT(*) FROM section_contents WHERE section='HelpPage'")->fetchColumn() != 1) throw new RuntimeException('Falta ayuda.');
    if (hash_file('sha256', $private.'/.env') !== $envHash || file_get_contents($public.'/storage/keep.txt') !== 'Existing upload') throw new RuntimeException('Cambio de datos persistentes.');
    if (is_file($private.'/storage/framework/down')) throw new RuntimeException('Mantenimiento no retirado.');
    if (! is_file($private.'/storage/app/private/update-20261205.done')) throw new RuntimeException('Falta marcador final.');
    echo "PASS: ZIP, migracion desde version anterior, conservacion de datos y bloqueo de repeticion.\n";
} finally {
    // Only the random test database created by this script is ever removed.
    $pdo->exec('DROP DATABASE `'.$database.'`');
    @unlink($private.'/.env');
}
