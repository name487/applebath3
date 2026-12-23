<?php

namespace App\Models;

use App\Enums\PostType;
use App\Support\SiteLink;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A project or news item: a picture with a title and short text, shown on the
 * Projects or News page and, if chosen, on the home page.
 */
#[Fillable(['type', 'title', 'location', 'published_on', 'summary', 'image', 'link', 'is_active', 'show_on_home', 'position'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'published_on' => 'date',
            'is_active' => 'boolean',
            'show_on_home' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * Visible items of one type: projects in the order staff chose, news newest first.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeShown(Builder $query, PostType $type): void
    {
        $query->where('type', $type)->where('is_active', true);

        $type === PostType::News
            ? $query->orderByDesc('published_on')->orderByDesc('id')
            : $query->orderBy('position')->orderBy('id');
    }

    /**
     * Where "Read more" goes, if anywhere.
     */
    public function linkUrl(): ?string
    {
        return SiteLink::url($this->link);
    }
}
