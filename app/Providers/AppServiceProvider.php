<?php

namespace App\Providers;

use App\Mail\EmlTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Mailer "eml" (mode simulasi): simpan email sebagai berkas .eml di storage/app/mail.
        Mail::extend('eml', fn (array $config) => new EmlTransport($config['path'] ?? storage_path('app/mail')));
    }
}
