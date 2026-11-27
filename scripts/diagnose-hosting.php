<?php

/**
 * Diagnostik performa untuk shared hosting (InfinityFree).
 * Upload file ini sebagai speedtest.php ke htdocs/, lalu buka:
 *   /speedtest.php?token=<INSTALL_TOKEN>&email=budi@smartfeeding.test
 * Hapus setelah selesai.
 */

if (! defined('LARAVEL_START')) {
    define('LARAVEL_START', microtime(true));
}

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$token = (string) ($_GET['token'] ?? '');
if (! hash_equals((string) env('INSTALL_TOKEN', ''), $token)) {
    http_response_code(403);
    echo "Token tidak valid.\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

$email = (string) ($_GET['email'] ?? 'budi@smartfeeding.test');
$user = User::query()->where('email', $email)->first();

if (! $user) {
    echo "User tidak ditemukan: {$email}\n";
    exit;
}

Auth::login($user);
DB::flushQueryLog();
DB::enableQueryLog();

$measure = function (string $label, callable $callback): mixed {
    $start = microtime(true);
    $result = $callback();
    printf("%-28s %7.3f detik\n", $label, microtime(true) - $start);

    return $result;
};

$bootstrapEnd = microtime(true);
printf("%-28s %7.3f detik\n", 'Bootstrap + autoload', $bootstrapEnd - LARAVEL_START);

$dashboard = app(DashboardService::class);

$summary = $measure('Dashboard summary', fn () => $dashboard->summary($user));
$series = $measure('Dashboard chart 14 hari', fn () => $dashboard->consumptionSeries($user, 14));
$next = $measure('Jadwal terdekat', fn () => $dashboard->nextSchedule($user));
$status = $measure('Distribusi perangkat', fn () => $dashboard->deviceStatusBreakdown($user));
$logs = $measure('Log terbaru', fn () => $dashboard->recentLogs($user, 6));

$measure('Render Blade dashboard', function () use ($summary, $series, $next, $status, $logs) {
    view('livewire.dashboard', [
        'summary' => $summary,
        'series' => $series,
        'nextSchedule' => $next,
        'deviceStatus' => $status,
        'recentLogs' => $logs,
    ])->render();
});

$queries = DB::getQueryLog();
printf("\nTotal query: %d\n", count($queries));

usort($queries, fn (array $a, array $b) => $b['time'] <=> $a['time']);

echo "\n5 query terlama:\n";
foreach (array_slice($queries, 0, 5) as $query) {
    printf("  %7.1f ms  %s\n", $query['time'], preg_replace('/\s+/', ' ', $query['query']));
}

echo "\nInfo:\n";
printf("  PHP            : %s\n", PHP_VERSION);
printf("  APP_ENV        : %s\n", env('APP_ENV'));
printf("  DB_CONNECTION  : %s\n", env('DB_CONNECTION'));
printf("  view cache dir : %s\n", storage_path('framework/views'));
printf("  writable       : %s\n", is_writable(storage_path('framework/views')) ? 'YA' : 'TIDAK');

echo "\nHapus speedtest.php setelah selesai.\n";
