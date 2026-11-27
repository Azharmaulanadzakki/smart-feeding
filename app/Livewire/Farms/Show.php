<?php

namespace App\Livewire\Farms;

use App\Models\Farm;
use App\Models\FeedingLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Peternakan')]
class Show extends Component
{
    public Farm $farm;

    public function mount(Farm $farm): void
    {
        Gate::authorize('view', $farm);

        $this->farm = $farm;
    }

    public function render()
    {
        $this->farm->load([
            'owner:id,name,email,phone',
            'areas:id,farm_id,name',
            'ponds' => fn ($query) => $query
                ->select('id', 'farm_id', 'farm_area_id', 'name', 'code', 'status', 'fish_count', 'capacity')
                ->orderBy('name'),
            'ponds.devices' => fn ($query) => $query->select('id', 'pond_id', 'device_code', 'status'),
        ]);

        $pondIds = $this->farm->ponds->pluck('id');

        $logs = FeedingLog::query()
            ->whereIn('pond_id', $pondIds)
            ->with(['pond:id,name', 'device:id,device_code'])
            ->latest('fed_at')
            ->limit(8)
            ->get();

        $consumption = FeedingLog::query()
            ->whereIn('pond_id', $pondIds)
            ->where('fed_at', '>=', now()->subDays(30))
            ->selectRaw('COALESCE(SUM(amount_grams), 0) as grams, COUNT(*) as feeds')
            ->first();

        return view('livewire.farms.show', [
            'logs' => $logs,
            'gramsLast30Days' => (float) ($consumption->grams ?? 0),
            'feedsLast30Days' => (int) ($consumption->feeds ?? 0),
            'deviceTotal' => $this->farm->ponds->sum(fn ($pond) => $pond->devices->count()),
        ]);
    }
}
