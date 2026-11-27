<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Feeding\FeedingService;
use App\Services\Feeding\ScheduleRunner;
use Illuminate\Console\Command;

/**
 * Menjalankan jadwal yang jatuh tempo lalu memproses antreannya.
 *
 * Contoh:
 *   php artisan feeding:run-due
 *   php artisan feeding:run-due --user=2 --limit=10
 */
class RunDueFeedings extends Command
{
    protected $signature = 'feeding:run-due {--user= : ID pengguna (opsional, default semua data)} {--limit= : Batas perintah yang diproses}';

    protected $description = 'Membuat perintah dari jadwal yang jatuh tempo dan memproses antrean secara FIFO';

    public function handle(ScheduleRunner $runner, FeedingService $feeding): int
    {
        $user = $this->option('user') !== null
            ? User::query()->find((int) $this->option('user'))
            : null;

        $result = $runner->runDue($user);

        if ($result['queued'] === 0) {
            $this->info('Tidak ada jadwal yang jatuh tempo.');

            return self::SUCCESS;
        }

        $this->line("{$result['queued']} jadwal masuk antrean:");

        foreach ($result['schedules'] as $label) {
            $this->line("  - {$label}");
        }

        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $stats = $feeding->processPending($limit, $user);

        $this->info("Diproses: {$stats['processed']} (berhasil {$stats['success']}, gagal {$stats['failed']}).");

        return self::SUCCESS;
    }
}
