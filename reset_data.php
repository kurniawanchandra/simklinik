<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;

echo "Memulai Refresh Database & Seeding Data Dummy dari 9 April 2026...\n";
Artisan::call('migrate:fresh', ['--force' => true]);
echo Artisan::output();

Artisan::call('db:seed', ['--force' => true]);
echo Artisan::output();

Artisan::call('db:seed', ['--class' => 'DummyDataSeeder', '--force' => true]);
echo Artisan::output();

echo "\n✓ Berhasil membuat data dummy dari 9 April 2026 dengan Neraca Seimbang & Cenderung Untung!\n";
