<?php

// File: api/index.php untuk Laravel 12

use Illuminate\Contracts\Http\Kernel;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php'; // ini sudah di-boot (bukan `$app` mentah)

// Ambil kernel dari $app
$kernel = $app->make(Kernel::class);

// Tangkap request
$request = Illuminate\Http\Request::capture();

// Kirim response
$response = $kernel->handle($request);

$response->send();

$kernel->terminate($request, $response);
