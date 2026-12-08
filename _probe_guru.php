<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$cols = \Illuminate\Support\Facades\Schema::getColumnListing('pengguna');
echo "KOLOM: " . implode(', ', $cols) . PHP_EOL . PHP_EOL;

$rows = \Illuminate\Support\Facades\DB::table('pengguna')->limit(10)->get();
foreach ($rows as $r) {
    $arr = (array) $r;
    echo ($arr['id'] ?? '?') . ' | ' . ($arr['nama'] ?? '?') . ' | role=' . ($arr['role'] ?? $arr['peran'] ?? 'N/A')
        . ' | ptk=' . ($arr['ptk_id'] ?? 'NULL') . PHP_EOL;
}
