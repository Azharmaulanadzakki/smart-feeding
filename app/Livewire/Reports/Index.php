<?php

namespace App\Livewire\Reports;

use App\Services\ReportService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Laporan')]
class Index extends Component
{
    #[Url(history: true)]
    public string $from = '';

    #[Url(history: true)]
    public string $to = '';

    public function mount(): void
    {
        $this->from = $this->from !== '' ? $this->from : today()->subDays(29)->toDateString();
        $this->to = $this->to !== '' ? $this->to : today()->toDateString();

        $this->normalizeRange();
    }

    public function setRange(int $days): void
    {
        $this->from = today()->subDays($days - 1)->toDateString();
        $this->to = today()->toDateString();
    }

    public function updatedFrom(): void
    {
        $this->normalizeRange();
    }

    public function updatedTo(): void
    {
        $this->normalizeRange();
    }

    public function render(ReportService $reports)
    {
        $from = Carbon::parse($this->from)->startOfDay();
        $to = Carbon::parse($this->to)->endOfDay();

        $daily = $reports->dailyConsumption(auth()->user(), $from, $to);

        return view('livewire.reports.index', [
            'summary' => $reports->summary(auth()->user(), $from, $to),
            'daily' => $daily,
            'ponds' => $reports->pondConsumption(auth()->user(), $from, $to),
            'rangeDays' => (int) round($from->diffInDays($to)) + 1,
        ]);
    }

    private function normalizeRange(): void
    {
        $this->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        // Batasi rentang maksimal satu tahun agar query tetap ringan.
        if (Carbon::parse($this->from)->diffInDays(Carbon::parse($this->to)) > 366) {
            $this->from = Carbon::parse($this->to)->subDays(366)->toDateString();
        }
    }
}
