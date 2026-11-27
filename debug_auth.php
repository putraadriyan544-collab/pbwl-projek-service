<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$roles = [
    'owner@service.test' => 'Admin (Owner)',
    'senior@service.test' => 'Teknisi (Senior)',
    'pelanggan@service.test' => 'Pelanggan',
];

foreach ($roles as $username => $role) {
    $res = Illuminate\Support\Facades\Auth::attempt(['username' => $username, 'password' => 'password']);
    echo "Login {$role} ({$username}): " . ($res ? 'BERHASIL' : 'GAGAL') . PHP_EOL;
}

