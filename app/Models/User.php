<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;



class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    
    public function posts(): HasMany
    {
        return $this->hasMany(OneToManyPost::class);
    }

    /** Many-to-many: users and roles are connected through the role_user pivot table. */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(ManyToManyRole::class, 'role_user', 'user_id', 'role_id')
            ->withTimestamps();
    }

   
    public function hasRole(string $role): bool
    {
        return $this->roles()->where('name', $role)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    public function isGuest(): bool
    {
        return $this->hasRole('Guest');
    }
}