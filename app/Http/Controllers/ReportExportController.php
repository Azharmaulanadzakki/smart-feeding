<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor CSV memakai stream agar tidak memuat seluruh riwayat ke memori.
 */
class ReportExportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : today()->subDays(29);
        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : today();

        $filename = sprintf('riwayat-pakan-%s-sd-%s.csv', $from->format('Ymd'), $to->format('Ymd'));

        return response()->streamDownload(function () use ($reports, $request, $from, $to) {
            $handle = fopen('php://output', 'w');

            foreach ($reports->exportRows($request->user(), $from, $to) as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
