<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'avatar', 'provider', 'provider_id', 'username', 'status', 'location', 'phone', 'bio', 'notification_preferences'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'pending_email_token'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * Forces Spatie's native middleware to always evaluate against
     * your seeded 'web' database records during Sanctum requests.
     */
    protected string $guard_name = 'web';

    protected function getDefaultGuardName(): string
    {
        return $this->guard_name;
    }

    protected $appends = ['role', 'permission_list', 'two_factor_enabled'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_locked_until' => 'datetime',
            'pending_email_expires_at' => 'datetime',
            'notification_preferences' => 'array',
        ];
    }

    public function getRoleAttribute(): string
    {
        return $this->roles->pluck('name')->first() ?? 'customer';
    }

    public function getPermissionListAttribute(): array
    {
        return $this->getAllPermissions()->pluck('name')->toArray();
    }

    public function getTwoFactorEnabledAttribute(): bool
    {
        return !is_null($this->two_factor_confirmed_at) && !empty($this->two_factor_secret);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function supportConversations()
    {
        return $this->hasMany(SupportConversation::class);
    }
}
