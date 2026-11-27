<?php

namespace Database\Seeders;

use App\Enums\DeviceStatus;
use App\Enums\FeedCommandStatus;
use App\Enums\FeedingStatus;
use App\Enums\FeedSource;
use App\Enums\GraphNodeType;
use App\Enums\PondStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Farm;
use App\Models\FarmArea;
use App\Models\FeedCommand;
use App\Models\FeedingLog;
use App\Models\FeedingSchedule;
use App\Models\GraphEdge;
use App\Models\GraphNode;
use App\Models\Pond;
use App\Models\User;
use App\Notifications\FeedingFailedNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Entrypoint produksi menjalankan seeder pada setiap boot.
        // Guard ini membuat seeder idempoten: tidak menggandakan data demo
        // setelah redeploy atau restart, dan tidak menimpa data pengguna.
        if (User::query()->exists()) {
            $this->command?->info('Seeder dilewati: data pengguna sudah ada.');

            return;
        }

        $admin = User::create([
            'name' => 'Admin Smart Feeding',
            'email' => 'admin@smartfeeding.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'phone' => '081100000001',
            'is_active' => true,
        ]);

        $budi = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@smartfeeding.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Peternak,
            'phone' => '081100000002',
            'is_active' => true,
        ]);

        $siti = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@smartfeeding.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Peternak,
            'phone' => '081100000003',
            'is_active' => true,
        ]);

        $joko = User::create([
            'name' => 'Joko Susilo',
            'email' => 'joko@smartfeeding.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Peternak,
            'phone' => '081100000004',
            'is_active' => true,
        ]);

        $agus = User::create([
            'name' => 'Agus Prasetyo',
            'email' => 'agus@smartfeeding.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Teknisi,
            'phone' => '081100000005',
            'is_active' => true,
        ]);

        $rina = User::create([
            'name' => 'Rina Wati',
            'email' => 'rina@smartfeeding.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Teknisi,
            'phone' => '081100000006',
            'is_active' => true,
        ]);

        $farms = [
            $this->createFarm($budi, 'Lele Sumber Rejeki', 'Sidoarjo', -7.4478, 112.7183, 3),
            $this->createFarm($budi, 'Lele Mitra Jaya', 'Gresik', -7.1560, 112.6550, 2),
            $this->createFarm($siti, 'Lele Berkah Mandiri', 'Mojokerto', -7.4705, 112.4338, 3),
            $this->createFarm($siti, 'Lele Tani Makmur', 'Pasuruan', -7.6469, 112.9075, 2),
            $this->createFarm($joko, 'Lele Sejahtera Abadi', 'Lamongan', -7.1184, 112.4159, 2),
        ];

        $technicians = [$agus->id, $rina->id];
        $scheduleTemplates = [
            ['label' => 'Pakan pagi', 'time' => '07:00:00', 'amount' => 500],
            ['label' => 'Pakan siang', 'time' => '12:00:00', 'amount' => 450],
            ['label' => 'Pakan sore', 'time' => '17:00:00', 'amount' => 600],
        ];

        $allPonds = collect();
        $scheduleIndex = 0;

        foreach ($farms as $farm) {
            foreach ($farm->ponds as $pond) {
                $device = Device::create([
                    'pond_id' => $pond->id,
                    'technician_id' => $technicians[$pond->id % count($technicians)],
                    'device_code' => 'ESP32-'.Str::upper(Str::random(6)),
                    'name' => 'Feeder '.$pond->name,
                    'model' => 'ESP32-Sim',
                    'firmware_version' => '1.0.'.($pond->id % 5),
                    'status' => $pond->id % 7 === 0 ? DeviceStatus::Maintenance : DeviceStatus::Online,
                    'is_simulation' => true,
                    'last_seen_at' => now()->subMinutes(($pond->id * 7) % 60),
                ]);

                $pond->setRelation('devices', collect([$device]));
                $pond->setRelation('farm', $farm);

                foreach ($scheduleTemplates as $templateIndex => $template) {
                    if ($templateIndex === 2 && $pond->id % 3 === 0) {
                        continue;
                    }

                    FeedingSchedule::create([
                        'pond_id' => $pond->id,
                        'created_by' => $farm->owner_id,
                        'label' => $template['label'],
                        'feed_time' => $template['time'],
                        'amount_grams' => $template['amount'] + (($pond->id % 4) * 25),
                        'days' => $scheduleIndex % 5 === 0 ? [1, 2, 3, 4, 5] : [1, 2, 3, 4, 5, 6, 7],
                        'is_active' => true,
                    ]);

                    $scheduleIndex++;
                }

                $allPonds->push($pond);
            }

            $this->createGraph($farm);
        }

        $this->seedFeedingLogs($allPonds, $budi);
        $this->seedFeedCommands($farms[0], $budi, $rina);
        $this->seedScheduleRevisions($farms[0], $budi);

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'system.seeded',
            'description' => 'Data demo Smart Feeding berhasil dimuat.',
            'ip_address' => '127.0.0.1',
        ]);

        $this->command->info(sprintf(
            'Seeder selesai: %d pengguna, %d peternakan, %d kolam, %d riwayat pakan.',
            User::count(),
            Farm::count(),
            Pond::count(),
            FeedingLog::count()
        ));
    }

    private function createFarm(User $owner, string $name, string $city, float $lat, float $lng, int $pondCount): Farm
    {
        $farm = Farm::create([
            'owner_id' => $owner->id,
            'name' => $name,
            'address' => 'Jl. Raya Budidaya No. '.fake()->numberBetween(1, 90),
            'village' => 'Desa '.fake()->lastName(),
            'district' => 'Kecamatan '.fake()->lastName(),
            'city' => $city,
            'province' => 'Jawa Timur',
            'latitude' => $lat,
            'longitude' => $lng,
            'description' => 'Budidaya ikan lele dengan sistem pemberian pakan otomatis berbasis simulasi IoT.',
        ]);

        $areaA = FarmArea::create(['farm_id' => $farm->id, 'name' => 'Area A']);
        $areaB = FarmArea::create(['farm_id' => $farm->id, 'name' => 'Area B']);

        $areas = [$areaA->id, $areaB->id];

        for ($index = 1; $index <= $pondCount; $index++) {
            $capacity = 4000 + ($index * 1500);

            Pond::create([
                'farm_id' => $farm->id,
                'farm_area_id' => $areas[$index % 2],
                'name' => 'Kolam '.chr(64 + $index),
                'fish_count' => (int) ($capacity * fake()->randomFloat(2, 0.6, 0.95)),
                'capacity' => $capacity,
                'location_note' => 'Blok '.chr(64 + $index).', dekat saluran irigasi',
                'status' => $index === $pondCount && $farm->id % 4 === 0 ? PondStatus::Maintenance : PondStatus::Active,
            ]);
        }

        $farm->load('ponds');

        return $farm;
    }

    private function createGraph(Farm $farm): void
    {
        $warehouse = GraphNode::create([
            'farm_id' => $farm->id,
            'name' => 'Gudang Pakan '.$farm->city,
            'type' => GraphNodeType::Warehouse,
            'latitude' => $farm->latitude,
            'longitude' => $farm->longitude,
        ]);

        $center = GraphNode::create([
            'farm_id' => $farm->id,
            'name' => $farm->name,
            'type' => GraphNodeType::Farm,
            'latitude' => $farm->latitude,
            'longitude' => $farm->longitude,
        ]);

        GraphEdge::create([
            'from_node_id' => $warehouse->id,
            'to_node_id' => $center->id,
            'distance_km' => 0.5,
        ]);

        $previous = $center;

        foreach ($farm->ponds as $index => $pond) {
            $node = GraphNode::create([
                'farm_id' => $farm->id,
                'name' => $pond->name,
                'type' => GraphNodeType::Pond,
                'latitude' => $farm->latitude,
                'longitude' => $farm->longitude,
            ]);

            GraphEdge::create([
                'from_node_id' => $previous->id,
                'to_node_id' => $node->id,
                'distance_km' => round(0.2 + ($index * 0.15), 2),
            ]);

            $previous = $node;
        }
    }

    /**
     * @param  Collection<int, Pond>  $ponds
     */
    private function seedFeedingLogs(Collection $ponds, User $fallbackOwner): void
    {
        $rows = [];
        $now = now();

        foreach ($ponds as $pond) {
            $device = $pond->devices->first();
            $schedules = FeedingSchedule::query()->where('pond_id', $pond->id)->get();

            foreach ($schedules as $schedule) {
                for ($daysAgo = 45; $daysAgo >= 0; $daysAgo--) {
                    $date = today()->subDays($daysAgo);

                    if (! in_array($date->isoWeekday(), $schedule->days ?? [], true)) {
                        continue;
                    }

                    $fedAt = Carbon::parse($date->toDateString().' '.$schedule->feed_time);

                    if ($fedAt->greaterThan($now)) {
                        continue;
                    }

                    $successful = fake()->randomFloat(2, 0, 1) > 0.06;
                    $manual = fake()->randomFloat(2, 0, 1) < 0.08;
                    $amount = (float) $schedule->amount_grams * fake()->randomFloat(2, 0.95, 1.05);

                    $rows[] = [
                        'pond_id' => $pond->id,
                        'device_id' => $device?->id,
                        'feeding_schedule_id' => $schedule->id,
                        'feed_command_id' => null,
                        'recorded_by' => $manual ? ($pond->farm?->owner_id ?? $fallbackOwner->id) : null,
                        'source' => $manual ? FeedSource::Manual->value : FeedSource::Schedule->value,
                        'amount_grams' => round($amount, 2),
                        'status' => $successful ? FeedingStatus::Success->value : FeedingStatus::Failed->value,
                        'fed_at' => $fedAt->copy()->addSeconds(random_int(0, 120)),
                        'notes' => $successful
                            ? 'Simulasi berhasil: pakan diproses oleh perangkat simulasi.'
                            : 'Simulasi gagal: motor dispenser tidak merespons dalam batas waktu.',
                        'created_at' => $fedAt,
                        'updated_at' => $fedAt,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('feeding_logs')->insert($chunk);
        }
    }

    private function seedFeedCommands(Farm $farm, User $owner, User $technician): void
    {
        $ponds = $farm->ponds()->with('devices')->get();

        foreach ($ponds->take(3) as $index => $pond) {
            $device = $pond->devices->first();

            if ($device === null) {
                continue;
            }

            FeedCommand::create([
                'device_id' => $device->id,
                'pond_id' => $pond->id,
                'requested_by' => $owner->id,
                'source' => FeedSource::Manual,
                'amount_grams' => 300 + ($index * 100),
                'status' => FeedCommandStatus::Pending,
                'queued_at' => now()->subMinutes(10 - $index),
                'dedupe_key' => 'seed-pending-'.$pond->id,
            ]);
        }

        $failedPond = $ponds->first();
        $failedDevice = $failedPond?->devices->first();

        if ($failedPond === null || $failedDevice === null) {
            return;
        }

        $failedCommand = FeedCommand::create([
            'device_id' => $failedDevice->id,
            'pond_id' => $failedPond->id,
            'requested_by' => $technician->id,
            'source' => FeedSource::Manual,
            'amount_grams' => 250,
            'status' => FeedCommandStatus::Failed,
            'error_message' => 'Simulasi gagal: motor dispenser tidak merespons dalam batas waktu.',
            'queued_at' => now()->subHours(2),
            'processed_at' => now()->subHours(2)->addMinute(),
            'dedupe_key' => 'seed-failed-'.$failedPond->id,
        ]);

        FeedingLog::create([
            'pond_id' => $failedPond->id,
            'device_id' => $failedDevice->id,
            'feed_command_id' => $failedCommand->id,
            'recorded_by' => $technician->id,
            'source' => FeedSource::Manual,
            'amount_grams' => 250,
            'status' => FeedingStatus::Failed,
            'fed_at' => now()->subHours(2)->addMinute(),
            'notes' => $failedCommand->error_message,
        ]);

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => FeedingFailedNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
            'data' => json_encode([
                'title' => 'Pemberian pakan gagal',
                'message' => 'Perintah 250 gram untuk kolam '.$failedPond->name.' gagal diproses.',
                'command_id' => $failedCommand->id,
                'url' => '/history',
            ]),
            'read_at' => null,
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);
    }

    private function seedScheduleRevisions(Farm $farm, User $user): void
    {
        $schedule = FeedingSchedule::query()
            ->where('pond_id', $farm->ponds->first()?->id)
            ->orderBy('feed_time')
            ->first();

        if ($schedule === null) {
            return;
        }

        $created = [
            'label' => $schedule->label,
            'feed_time' => (string) $schedule->feed_time,
            'amount_grams' => (float) $schedule->amount_grams,
            'days' => $schedule->days,
            'is_active' => true,
        ];

        DB::table('schedule_revisions')->insert([
            [
                'feeding_schedule_id' => $schedule->id,
                'changed_by' => $user->id,
                'action' => 'created',
                'before_state' => null,
                'after_state' => json_encode($created),
                'created_at' => now()->subDays(6),
            ],
            [
                'feeding_schedule_id' => $schedule->id,
                'changed_by' => $user->id,
                'action' => 'updated',
                'before_state' => json_encode($created),
                'after_state' => json_encode([...$created, 'amount_grams' => (float) $schedule->amount_grams + 100]),
                'created_at' => now()->subDays(3),
            ],
            [
                'feeding_schedule_id' => $schedule->id,
                'changed_by' => $user->id,
                'action' => 'updated',
                'before_state' => json_encode([...$created, 'amount_grams' => (float) $schedule->amount_grams + 100]),
                'after_state' => json_encode($created),
                'created_at' => now()->subDay(),
            ],
        ]);
    }
}
