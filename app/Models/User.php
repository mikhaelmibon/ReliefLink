<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['organization_name', 'email', 'password', 'role', 'phone_number', 'account_status', 'verification_document'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    public function aidRequests(): HasMany
    {
        return $this->hasMany(AidRequest::class, 'requester_id', 'user_id');
    }

    public function commitments(): HasMany
    {
        return $this->hasMany(Commitment::class, 'provider_id', 'user_id');
    }

    public function isRequester(): bool
    {
        return $this->role === 'requester';
    }

    public function isProvider(): bool
    {
        return $this->role === 'provider';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isVerified(): bool
    {
        return $this->account_status === 'VERIFIED';
    }

    public function isSuspended(): bool
    {
        return $this->account_status === 'SUSPENDED';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
