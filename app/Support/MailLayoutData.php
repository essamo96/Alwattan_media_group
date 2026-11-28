<?php

namespace App\Support;

use App\Models\Settings;
use App\Models\Socials;
use Illuminate\Support\Facades\Schema;

class MailLayoutData
{
    /**
     * Active social profiles from the site, or configured placeholders.
     *
     * @return array<int, array{label:string,url:string,mark:string}>
     */
    public static function socialLinks(): array
    {
        $links = [];

        try {
            if (Schema::hasTable('socials')) {
                foreach ((new Socials())->getAllSocialActive() as $row) {
                    $url = trim((string) $row->link);
                    if ($url === '') {
                        continue;
                    }
                    $network = self::network((string) $row->name, (string) $row->icon, $url);
                    $links[] = [
                        'label' => self::label($network, (string) $row->name),
                        'url' => $url,
                        'mark' => self::mark($network),
                    ];
                }
            }
        } catch (\Throwable $e) {
            $links = [];
        }

        if ($links !== []) {
            return $links;
        }

        foreach (config('alwattan_mail.social_placeholders', []) as $item) {
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $network = (string) ($item['network'] ?? 'link');
            $links[] = [
                'label' => (string) ($item['label'] ?? self::label($network, $network)),
                'url' => $url,
                'mark' => self::mark($network),
            ];
        }

        return $links;
    }

    public static function contactEmail(): ?string
    {
        try {
            if (!Schema::hasTable('settings')) {
                return null;
            }
            $email = optional(Settings::query()->find(1))->contact_email;
            $email = trim((string) $email);

            return $email !== '' ? $email : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function privacyUrl(): string
    {
        $configured = trim((string) config('alwattan_mail.privacy_url', ''));

        return $configured !== '' ? $configured : url('/');
    }

    public static function logoSrc(?object $message = null): string
    {
        $relative = ltrim((string) config('alwattan_mail.logo', 'assets/front/images/mediagrope.png'), '/');
        $path = public_path($relative);

        if ($message && is_file($path) && method_exists($message, 'embed')) {
            return $message->embed($path);
        }

        return asset($relative);
    }

    private static function network(string $name, string $icon, string $url): string
    {
        $haystack = strtolower($name . ' ' . $icon . ' ' . $url);

        $map = [
            'facebook' => 'facebook',
            'instagram' => 'instagram',
            'youtube' => 'youtube',
            'youtu.be' => 'youtube',
            'linkedin' => 'linkedin',
            'whatsapp' => 'whatsapp',
            'wa.me' => 'whatsapp',
            'telegram' => 'telegram',
            't.me' => 'telegram',
            'twitter' => 'x',
            'x.com' => 'x',
        ];

        foreach ($map as $needle => $network) {
            if (str_contains($haystack, $needle)) {
                return $network;
            }
        }

        return 'link';
    }

    private static function label(string $network, string $fallback): string
    {
        $labels = [
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'youtube' => 'YouTube',
            'linkedin' => 'LinkedIn',
            'whatsapp' => 'WhatsApp',
            'telegram' => 'Telegram',
            'x' => 'X',
        ];

        if (isset($labels[$network])) {
            return $labels[$network];
        }

        $fallback = trim($fallback);

        return $fallback !== '' ? $fallback : 'Social';
    }

    private static function mark(string $network): string
    {
        return [
            'facebook' => 'f',
            'instagram' => 'Ig',
            'youtube' => 'Yt',
            'linkedin' => 'in',
            'whatsapp' => 'Wa',
            'telegram' => 'Tg',
            'x' => 'X',
        ][$network] ?? '•';
    }
}
