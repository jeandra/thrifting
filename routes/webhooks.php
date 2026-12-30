<?php

use App\Http\Controllers\Webhooks\MidtransNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/midtrans', MidtransNotificationController::class)->name('midtrans');
