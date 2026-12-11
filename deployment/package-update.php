<?php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$baseline = $root.'/deployment/releases/20261121-194649/bd-socks-app';
if (hash_file('sha256', $root.'/backend/composer.lock') !== hash_file('sha256', $baseline.'/composer.lock')) {
    throw new RuntimeException('Las dependencias cambiaron: preparar vendor de produccion con Composer antes de empaquetar.');
}
if (! is_file($root.'/dist/index.html')) throw new RuntimeException('Compila primero el frontend.');
$destination = __DIR__.'/updates/20261210';
if (! is_dir($destination)) mkdir($destination, 0775, true);

function tree(ZipArchive $zip, string $source, string $prefix): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isLink()) throw new RuntimeException('Enlace no permitido: '.$file->getPathname());
        if (! $file->isFile() || in_array($file->getFilename(), ['.gitignore', 'hot'])) continue;
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
        $zip->addFile($file->getPathname(), $prefix.$relative);
    }
}
foreach (['backend-actualizacion.zip', 'frontend-actualizacion.zip'] as $name) {
    $zip = new ZipArchive;
    if ($zip->open($destination.'/'.$name, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('No se pudo crear ZIP.');
    if (str_starts_with($name, 'backend')) {
        foreach (['app', 'config', 'routes', 'resources', 'database/migrations'] as $dir) tree($zip, $root.'/backend/'.$dir, $dir.'/');
        foreach (['artisan', 'composer.json', 'composer.lock', 'bootstrap/app.php', 'bootstrap/providers.php'] as $file) $zip->addFile($root.'/backend/'.$file, $file);
        // Reuse the verified production vendor only when the lock is identical.
        tree($zip, $baseline.'/vendor', 'vendor/');
        $zip->addFile(__DIR__.'/templates/update-cpanel.php', 'update-cpanel.php');
    } else {
        tree($zip, $root.'/dist', '');
        foreach (['css', 'js', 'fonts'] as $dir) tree($zip, $root.'/backend/public/'.$dir, $dir.'/');
    }
    if (! $zip->close()) throw new RuntimeException('No se pudo finalizar ZIP.');
    echo $destination.'/'.$name.' ('.round(filesize($destination.'/'.$name)/1048576, 2)." MB)\n";
}
copy(__DIR__.'/ACTUALIZAR-BDECOSTORE.md', $destination.'/LEEME-ACTUALIZACION.md');
$hashes = [];
foreach (['backend-actualizacion.zip', 'frontend-actualizacion.zip'] as $file) $hashes[] = hash_file('sha256', $destination.'/'.$file).'  '.$file;
file_put_contents($destination.'/SHA256SUMS.txt', implode("\n", $hashes)."\n");
