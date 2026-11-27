<?php

namespace App\Livewire\History;

use App\Models\FeedingLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Riwayat Pakan')]
class Show extends Component
{
    public FeedingLog $log;

    public function mount(FeedingLog $log): void
    {
        Gate::authorize('view', $log);

        $this->log = $log;
    }

    public function render()
    {
        $this->log->load([
            'pond:id,name,code,farm_id',
            'pond.farm:id,name,code,owner_id',
            'pond.farm.owner:id,name,email',
            'device:id,device_code,name,model',
            'schedule:id,label,feed_time,amount_grams,days',
            'recorder:id,name',
            'command:id,status,source,queued_at,processed_at,dedupe_key,error_message',
        ]);

        return view('livewire.history.show');
    }
}
