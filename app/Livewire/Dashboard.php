<?php

namespace App\Livewire;

use App\Services\DashboardService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $dashboard = app(DashboardService::class);

        return view('livewire.dashboard', [
            'summary' => $dashboard->summary($user),
            'series' => $dashboard->consumptionSeries($user, 14),
            'nextSchedule' => $dashboard->nextSchedule($user),
            'deviceStatus' => $dashboard->deviceStatusBreakdown($user),
            'recentLogs' => $dashboard->recentLogs($user, 6),
        ]);
    }
}
