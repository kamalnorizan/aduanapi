<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable, SoftDeletes;

    /**
     * Get the columns that should receive a generated UUID. The primary key stays an auto-incrementing integer.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Get the route key for the model, so URLs never expose the primary key.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Get the complaints submitted by the user.
     *
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /**
     * Get the complaint responses written by the user.
     *
     * @return HasMany<ComplaintResponse, $this>
     */
    public function complaintResponses(): HasMany
    {
        return $this->hasMany(ComplaintResponse::class);
    }

    /**
     * Determine if the user is the only admin who is not soft deleted.
     */
    public function isLastActiveAdmin(): bool
    {
        return $this->role === UserRole::Admin->value
            && ! $this->trashed()
            && static::query()
                ->where('role', UserRole::Admin)
                ->whereKeyNot($this->getKey())
                ->doesntExist();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
