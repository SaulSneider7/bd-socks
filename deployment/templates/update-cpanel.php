<?php

// Private CLI entry point. Never place this file inside the domain directory.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$base = __DIR__;
$public = dirname($base).'/bdecostore.com';
$mode = $argv[1] ?? '--check';
$state = $base.'/storage/app/private/update-20261210';
if (! in_array($mode, ['--check', '--run'], true)) { fwrite(STDERR, "Use --check or --run\n"); exit(1); }

try {
    if (PHP_VERSION_ID < 80401) throw new RuntimeException('Se requiere PHP 8.4.1 o posterior.');
    foreach (['pdo_mysql', 'mbstring', 'intl', 'fileinfo', 'openssl', 'curl', 'dom', 'xml', 'xmlreader', 'xmlwriter', 'simplexml', 'zip', 'gd'] as $extension) {
        if (! extension_loaded($extension)) throw new RuntimeException('Falta extension PHP: '.$extension);
    }
    foreach (['.env', 'vendor/autoload.php', 'bootstrap/app.php'] as $file) {
        if (! is_file($base.'/'.$file)) throw new RuntimeException('Falta archivo privado: '.$file);
    }
    foreach ([$public, $public.'/storage', $base.'/storage', $base.'/storage/app/private', $base.'/bootstrap/cache'] as $directory) {
        if (! is_dir($directory) || ! is_writable($directory)) throw new RuntimeException('Directorio ausente o sin escritura: '.$directory);
    }
    if (! is_file($public.'/index.php')) throw new RuntimeException('Falta index.php publico.');
    $lock = fopen($state.'.lock', 'c');
    if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Otra actualizacion sigue ejecutandose.');
    if ($mode === '--run' && is_file($state.'.attempted')) {
        echo is_file($state.'.done') ? "ACTUALIZACION YA COMPLETADA. Elimina el CRON.\n" : "Intento previo detenido. Revisa el log antes de reintentar; consulta la guia.\n";
        exit(is_file($state.'.done') ? 0 : 1);
    }
    // A cached configuration from an earlier deployment must not survive an update.
    // Remove only this generated file, before Laravel loads configuration.
    if ($mode === '--run' && is_file($base.'/bootstrap/cache/config.php') && ! unlink($base.'/bootstrap/cache/config.php')) {
        throw new RuntimeException('No se pudo retirar la cache de configuracion.');
    }
    require $base.'/vendor/autoload.php';
    $app = require $base.'/bootstrap/app.php';
    $app->usePublicPath($public);
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    if (! $app->environment('production') || config('app.debug')) throw new RuntimeException('Configura APP_ENV=production y APP_DEBUG=false.');
    if (! config('app.key')) throw new RuntimeException('Falta APP_KEY. Conserva la clave existente.');
    if (config('database.default') !== 'mysql') throw new RuntimeException('Se esperaba la base MySQL existente.');
    $db = Illuminate\Support\Facades\DB::connection();
    $db->getPdo();
    foreach (['migrations', 'users', 'products', 'media_images', 'locations'] as $table) {
        if (! Illuminate\Support\Facades\Schema::hasTable($table)) throw new RuntimeException('No parece una instalacion existente: falta '.$table);
    }
    if (realpath(config('filesystems.disks.public.root')) !== realpath($public.'/storage')) {
        throw new RuntimeException('Revisa PUBLIC_UPLOADS_IN_WEBROOT=true y retira bootstrap/cache/config.php si es antiguo.');
    }
    $call = function (string $command, array $arguments = []) use ($kernel): void {
        $code = $kernel->call($command, $arguments);
        echo $kernel->output();
        if ($code !== 0) throw new RuntimeException('Fallo el comando '.$command.' ('.$code.').');
    };
    if ($mode === '--check') {
        $call('migrate:status');
        echo "PRECOMPROBACION OK. No se ejecutaron migraciones.\n";
        exit(0);
    }
    if (file_exists($base.'/storage/framework/down')) throw new RuntimeException('La tienda ya estaba en mantenimiento. Revisar antes de continuar.');
    if (file_put_contents($state.'.attempted', gmdate('c')) === false) throw new RuntimeException('No se pudo registrar el intento.');
    $call('down', ['--retry' => 60]);
    $call('optimize:clear');
    $call('filament:optimize-clear');
    $call('package:discover');
    $call('migrate', ['--force' => true]);
    $call('migrate:status');
    $call('up');
    if (file_put_contents($state.'.done', gmdate('c')) === false) throw new RuntimeException('No se pudo registrar la finalizacion.');
    echo "ACTUALIZACION COMPLETADA. Elimina el CRON y publica el frontend.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "ERROR: ".$error->getMessage()."\n".$error->getTraceAsString()."\nSi entro en mantenimiento, se conserva hasta revisar el error. Consulta la guia.\n");
    exit(1);
}
