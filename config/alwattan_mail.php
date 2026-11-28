<?php

/**
 * Brand and footer defaults for portal emails.
 * Active rows in the socials table take precedence over these placeholders.
 */
return [

    'logo' => 'assets/front/images/mediagrope.png',

    'logo_width' => 72,

    'logo_height' => 58,

    /*
    | Used only when no active social profile is stored in the database.
    | Set MAIL_SOCIAL_* in the environment to publish real profile URLs.
    */
    'social_placeholders' => [
        ['network' => 'facebook', 'label' => 'Facebook', 'url' => env('MAIL_SOCIAL_FACEBOOK', '')],
        ['network' => 'x', 'label' => 'X', 'url' => env('MAIL_SOCIAL_X', '')],
        ['network' => 'instagram', 'label' => 'Instagram', 'url' => env('MAIL_SOCIAL_INSTAGRAM', '')],
        ['network' => 'youtube', 'label' => 'YouTube', 'url' => env('MAIL_SOCIAL_YOUTUBE', '')],
        ['network' => 'telegram', 'label' => 'Telegram', 'url' => env('MAIL_SOCIAL_TELEGRAM', '')],
        ['network' => 'whatsapp', 'label' => 'WhatsApp', 'url' => env('MAIL_SOCIAL_WHATSAPP', '')],
    ],

    'privacy_url' => env('MAIL_PRIVACY_URL', ''),

];
