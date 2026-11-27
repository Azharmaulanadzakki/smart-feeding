<?php

namespace App\Services;

use App\Enums\FeedingStatus;
use App\Models\FeedingLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Query laporan konsumsi pakan. Semua agregasi dilakukan di database.
 */
class ReportService
{
    /**
     * @return array{labels: array<int, string>, totals: array<int, float>, feeds: array<int, int>}
     */
    public function dailyConsumption(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $rows = FeedingLog::query()
            ->visibleTo($user)
            ->successful()
            ->whereBetween('fed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('DATE(fed_at) as day, SUM(amount_grams) as total, COUNT(*) as feeds')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $labels = [];
        $totals = [];
        $feeds = [];

        $cursor = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $cursor->toDateString();

            $labels[] = $cursor->translatedFormat('d M');
            $totals[] = round((float) ($rows[$key]->total ?? 0), 2);
            $feeds[] = (int) ($rows[$key]->feeds ?? 0);

            $cursor->addDay();
        }

        return ['labels' => $labels, 'totals' => $totals, 'feeds' => $feeds];
    }

    /**
     * Konsumsi per kolam pada rentang tanggal tertentu.
     *
     * @return array<int, array{pond: string, farm: string, total: float, feeds: int}>
     */
    public function pondConsumption(User $user, CarbonInterface $from, CarbonInterface $to, int $limit = 10): array
    {
        return FeedingLog::query()
            ->visibleTo($user)
            // Kolom status harus dikualifikasi karena tabel ponds juga punya kolom status.
            ->where('feeding_logs.status', FeedingStatus::Success->value)
            ->join('ponds', 'ponds.id', '=', 'feeding_logs.pond_id')
            ->join('farms', 'farms.id', '=', 'ponds.farm_id')
            ->whereBetween('feeding_logs.fed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('ponds.id', 'ponds.name', 'farms.name')
            ->orderByDesc(DB::raw('SUM(feeding_logs.amount_grams)'))
            ->limit($limit)
            ->get([
                DB::raw('ponds.name as pond'),
                DB::raw('farms.name as farm'),
                DB::raw('SUM(feeding_logs.amount_grams) as total'),
                DB::raw('COUNT(*) as feeds'),
            ])
            ->map(fn ($row) => [
                'pond' => (string) $row->pond,
                'farm' => (string) $row->farm,
                'total' => round((float) $row->total, 2),
                'feeds' => (int) $row->feeds,
            ])
            ->all();
    }

    /**
     * @return array{total_grams: float, total_feeds: int, success_rate: float, avg_per_day: float, active_days: int}
     */
    public function summary(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $row = FeedingLog::query()
            ->visibleTo($user)
            ->whereBetween('fed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->selectRaw('COUNT(*) as feeds,
                COALESCE(SUM(CASE WHEN status = ? THEN amount_grams ELSE 0 END), 0) as grams,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as success_feeds',
                [FeedingStatus::Success->value, FeedingStatus::Success->value])
            ->first();

        $totalFeeds = (int) ($row->feeds ?? 0);
        $successFeeds = (int) ($row->success_feeds ?? 0);
        $days = max(1, $from->diffInDays($to) + 1);

        return [
            'total_grams' => round((float) ($row->grams ?? 0), 2),
            'total_feeds' => $totalFeeds,
            'success_rate' => $totalFeeds > 0 ? round(($successFeeds / $totalFeeds) * 100, 1) : 0.0,
            'avg_per_day' => round(((float) ($row->grams ?? 0)) / $days, 2),
            'active_days' => $days,
        ];
    }

    /**
     * Data mentah untuk ekspor CSV.
     *
     * @return \Generator<int, array<int, string>>
     */
    public function exportRows(User $user, CarbonInterface $from, CarbonInterface $to): \Generator
    {
        yield ['Waktu', 'Peternakan', 'Kolam', 'Perangkat', 'Sumber', 'Takaran (g)', 'Status', 'Catatan'];

        FeedingLog::query()
            ->visibleTo($user)
            ->with(['pond:id,name,farm_id', 'pond.farm:id,name', 'device:id,device_code'])
            ->whereBetween('fed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('fed_at')
            ->chunk(500, function ($logs) use (&$rows) {
                foreach ($logs as $log) {
                    $rows[] = [
                        $log->fed_at->format('Y-m-d H:i:s'),
                        $log->pond?->farm?->name ?? '-',
                        $log->pond?->name ?? '-',
                        $log->device?->device_code ?? '-',
                        $log->source->label(),
                        number_format((float) $log->amount_grams, 2, '.', ''),
                        $log->status->label(),
                        $log->notes ?? '',
                    ];
                }
            });

        foreach ($rows ?? [] as $row) {
            yield $row;
        }
    }
}
