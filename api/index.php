<?php

// Pindah ke root Laravel
chdir(__DIR__ . '/../');

// Autoload Composer
require 'vendor/autoload.php';

// Bootstrap Laravel Application (returns Illuminate\Foundation\Application)
$app = require 'bootstrap/app.php';

// Buat instance Kernel secara eksplisit
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Tangkap request masuk
$request = Illuminate\Http\Request::capture();

// Proses request
$response = $kernel->handle($request);

// Kirim response ke browser
$response->send();

// Selesaikan proses request
$kernel->terminate($request, $response);
