<?php

namespace App\Models;

use Database\Factories\ComplaintImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['complaint_id', 'image_path'])]
class ComplaintImage extends Model
{
    /** @use HasFactory<ComplaintImageFactory> */
    use HasFactory, SoftDeletes;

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
