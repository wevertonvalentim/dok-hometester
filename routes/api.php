<?php

declare(strict_types=1);

use App\Http\Controllers\VehicleDebtController;
use Illuminate\Support\Facades\Route;

Route::post('/veiculos/debitos', VehicleDebtController::class);
