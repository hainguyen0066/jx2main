<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dự phòng khi IPN VNPay không tới — cần cron trên server:
//   * * * * * cd /path/to/volam-laravel && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('vnpay:reconcile-pending')->everyThirtyMinutes()->withoutOverlapping();
