<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Enums\FeedingStatus;
use App\Models\Device;
use App\Models\Farm;
use App\Models\FeedingLog;
use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Seluruh angka dashboard dihitung dengan query agregasi database,
 * bukan dengan memuat semua record ke PHP.
 */
class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $today = today();

        $deviceCounts = Device::query()
            ->visibleTo($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayTotals = FeedingLog::query()
            ->visibleTo($user)
            ->whereDate('fed_at', $today)
            ->selectRaw('COUNT(*) as feeds, COALESCE(SUM(amount_grams), 0) as grams')
            ->first();

        $monthGrams = (float) FeedingLog::query()
            ->visibleTo($user)
            ->successful()
            ->whereBetween('fed_at', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()])
            ->sum('amount_grams');

        return [
            'farms' => Farm::query()->visibleTo($user)->count(),
            'ponds' => Pond::query()->visibleTo($user)->count(),
            'devices' => (int) $deviceCounts->sum(),
            'devices_online' => (int) ($deviceCounts[DeviceStatus::Online->value] ?? 0),
            'devices_offline' => (int) ($deviceCounts[DeviceStatus::Offline->value] ?? 0),
            'devices_maintenance' => (int) ($deviceCounts[DeviceStatus::Maintenance->value] ?? 0),
            'feeds_today' => (int) ($todayTotals->feeds ?? 0),
            'grams_today' => (float) ($todayTotals->grams ?? 0),
            'grams_this_month' => $monthGrams,
            'failed_today' => FeedingLog::query()
                ->visibleTo($user)
                ->whereDate('fed_at', $today)
                ->where('status', FeedingStatus::Failed)
                ->count(),
        ];
    }

    /**
     * Konsumsi pakan harian untuk grafik dashboard.
     *
     * @return array{labels: array<int, string>, totals: array<int, float>}
     */
    public function consumptionSeries(User $user, int $days = 14): array
    {
        $start = today()->subDays($days - 1);

        $rows = FeedingLog::query()
            ->visibleTo($user)
            ->successful()
            ->where('fed_at', '>=', $start->copy()->startOfDay())
            ->selectRaw('DATE(fed_at) as day, SUM(amount_grams) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $totals = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $start->copy()->addDays($offset);
            $key = $date->toDateString();

            $labels[] = $date->translatedFormat('d M');
            $totals[] = round((float) ($rows[$key] ?? 0), 2);
        }

        return ['labels' => $labels, 'totals' => $totals];
    }

    /**
     * Jadwal terdekat dari seluruh kolam yang terlihat oleh pengguna.
     *
     * @return array{schedule: FeedingSchedule, next_run_at: CarbonInterface}|null
     */
    public function nextSchedule(User $user): ?array
    {
        $schedules = FeedingSchedule::query()
            ->active()
            ->visibleTo($user)
            ->with('pond:id,name')
            ->orderBy('feed_time')
            ->limit(50)
            ->get();

        $next = null;

        foreach ($schedules as $schedule) {
            $nextRun = $schedule->nextRunAt();

            if ($nextRun === null) {
                continue;
            }

            if ($next === null || $nextRun->lessThan($next['next_run_at'])) {
                $next = ['schedule' => $schedule, 'next_run_at' => $nextRun];
            }
        }

        return $next;
    }

    /**
     * @return Collection<int, FeedingLog>
     */
    public function recentLogs(User $user, int $limit = 8): Collection
    {
        return FeedingLog::query()
            ->visibleTo($user)
            ->with(['pond:id,name', 'device:id,device_code'])
            ->latest('fed_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Distribusi perangkat per status untuk panel monitoring.
     *
     * @return array<string, int>
     */
    public function deviceStatusBreakdown(User $user): array
    {
        $counts = Device::query()
            ->visibleTo($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];

        foreach (DeviceStatus::cases() as $status) {
            $result[$status->label()] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    public function startOfWeek(): Carbon
    {
        return today()->startOfWeek();
    }
}
