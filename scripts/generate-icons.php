<?php

/**
 * Generator komponen ikon Lucide.
 *
 * Membaca SVG asli dari paket `lucide-static` lalu menuliskan isi path-nya
 * ke App\Support\LucideIcons. Dengan cara ini ikon dirender server-side
 * sebagai inline SVG: tanpa CDN, tanpa JavaScript, dan tetap konsisten.
 *
 * Jalankan ulang bila menambah ikon:
 *   php scripts/generate-icons.php
 */
$icons = [
    'activity', 'arrow-left', 'arrow-right', 'bell', 'boxes', 'calendar', 'calendar-clock',
    'chart-column', 'check', 'chevron-down', 'chevron-left', 'chevron-right', 'circle-check',
    'circle-x', 'clock', 'code', 'copy', 'cpu', 'database', 'download', 'droplets', 'eye',
    'eye-off', 'filter', 'fish', 'flask-conical', 'gauge', 'git-branch', 'history', 'info',
    'layers', 'layout-dashboard', 'link', 'list', 'loader-circle', 'lock', 'log-out', 'mail',
    'map-pin', 'menu', 'network', 'panel-left-close', 'panel-left-open', 'pencil', 'play',
    'plus', 'refresh-cw', 'search', 'settings', 'table', 'timer', 'trash-2', 'trending-up',
    'triangle-alert', 'undo-2', 'user', 'users', 'warehouse', 'waves', 'wifi', 'wifi-off',
    'wrench', 'x', 'zap',
];

$sourceDir = __DIR__.'/../node_modules/lucide-static/icons';
$output = __DIR__.'/../app/Support/LucideIcons.php';

$paths = [];
$missing = [];

foreach ($icons as $name) {
    $file = $sourceDir.'/'.$name.'.svg';

    if (! is_file($file)) {
        $missing[] = $name;

        continue;
    }

    $svg = file_get_contents($file);
    $inner = preg_replace('#^.*?<svg[^>]*>#s', '', $svg);
    $inner = str_replace('</svg>', '', (string) $inner);
    $inner = preg_replace('/\s+/', ' ', (string) $inner);
    $inner = trim((string) $inner);

    $paths[$name] = $inner;
}

ksort($paths);

$lines = [];
$lines[] = '<?php';
$lines[] = '';
$lines[] = 'namespace App\Support;';
$lines[] = '';
$lines[] = '/**';
$lines[] = ' * Isi SVG ikon Lucide (https://lucide.dev), di-generate oleh scripts/generate-icons.php.';
$lines[] = ' * Jangan mengedit manual: tambahkan nama ikon pada script lalu jalankan ulang.';
$lines[] = ' */';
$lines[] = 'final class LucideIcons';
$lines[] = '{';
$lines[] = '    /** @var array<string, string> */';
$lines[] = '    public const PATHS = [';

foreach ($paths as $name => $inner) {
    $lines[] = sprintf("        '%s' => '%s',", $name, str_replace("'", "\\'", $inner));
}

$lines[] = '    ];';
$lines[] = '}';
$lines[] = '';

file_put_contents($output, implode(PHP_EOL, $lines));

printf("Ikon tertulis: %d\n", count($paths));

if ($missing !== []) {
    printf("Tidak ditemukan: %s\n", implode(', ', $missing));
}
