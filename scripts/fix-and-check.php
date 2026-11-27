<?php

/**
 * Perbaikan izin + pengecekan cepat untuk hosting shared.
 * Upload sebagai fix-and-check.php ke htdocs/, lalu buka:
 *   /fix-and-check.php?token=<INSTALL_TOKEN>
 * Hapus setelah selesai.
 */

if (! defined('LARAVEL_START')) {
    define('LARAVEL_START', microtime(true));
}

header('Content-Type: text/plain; charset=utf-8');

$envPath = __DIR__.'/.env';
if (! is_file($envPath)) {
    http_response_code(500);
    echo "File .env tidak ditemukan di htdocs/\n";
    exit;
}

preg_match('/^INSTALL_TOKEN=(.*)$/m', (string) file_get_contents($envPath), $matches);
$expected = trim($matches[1] ?? '');
$token = (string) ($_GET['token'] ?? '');

if ($expected === '' || ! hash_equals($expected, $token)) {
    http_response_code(403);
    echo "Token tidak valid. Gunakan nilai INSTALL_TOKEN dari .env\n";
    exit;
}

echo "=== 1. Direktori yang harus writable ===\n";

$directories = [
    'bootstrap/cache',
    'storage/app',
    'storage/app/public',
    'storage/framework',
    'storage/framework/cache',
    'storage/framework/cache/data',
    'storage/framework/sessions',
    'storage/framework/testing',
    'storage/framework/views',
    'storage/logs',
];

foreach ($directories as $directory) {
    $path = __DIR__.'/'.$directory;

    if (! is_dir($path)) {
        @mkdir($path, 0777, true);
    }

    @chmod($path, 0777);

    printf("  %-36s ada=%s writable=%s\n", $directory, is_dir($path) ? 'YA' : 'TIDAK', is_writable($path) ? 'YA' : 'TIDAK');
}

echo "\n=== 2. Bootstrap Laravel ===\n";

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
printf("  Bootstrap OK (%.3f detik)\n", microtime(true) - LARAVEL_START);

echo "\n=== 3. Koneksi database ===\n";

try {
    Illuminate\Support\Facades\DB::connection()->getPdo();
    echo "  Koneksi MySQL: OK\n";
} catch (Throwable $e) {
    echo '  Koneksi MySQL: GAGAL — '.$e->getMessage()."\n";
}

echo "\n=== 4. Cache & session ===\n";

try {
    Illuminate\Support\Facades\Cache::put('healthcheck', 'ok', 60);
    echo '  Cache tulis/baca: '.(Illuminate\Support\Facades\Cache::get('healthcheck') === 'ok' ? 'OK' : 'GAGAL')."\n";
} catch (Throwable $e) {
    echo '  Cache: GAGAL — '.$e->getMessage()."\n";
}

try {
    $session = $app->make('session');
    $session->start();
    $session->put('healthcheck', 'ok');
    $session->save();
    echo "  Session tulis: OK\n";
} catch (Throwable $e) {
    echo '  Session: GAGAL — '.$e->getMessage()."\n";
}

echo "\n=== 5. Konfigurasi penting ===\n";
printf("  APP_ENV      : %s\n", env('APP_ENV'));
printf("  APP_DEBUG    : %s\n", env('APP_DEBUG') ? 'true' : 'false');
printf("  APP_KEY      : %s\n", env('APP_KEY') ? 'ada' : 'KOSONG');
printf("  DB_CONNECTION: %s\n", env('DB_CONNECTION'));
printf("  DB_HOST      : %s\n", env('DB_HOST'));
printf("  DB_DATABASE  : %s\n", env('DB_DATABASE'));
printf("  SESSION_DRIVER: %s\n", env('SESSION_DRIVER'));
printf("  CACHE_STORE  : %s\n", env('CACHE_STORE'));

echo "\nHapus fix-and-check.php setelah selesai.\n";
