<?php

namespace App\Models;

use Database\Factories\ComplaintResponseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['complaint_id', 'user_id', 'message'])]
class ComplaintResponse extends Model
{
    /** @use HasFactory<ComplaintResponseFactory> */
    use HasFactory, HasUuids, SoftDeletes;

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
     * Get the complaint the response belongs to.
     *
     * @return BelongsTo<Complaint, $this>
     */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    /**
     * Get the user who wrote the response.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
