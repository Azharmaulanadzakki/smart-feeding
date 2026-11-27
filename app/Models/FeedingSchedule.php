<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\FeedingScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeedingSchedule extends Model
{
    /** @use HasFactory<FeedingScheduleFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Label hari untuk tampilan (ISO-8601: 1 = Senin ... 7 = Minggu).
     */
    public const DAY_LABELS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $fillable = [
        'pond_id',
        'created_by',
        'label',
        'feed_time',
        'amount_grams',
        'days',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'is_active' => 'boolean',
            'amount_grams' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Pond, $this>
     */
    public function pond(): BelongsTo
    {
        return $this->belongsTo(Pond::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ScheduleRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ScheduleRevision::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Jadwal yang berlaku pada hari tertentu (1-7).
     */
    public function scopeForDay(Builder $query, int $isoWeekday): void
    {
        $query->whereJsonContains('days', $isoWeekday);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isPeternak()) {
            $query->whereHas('pond.farm', fn (Builder $farm) => $farm->where('owner_id', $user->id));

            return;
        }

        $query->whereHas('pond.devices', fn (Builder $device) => $device->where('technician_id', $user->id));
    }

    public function runsOn(CarbonInterface $date): bool
    {
        return in_array($date->isoWeekday(), $this->days ?? [], true);
    }

    /**
     * Waktu eksekusi berikutnya untuk jadwal ini.
     */
    public function nextRunAt(?CarbonInterface $from = null): ?CarbonInterface
    {
        $from = $from ? $from->copy() : now();

        for ($offset = 0; $offset <= 7; $offset++) {
            $candidateDate = $from->copy()->addDays($offset);

            if (! $this->runsOn($candidateDate)) {
                continue;
            }

            $candidate = $candidateDate->copy()->setTimeFromTimeString($this->feed_time);

            if ($candidate->greaterThan($from)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function dayLabels(): array
    {
        $days = $this->days ?? [];

        return array_values(array_map(
            fn (int $day) => self::DAY_LABELS[$day] ?? (string) $day,
            $days
        ));
    }

    /**
     * Ringkasan hari yang ringkas untuk tabel.
     */
    public function daySummary(): string
    {
        $days = $this->days ?? [];
        sort($days);

        return match ($days) {
            [1, 2, 3, 4, 5, 6, 7] => 'Setiap hari',
            [1, 2, 3, 4, 5] => 'Senin – Jumat',
            [6, 7] => 'Akhir pekan',
            default => implode(', ', $this->dayLabels()),
        };
    }
}
