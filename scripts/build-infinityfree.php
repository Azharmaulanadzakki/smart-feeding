<?php

declare(strict_types=1);

/**
 * Builder paket upload-ready untuk InfinityFree (shared hosting PHP + MySQL).
 *
 * Jalankan setelah menyiapkan vendor produksi:
 *   mkdir -p build/prod-vendor
 *   cp composer.json composer.lock build/prod-vendor/
 *   cd build/prod-vendor && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts
 *   cd ../.. && php scripts/build-infinityfree.php
 */
$root = dirname(__DIR__);
$staging = $root.'/build/infinityfree';
$prodVendor = $root.'/build/prod-vendor/vendor';
$dist = $root.'/dist';
$zipPath = $dist.'/smart-feeding-infinityfree.zip';
$infoPath = $dist.'/infinityfree-info.txt';

if (! is_dir($prodVendor)) {
    fwrite(STDERR, "Vendor produksi tidak ditemukan: {$prodVendor}\n");
    exit(1);
}

function deleteDirectory(string $directory): void
{
    if (! is_dir($directory)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($items as $item) {
        $item->isDir() && ! $item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($directory);
}

function ensureDirectory(string $directory): void
{
    if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
        throw new RuntimeException("Gagal membuat direktori: {$directory}");
    }
}

function copyDirectory(string $source, string $destination): void
{
    if (! is_dir($source)) {
        throw new RuntimeException("Sumber tidak ditemukan: {$source}");
    }

    ensureDirectory($destination);

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($items as $item) {
        $target = $destination.'/'.substr($item->getPathname(), strlen($source) + 1);

        if ($item->isDir()) {
            ensureDirectory($target);

            continue;
        }

        ensureDirectory(dirname($target));
        copy($item->getPathname(), $target);
    }
}

deleteDirectory($staging);
ensureDirectory($staging);
ensureDirectory($dist);

foreach (['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'storage'] as $directory) {
    copyDirectory($root.'/'.$directory, $staging.'/'.$directory);
}

copyDirectory($prodVendor, $staging.'/vendor');

foreach (['artisan', 'composer.json', 'composer.lock', '.env.example'] as $file) {
    copy($root.'/'.$file, $staging.'/'.$file);
}

// .htaccess Laravel dipindah ke root karena document root InfinityFree = htdocs/.
copy($root.'/public/.htaccess', $staging.'/'.'.htaccess');
foreach (['robots.txt', 'favicon.ico'] as $file) {
    if (is_file($root.'/public/'.$file)) {
        copy($root.'/public/'.$file, $staging.'/'.$file);
    }
}

// Manifest Vite dibutuhkan di public/build/, tetapi URL aset (/build/...)
// dilayani dari root document root. Keduanya disalin.
copyDirectory($root.'/public/build', $staging.'/public/build');
copyDirectory($root.'/public/build', $staging.'/build');

// index.php disesuaikan: semua path naik satu level menjadi sejajar htdocs/.
$index = file_get_contents($root.'/public/index.php');
$index = str_replace("__DIR__.'/../storage/", "__DIR__.'/storage/", $index);
$index = str_replace("__DIR__.'/../vendor/", "__DIR__.'/vendor/", $index);
$index = str_replace("__DIR__.'/../bootstrap/", "__DIR__.'/bootstrap/", $index);
file_put_contents($staging.'/index.php', $index);

// Jangan bawa cache ENV/config dari lokal; bootstrapping akan membuat ulang.
foreach (glob($staging.'/bootstrap/cache/*.php') ?: [] as $cacheFile) {
    unlink($cacheFile);
}

foreach ([
    'app/public',
    'framework/cache/data',
    'framework/sessions',
    'framework/testing',
    'framework/views',
    'logs',
] as $directory) {
    ensureDirectory($staging.'/storage/'.$directory);
}

$appKey = 'base64:'.base64_encode(random_bytes(32));
$installToken = bin2hex(random_bytes(12));

$env = <<<ENV
APP_NAME="Smart Feeding"
APP_ENV=production
APP_KEY={$appKey}
APP_DEBUG=false
APP_URL=https://YOUR-SUBDOMAIN.infinityfreeapp.com
FORCE_HTTPS=true

LOG_CHANNEL=errorlog
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=YOUR_MYSQL_HOST
DB_PORT=3306
DB_DATABASE=YOUR_DB_NAME
DB_USERNAME=YOUR_DB_USER
DB_PASSWORD=YOUR_DB_PASSWORD

CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

INSTALL_TOKEN={$installToken}
ENV;
file_put_contents($staging.'/.env', $env."\n");

$installer = <<<'PHP'
<?php

/**
 * Installer sekali pakai untuk InfinityFree.
 * Hapus file ini setelah migrasi selesai.
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$token = (string) ($_GET['token'] ?? '');
if (! hash_equals((string) env('INSTALL_TOKEN', ''), $token)) {
    http_response_code(403);
    echo "Token tidak valid. Buka file .env dan gunakan nilai INSTALL_TOKEN.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

$seed = ($_GET['seed'] ?? '1') !== '0';

echo "Menjalankan migrasi...\n";
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
echo Illuminate\Support\Facades\Artisan::output();

if ($seed) {
    echo "Menjalankan seeder demo...\n";
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
    echo Illuminate\Support\Facades\Artisan::output();
}

echo "\nSELESAI. Segera hapus install.php dari hosting!\n";
PHP;
file_put_contents($staging.'/install.php', $installer."\n");

$readme = <<<'TXT'
SMART FEEDING — PAKET INFINITYFREE
==================================

Isi folder ini di-upload ke dalam direktori htdocs/ akun InfinityFree Anda.
Struktur sudah disesuaikan: index.php, .htaccess, vendor/, build/, dan
public/build/ berada di root htdocs/.

LANGKAH
-------
1. Di InfinityFree: buat subdomain, lalu buat MySQL database baru.
   Catat host, nama database, username, dan password dari panel.
2. Upload SEMUA isi folder ini ke htdocs/ (File Manager atau FTP).
3. Edit file .env di htdocs/:
   - APP_URL       -> https://<subdomain-anda>.infinityfreeapp.com
   - DB_HOST       -> host MySQL dari panel
   - DB_DATABASE   -> nama database
   - DB_USERNAME   -> username database
   - DB_PASSWORD   -> password database
4. Pastikan folder storage/ dan bootstrap/cache/ writable (chmod 755/777
   lewat File Manager).
5. Buka https://<subdomain-anda>/install.php?token=<INSTALL_TOKEN>
   Gunakan token yang ada di file .env (baris INSTALL_TOKEN).
   Tambahkan &seed=0 bila ingin migrasi saja tanpa data demo.
6. Setelah berhasil, HAPUS install.php dari htdocs/ demi keamanan.
7. Buka URL utama dan login dengan budi@smartfeeding.test / password.

CATATAN
-------
- Paket ini sudah berisi vendor produksi dan aset Vite yang sudah di-build.
  Tidak perlu composer/npm di hosting.
- File .env berisi APP_KEY dan token instalasi. Jangan bagikan ke orang lain.
- Hapus install.php setelah selesai.
TXT;
file_put_contents($staging.'/README-INFINITYFREE.txt', $readme);

@unlink($zipPath);
$zip = new ZipArchive;
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    throw new RuntimeException('Gagal membuat ZIP');
}

$emptyDirectories = [
    'storage/app/public',
    'storage/framework/cache/data',
    'storage/framework/sessions',
    'storage/framework/testing',
    'storage/framework/views',
    'storage/logs',
];
foreach ($emptyDirectories as $directory) {
    $zip->addEmptyDir($directory);
}

$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($staging, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($files as $file) {
    // Server hosting memakai Linux: paksa separator '/' di dalam arsip.
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($staging) + 1));

    if ($file->isDir()) {
        $zip->addEmptyDir($relative);

        continue;
    }

    $zip->addFile($file->getPathname(), $relative);
}

$zip->close();

$info = "Paket InfinityFree Smart Feeding\n"
    ."=================================\n"
    ."ZIP      : {$zipPath}\n"
    .'Ukuran   : '.round(filesize($zipPath) / 1024 / 1024, 2)." MB\n"
    ."APP_KEY  : {$appKey}\n"
    ."INSTALL_TOKEN : {$installToken}\n"
    ."Installer: /install.php?token={$installToken}\n";
file_put_contents($infoPath, $info);

echo $info;
