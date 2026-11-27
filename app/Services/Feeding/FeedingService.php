<?php

namespace App\Services\Feeding;

use App\DataStructures\Queue;
use App\Enums\DeviceStatus;
use App\Enums\FeedCommandStatus;
use App\Enums\FeedingStatus;
use App\Enums\FeedSource;
use App\Exceptions\FeedingException;
use App\Models\Device;
use App\Models\FeedCommand;
use App\Models\FeedingLog;
use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Models\User;
use App\Notifications\FeedingFailedNotification;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu masuk untuk membuat dan mengeksekusi perintah pakan.
 *
 * Alur: queue (pending) -> process (processing) -> log (success/failed).
 * Antrean diproses FIFO menggunakan struktur data Queue native PHP.
 */
class FeedingService
{
    public function __construct(
        private readonly FeedingDeviceManager $devices,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * Memasukkan perintah manual ke antrean.
     * Dedupe key mencegah perintah ganda akibat double click dalam satu menit.
     */
    public function queueManual(Pond $pond, float $amountGrams, User $user): FeedCommand
    {
        if ($amountGrams <= 0) {
            throw FeedingException::invalidAmount();
        }

        $device = $this->resolveDevice($pond);

        $dedupeKey = sprintf(
            'manual:%d:%d:%s:%s',
            $pond->id,
            $user->id,
            number_format($amountGrams, 2, '.', ''),
            now()->format('YmdHi')
        );

        $command = FeedCommand::firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'device_id' => $device->id,
                'pond_id' => $pond->id,
                'requested_by' => $user->id,
                'source' => FeedSource::Manual,
                'amount_grams' => $amountGrams,
                'status' => FeedCommandStatus::Pending,
                'queued_at' => now(),
            ]
        );

        if ($command->wasRecentlyCreated) {
            $this->activity->log(
                'feeding.queued',
                "Perintah manual {$amountGrams} gram untuk kolam {$pond->name} masuk antrean.",
                $command,
                ['pond_id' => $pond->id, 'amount_grams' => $amountGrams]
            );
        }

        return $command;
    }

    /**
     * Membuat perintah dari jadwal. Mengembalikan null jika jadwal
     * untuk hari ini sudah pernah dieksekusi (idempoten per hari).
     */
    public function queueFromSchedule(FeedingSchedule $schedule, ?User $user = null): ?FeedCommand
    {
        $pond = $schedule->pond;
        $device = $this->resolveDevice($pond);

        $dedupeKey = sprintf(
            'schedule:%d:%s:%s',
            $schedule->id,
            now()->toDateString(),
            $schedule->feed_time
        );

        $command = FeedCommand::firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'device_id' => $device->id,
                'pond_id' => $pond->id,
                'feeding_schedule_id' => $schedule->id,
                'requested_by' => $user?->id,
                'source' => FeedSource::Schedule,
                'amount_grams' => $schedule->amount_grams,
                'status' => FeedCommandStatus::Pending,
                'queued_at' => now(),
            ]
        );

        return $command->wasRecentlyCreated ? $command : null;
    }

    /**
     * Mengeksekusi satu perintah secara aman (idempoten).
     */
    public function process(FeedCommand $command): FeedingLog
    {
        return DB::transaction(function () use ($command) {
            /** @var FeedCommand $locked */
            $locked = FeedCommand::query()
                ->with(['device', 'pond.farm.owner'])
                ->lockForUpdate()
                ->findOrFail($command->getKey());

            if ($locked->status->isFinished()) {
                return $locked->log ?? $this->logFor($locked);
            }

            $locked->update([
                'status' => FeedCommandStatus::Processing,
                'processed_at' => null,
            ]);

            $result = $this->devices->for($locked->device)->dispatch($locked);

            $log = FeedingLog::create([
                'pond_id' => $locked->pond_id,
                'device_id' => $locked->device_id,
                'feeding_schedule_id' => $locked->feeding_schedule_id,
                'feed_command_id' => $locked->id,
                'recorded_by' => $locked->requested_by,
                'source' => $locked->source,
                'amount_grams' => $locked->amount_grams,
                'status' => $result->successful ? FeedingStatus::Success : FeedingStatus::Failed,
                'fed_at' => now(),
                'notes' => $result->message,
            ]);

            $locked->update([
                'status' => $result->successful ? FeedCommandStatus::Success : FeedCommandStatus::Failed,
                'error_message' => $result->successful ? null : $result->message,
                'processed_at' => now(),
            ]);

            $this->activity->log(
                'feeding.processed',
                $result->message,
                $locked,
                ['status' => $locked->status->value, 'simulated' => $result->simulated]
            );

            if (! $result->successful) {
                $locked->pond->farm->owner?->notify(new FeedingFailedNotification($locked));
            }

            return $log;
        });
    }

    /**
     * Memproses seluruh perintah pending secara FIFO.
     *
     * @return array{processed: int, success: int, failed: int}
     */
    public function processPending(?int $limit = null, ?User $user = null): array
    {
        $limit ??= (int) config('feeding.queue.batch_size');

        $pending = FeedCommand::query()
            ->pending()
            ->when($user, fn ($query) => $query->visibleTo($user))
            ->with(['device', 'pond'])
            ->orderBy('queued_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $queue = new Queue;

        foreach ($pending as $command) {
            $queue->enqueue($command);
        }

        $stats = ['processed' => 0, 'success' => 0, 'failed' => 0];

        while (! $queue->isEmpty()) {
            /** @var FeedCommand $command */
            $command = $queue->dequeue();
            $log = $this->process($command);

            $stats['processed']++;
            $log->status === FeedingStatus::Success
                ? $stats['success']++
                : $stats['failed']++;
        }

        return $stats;
    }

    private function resolveDevice(Pond $pond): Device
    {
        $device = $pond->devices()
            ->where('status', '!=', DeviceStatus::Maintenance)
            ->orderBy('id')
            ->first();

        if ($device === null) {
            throw FeedingException::pondWithoutDevice($pond->name);
        }

        return $device;
    }

    /**
     * Fallback bila log belum tersedia pada perintah yang sudah selesai.
     */
    private function logFor(FeedCommand $command): FeedingLog
    {
        return FeedingLog::firstOrCreate(
            ['feed_command_id' => $command->id],
            [
                'pond_id' => $command->pond_id,
                'device_id' => $command->device_id,
                'feeding_schedule_id' => $command->feeding_schedule_id,
                'recorded_by' => $command->requested_by,
                'source' => $command->source,
                'amount_grams' => $command->amount_grams,
                'status' => $command->status === FeedCommandStatus::Success
                    ? FeedingStatus::Success
                    : FeedingStatus::Failed,
                'fed_at' => $command->processed_at ?? now(),
                'notes' => $command->error_message,
            ]
        );
    }
}
