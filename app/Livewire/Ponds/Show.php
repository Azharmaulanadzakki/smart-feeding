<?php

namespace App\Livewire\Ponds;

use App\Models\Pond;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Kolam')]
class Show extends Component
{
    public Pond $pond;

    public function mount(Pond $pond): void
    {
        Gate::authorize('view', $pond);

        $this->pond = $pond;
    }

    public function render()
    {
        $this->pond->load([
            'farm:id,name,owner_id',
            'area:id,name',
            'devices' => fn ($query) => $query->select('id', 'pond_id', 'device_code', 'name', 'status', 'is_simulation', 'last_seen_at')->orderBy('name'),
            'schedules' => fn ($query) => $query->select('id', 'pond_id', 'label', 'feed_time', 'amount_grams', 'days', 'is_active')->orderBy('feed_time'),
        ]);

        $logs = $this->pond->feedingLogs()
            ->with('device:id,device_code')
            ->latest('fed_at')
            ->limit(10)
            ->get();

        $stats = $this->pond->feedingLogs()
            ->where('fed_at', '>=', now()->subDays(30))
            ->selectRaw('COALESCE(SUM(amount_grams), 0) as grams, COUNT(*) as feeds')
            ->first();

        return view('livewire.ponds.show', [
            'logs' => $logs,
            'gramsLast30Days' => (float) ($stats->grams ?? 0),
            'feedsLast30Days' => (int) ($stats->feeds ?? 0),
        ]);
    }
}
