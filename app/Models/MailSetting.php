<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class MailSetting extends Model
{
    protected $table = 'mail_settings';

    protected $fillable = [
        'host', 'port', 'username', 'password', 'encryption',
        'from_address', 'from_name', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'port' => 'integer',
    ];

    public function setPasswordAttribute($value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        // Avoid double-encrypting if already ciphertext
        try {
            Crypt::decryptString($value);
            $this->attributes['password'] = $value;
        } catch (\Throwable $e) {
            $this->attributes['password'] = Crypt::encryptString($value);
        }
    }

    public function getDecryptedPasswordAttribute(): ?string
    {
        if (empty($this->attributes['password'] ?? null)) {
            return null;
        }
        try {
            return Crypt::decryptString($this->attributes['password']);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->orderBy('id')->first();
    }
}
