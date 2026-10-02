<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * Bài viết tin tức. Một bài thuộc nhiều danh mục (pivot category_post).
 * author_id không nằm trong Fillable — luôn gán từ auth()->id() trong controller.
 */
#[Fillable([
    'title', 'slug', 'excerpt', 'content', 'thumbnail',
    'status', 'is_pinned', 'is_featured', 'published_at',
    'meta_title', 'meta_description', 'meta_keywords',
])]
class Post extends Model
{
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** URL hiển thị thumbnail: CDN URL trực tiếp hoặc local storage. */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn () => $this->thumbnail
            ? (str_starts_with($this->thumbnail, 'http') ? $this->thumbnail : Storage::disk('public')->url($this->thumbnail))
            : null
        );
    }
	
	// fix hiển thị youtube bài viết
    /**
     * Render các thẻ <oembed> thành <iframe> video YouTube / Vimeo tương thích với trình duyệt.
     */
    public static function parseMediaEmbeds(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        $pattern = '/<figure[^>]*class=[\x22\x27][^\x22\x27]*media[^\x22\x27]*[\x22\x27][^>]*>\s*<oembed\s+url=[\x22\x27]([^\x22\x27]+)[\x22\x27][^>]*><\/oembed>\s*<\/figure>|<oembed\s+url=[\x22\x27]([^\x22\x27]+)[\x22\x27][^>]*>(?:<\/oembed>)?/i';

        return preg_replace_callback($pattern, function ($matches) {
            $url = !empty($matches[1]) ? $matches[1] : (!empty($matches[2]) ? $matches[2] : '');
            if (!$url) {
                return $matches[0];
            }

            // YouTube: hỗ trợ watch?v=, youtu.be/, shorts/, embed/, v/
            if (preg_match('/(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i', $url, $m)) {
                $videoId = $m[1];
                return '<div class="video-embed-wrapper">'
                    . '<iframe src="https://www.youtube.com/embed/' . htmlspecialchars($videoId, ENT_QUOTES, 'UTF-8') . '" '
                    . 'title="YouTube video player" '
                    . 'frameborder="0" '
                    . 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" '
                    . 'allowfullscreen loading="lazy"></iframe>'
                    . '</div>';
            }

            // Vimeo: vimeo.com/{id}
            if (preg_match('/vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|album\/(\d+)\/video\/|)(\d+)/i', $url, $m)) {
                $videoId = end($m);
                return '<div class="video-embed-wrapper">'
                    . '<iframe src="https://player.vimeo.com/video/' . htmlspecialchars($videoId, ENT_QUOTES, 'UTF-8') . '" '
                    . 'title="Vimeo video player" '
                    . 'frameborder="0" '
                    . 'allow="autoplay; fullscreen; picture-in-picture" '
                    . 'allowfullscreen loading="lazy"></iframe>'
                    . '</div>';
            }

            return $matches[0];
        }, $html);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope: chỉ lấy bài viết đã ghim.
     */
    public function scopePinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Kiểm tra nhanh bài viết có đang được ghim hay không (tương thích cả is_pinned và is_featured).
     */
    public function getIsPinnedPostAttribute(): bool
    {
        return (bool) ($this->is_pinned || $this->is_featured);
    }
}

