<?php

namespace App\Models;

use App\Support\SiteLink;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A slide in the banner at the top of the home page.
 */
#[Fillable(['label', 'heading', 'text', 'button_text', 'button_link', 'image', 'is_active', 'position'])]
class Banner extends Model
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * Visible slides in the order staff chose.
     *
     * @param  Builder<Banner>  $query
     */
    public function scopeShown(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    /**
     * Where the slide's button goes.
     */
    public function buttonUrl(): ?string
    {
        return SiteLink::url($this->button_link);
    }
}
