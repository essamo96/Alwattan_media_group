<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Member extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $table = 'members';

    protected $fillable = [
        'name', 'email', 'phone', 'username', 'password',
        'membership_status', 'approved_by', 'approved_at',
        'rejection_reason', 'must_change_password', 'notes',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'approved_at' => 'datetime',
        'must_change_password' => 'boolean',
    ];

    public const STATUSES = ['pending', 'approved', 'rejected'];

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function favorites()
    {
        return $this->hasMany(MediaFavorite::class);
    }

    public function saves()
    {
        return $this->hasMany(MediaSave::class);
    }

    public function comments()
    {
        return $this->hasMany(MediaComment::class);
    }

    public function purchaseRequests()
    {
        return $this->hasMany(MediaPurchaseRequest::class);
    }

    public function isApproved(): bool
    {
        return $this->membership_status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->membership_status === 'pending';
    }

    public static function generateUniqueUsername(string $name): string
    {
        $base = Str::slug(Str::before($name, ' ')) ?: 'member';
        $base = Str::limit($base, 40, '');
        $candidate = $base . random_int(100, 999);
        $i = 0;
        while (static::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = $base . random_int(1000, 9999);
            if (++$i > 20) {
                $candidate = 'm' . Str::lower(Str::random(8));
                break;
            }
        }
        return $candidate;
    }

    public function getSearch($q = null, $status = null)
    {
        return $this->newQuery()
            ->when($q, function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', '%' . $q . '%')
                        ->orWhere('email', 'like', '%' . $q . '%')
                        ->orWhere('phone', 'like', '%' . $q . '%')
                        ->orWhere('username', 'like', '%' . $q . '%');
                });
            })
            ->when($status, fn ($query) => $query->where('membership_status', $status))
            ->orderByDesc('id')
            ->get();
    }

    public static function pendingCount(): int
    {
        return static::where('membership_status', 'pending')->count();
    }
}
