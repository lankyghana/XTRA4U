<?php

namespace App\Models;

use App\Models\Cms\Concerns\StampsActor;
use App\Support\YouTubeUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * An admin-managed YouTube tutorial shown in the vendor Learning Center.
 *
 * youtube_video_id, published_at, created_by and updated_by are deliberately NOT mass-assignable: the video ID is
 * derived server-side from the submitted URL (see App\Support\YouTubeUrl) and the rest from the session.
 */
class VendorTutorial extends Model
{
    use HasFactory;
    use SoftDeletes;
    use StampsActor;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const CATEGORIES = [
        'Getting Started',
        'Orders & Fulfillment',
        'Products & Pricing',
        'Wallet & Withdrawals',
        'Marketplace & Affiliates',
        'Result Checkers & Utility Bills',
        'USSD Subscription',
        'Developer API',
        'Account & Settings',
        'Other',
    ];

    protected $fillable = [
        'title', 'description', 'youtube_url', 'category', 'duration', 'is_featured', 'status', 'display_order',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'display_order' => 'integer',
        'published_at' => 'datetime',
    ];

    /** Published and not soft-deleted. Every vendor-facing query starts here. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), self::STATUS_PUBLISHED)
            ->whereNull($query->qualifyColumn('deleted_at'));
    }

    /** Featured first, then admin-chosen order, then newest, then id (stable tie-break). */
    public function scopeDisplayOrder(Builder $query): Builder
    {
        return $query->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /** Case-insensitive title search; LIKE wildcards in the input are matched literally. */
    public function scopeSearchTitle(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $escaped = addcslashes(mb_substr($term, 0, 100), '\\%_');

        return $query->where('title', 'like', '%'.$escaped.'%');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return YouTubeUrl::embedUrl((string) $this->youtube_video_id);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return YouTubeUrl::thumbnailUrl((string) $this->youtube_video_id);
    }

    /** Canonical YouTube link rebuilt from the ID (never the stored free-form URL). */
    public function getWatchUrlAttribute(): ?string
    {
        return YouTubeUrl::watchUrl((string) $this->youtube_video_id);
    }

    /**
     * Up to $limit published tutorials for the vendor dashboard card (featured and recent first).
     * Never throws: a dashboard must not break because this optional section could not load
     * (for example when code is deployed a moment before the migration has run).
     *
     * @return Collection<int, static>
     */
    public static function dashboardPicks(int $limit = 3): Collection
    {
        try {
            return static::query()->published()->displayOrder()->limit($limit)->get();
        } catch (\Throwable $e) {
            report($e);

            return new Collection;
        }
    }
}
