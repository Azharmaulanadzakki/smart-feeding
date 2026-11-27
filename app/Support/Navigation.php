<?php

namespace App\Support;

use App\Models\User;

/**
 * Definisi navigasi sidebar di satu tempat agar konsisten dan mudah diubah.
 */
final class Navigation
{
    /**
     * @return array<int, array{label: string, items: array<int, array<string, mixed>>}>
     */
    public static function groups(?User $user = null): array
    {
        $groups = [
            [
                'label' => 'Utama',
                'items' => [
                    ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
                ],
            ],
            [
                'label' => 'Operasional',
                'items' => [
                    ['route' => 'farms.index', 'label' => 'Peternakan', 'icon' => 'warehouse'],
                    ['route' => 'ponds.index', 'label' => 'Kolam', 'icon' => 'waves'],
                    ['route' => 'devices.index', 'label' => 'Perangkat', 'icon' => 'cpu'],
                    ['route' => 'schedules.index', 'label' => 'Jadwal Pakan', 'icon' => 'calendar-clock'],
                ],
            ],
            [
                'label' => 'Monitoring',
                'items' => [
                    ['route' => 'simulation.index', 'label' => 'Simulasi Pakan', 'icon' => 'play'],
                    ['route' => 'history.index', 'label' => 'Riwayat Pakan', 'icon' => 'history'],
                    ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => 'chart-column'],
                ],
            ],
            [
                'label' => 'Laboratorium',
                'items' => [
                    ['route' => 'lab.index', 'label' => 'Data Structure Lab', 'icon' => 'flask-conical'],
                ],
            ],
        ];

        if ($user?->isAdmin()) {
            $groups[] = [
                'label' => 'Administrasi',
                'items' => [
                    ['route' => 'users.index', 'label' => 'Pengguna', 'icon' => 'users'],
                    ['route' => 'activity.index', 'label' => 'Log Aktivitas', 'icon' => 'activity'],
                ],
            ];
        }

        return $groups;
    }

    public static function isActive(string $routeName): bool
    {
        // Menu induk tetap aktif pada halaman detail/create/edit.
        $base = explode('.', $routeName)[0];

        return request()->routeIs($routeName) || request()->routeIs($base.'.*');
    }
}
