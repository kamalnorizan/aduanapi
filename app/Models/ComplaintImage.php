<?php

namespace App\Models;

use Database\Factories\ComplaintImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['complaint_id', 'image_path'])]
class ComplaintImage extends Model
{
    /** @use HasFactory<ComplaintImageFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The private disk that holds complaint images. Its files are never publicly reachable.
     */
    public const string Disk = 'local';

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
     * Get the complaint the image is attached to.
     *
     * @return BelongsTo<Complaint, $this>
     */
    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
