<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\Searchable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, Searchable;

    /** @var array<int, string> */
    protected array $searchable = ['name', 'email'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Farm, $this>
     */
    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, 'owner_id');
    }

    /**
     * Perangkat yang ditugaskan kepada teknisi.
     *
     * @return HasMany<Device, $this>
     */
    public function assignedDevices(): HasMany
    {
        return $this->hasMany(Device::class, 'technician_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPeternak(): bool
    {
        return $this->role === UserRole::Peternak;
    }

    public function isTeknisi(): bool
    {
        return $this->role === UserRole::Teknisi;
    }

    public function canManageOperationalData(): bool
    {
        return in_array($this->role, UserRole::operational(), true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        $initials = collect($parts)
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'SF';
    }
}
