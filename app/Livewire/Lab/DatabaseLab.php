<?php

namespace App\Livewire\Lab;

use App\Models\Farm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('Lab — Database')]
class DatabaseLab extends Component
{
    public string $name = '';

    public string $city = '';

    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    /** @var array<int, array{sql: string, time: float}> */
    public array $queries = [];

    public string $message = '';

    public string $messageTone = 'info';

    public function mount(): void
    {
        $this->loadRows();
    }

    public function createFarm(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
        ]);

        Gate::authorize('create', Farm::class);

        $owner = auth()->user()->isPeternak()
            ? auth()->user()
            : User::query()->where('role', 'peternak')->orderBy('id')->first();

        if ($owner === null) {
            $this->setMessage('Belum ada akun peternak untuk memiliki data ini.', 'warning');

            return;
        }

        $this->capture(function () use ($owner) {
            DB::transaction(function () use ($owner) {
                Farm::create([
                    'owner_id' => $owner->id,
                    'name' => $this->name,
                    'city' => $this->city ?: null,
                ]);
            });
        });

        $this->setMessage("INSERT berhasil di dalam transaksi: \"{$this->name}\" tersimpan.", 'success');

        $this->name = '';
        $this->city = '';
        $this->loadRows();
    }

    public function renameFarm(int $farmId): void
    {
        $farm = Farm::query()->visibleTo(auth()->user())->findOrFail($farmId);

        Gate::authorize('update', $farm);

        $this->capture(function () use ($farm) {
            $farm->update(['name' => $farm->name.' (diperbarui)']);
        });

        $this->setMessage("UPDATE berhasil: kolom name pada baris #{$farm->id} diubah.", 'success');
        $this->loadRows();
    }

    public function deleteFarm(int $farmId): void
    {
        $farm = Farm::query()->visibleTo(auth()->user())->findOrFail($farmId);

        Gate::authorize('delete', $farm);

        $this->capture(fn () => $farm->delete());

        $this->setMessage("DELETE (soft delete) berhasil: baris #{$farm->id} diarsipkan.", 'success');
        $this->loadRows();
    }

    /**
     * Demonstrasi rollback: transaksi sengaja digagalkan.
     */
    public function rollbackDemo(): void
    {
        Gate::authorize('create', Farm::class);

        $before = Farm::query()->visibleTo(auth()->user())->count();

        $this->capture(function () {
            try {
                DB::transaction(function () {
                    $owner = auth()->user()->isPeternak()
                        ? auth()->user()
                        : User::query()->where('role', 'peternak')->firstOrFail();

                    Farm::create([
                        'owner_id' => $owner->id,
                        'name' => 'Peternakan Uji Rollback',
                    ]);

                    throw new \RuntimeException('Kegagalan disengaja untuk menguji rollback.');
                });
            } catch (Throwable) {
                // Diharapkan: transaksi dibatalkan.
            }
        });

        $after = Farm::query()->visibleTo(auth()->user())->count();

        $this->setMessage(
            $before === $after
                ? "Rollback terbukti: jumlah baris tetap {$before}, tidak ada data tersimpan."
                : "Peringatan: jumlah baris berubah dari {$before} menjadi {$after}.",
            $before === $after ? 'success' : 'danger'
        );

        $this->loadRows();
    }

    public function render()
    {
        $totalQueries = count($this->queries);
        $totalTime = array_sum(array_column($this->queries, 'time'));

        return view('livewire.lab.database', [
            'totalQueries' => $totalQueries,
            'totalTime' => round($totalTime, 2),
        ]);
    }

    private function loadRows(): void
    {
        $this->rows = Farm::query()
            ->visibleTo(auth()->user())
            ->withCount(['ponds', 'devices'])
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'code', 'city', 'owner_id', 'created_at'])
            ->map(fn (Farm $farm) => [
                'id' => $farm->id,
                'name' => $farm->name,
                'code' => $farm->code,
                'city' => $farm->city ?? '—',
                'ponds' => $farm->ponds_count,
                'devices' => $farm->devices_count,
                'created_at' => $farm->created_at?->format('d/m/Y H:i'),
            ])
            ->all();
    }

    private function capture(callable $operation): void
    {
        $captured = [];

        DB::listen(function ($query) use (&$captured) {
            $captured[] = [
                'sql' => $this->interpolate($query->sql, $query->bindings),
                'time' => round((float) $query->time, 2),
            ];
        });

        $operation();

        $this->queries = $captured;
    }

    /**
     * Menampilkan SQL dengan binding agar mudah dibaca pada lab.
     *
     * @param  array<int, mixed>  $bindings
     */
    private function interpolate(string $sql, array $bindings): string
    {
        foreach ($bindings as $binding) {
            $value = is_numeric($binding) ? $binding : "'".str_replace("'", "''", (string) $binding)."'";
            $sql = preg_replace('/\?/', (string) $value, $sql, 1);
        }

        return $sql;
    }

    private function setMessage(string $message, string $tone): void
    {
        $this->message = $message;
        $this->messageTone = $tone;
    }
}
