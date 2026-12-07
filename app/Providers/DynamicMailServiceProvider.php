<?php

namespace App\Providers;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

/**
 * Applies active Gmail/SMTP settings from `mail_settings` at runtime.
 */
class DynamicMailServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        try {
            $settings = Cache::remember('mail_settings.active', 600, function () {
                if (!Schema::hasTable('mail_settings')) {
                    return false;
                }

                return MailSetting::active() ?: false;
            });
            if (!$settings instanceof MailSetting || empty($settings->username)) {
                return;
            }

            $password = $settings->decrypted_password;
            if ($password === null) {
                return;
            }

            Config::set('mail.driver', 'smtp');
            Config::set('mail.mailers.smtp.transport', 'smtp');
            Config::set('mail.mailers.smtp.host', $settings->host);
            Config::set('mail.mailers.smtp.port', $settings->port);
            Config::set('mail.mailers.smtp.encryption', $settings->encryption);
            Config::set('mail.mailers.smtp.username', $settings->username);
            Config::set('mail.mailers.smtp.password', $password);

            // Laravel 9 still reads legacy keys in many setups
            Config::set('mail.host', $settings->host);
            Config::set('mail.port', $settings->port);
            Config::set('mail.encryption', $settings->encryption);
            Config::set('mail.username', $settings->username);
            Config::set('mail.password', $password);

            if ($settings->from_address) {
                Config::set('mail.from.address', $settings->from_address);
                Config::set('mail.from.name', $settings->from_name ?: config('app.name'));
            }
        } catch (\Throwable $e) {
            // Never break boot if DB is unavailable
        }
    }

    public function register(): void
    {
        //
    }
}
