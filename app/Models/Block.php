<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Block extends Model
{
    protected $table = 'content_blocks';

    private const CACHE_PREFIX = 'block.';
	
	// fix hiển thị youtube bài viết
    protected function content(): Attribute
    {
        return Attribute::get(fn (?string $value) => Post::parseMediaEmbeds($value));
    }

    public static function findByName(string $name): ?static
    {
        $key = self::CACHE_PREFIX . $name;
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return (new static)->forceFill($cached);
        }

        $block = static::query()
            ->where('name', $name)
            ->where('is_active', true)
            ->first();

        if ($block) {
            Cache::put($key, $block->toArray(), 3600);
        }

        return $block;
    }
}
