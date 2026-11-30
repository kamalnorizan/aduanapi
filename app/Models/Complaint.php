<?php

namespace App\Models;

use Database\Factories\ComplaintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;

#[Fillable(['user_id', 'category_id', 'title', 'description', 'location', 'status'])]
class Complaint extends Model
{
    /** @use HasFactory<ComplaintFactory> */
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
     * Get the user who submitted the complaint.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the category the complaint is filed under.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the responses to the complaint.
     *
     * @return HasMany<ComplaintResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(ComplaintResponse::class);
    }

    /**
     * Get the images attached to the complaint.
     *
     * @return HasMany<ComplaintImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ComplaintImage::class);
    }

    /**
     * Store uploaded images on the private disk and attach them to the complaint.
     *
     * @param  array<int, UploadedFile>  $images
     */
    public function attachImages(array $images): void
    {
        foreach ($images as $image) {
            $this->images()->create([
                'image_path' => $image->store("complaints/{$this->id}", ComplaintImage::Disk),
            ]);
        }
    }
}
