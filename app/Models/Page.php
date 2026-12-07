<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Page extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'is_published',
        'show_in_footer',
        'sort_order',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'show_in_footer' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function footerLink(): HasOne
    {
        return $this->hasOne(FooterLink::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeInFooter($query)
    {
        return $query->where('show_in_footer', true);
    }

    /**
     * Current storefront placement derived from the central FooterLink assignment.
     * Returns 'collection', 'help_support', 'policies', or 'none'.
     */
    public function getPlacementAttribute(): string
    {
        $link = $this->relationLoaded('footerLink')
            ? $this->getRelation('footerLink')
            : $this->footerLink()->first();

        if ($link && $link->is_active && array_key_exists($link->column, FooterLink::COLUMNS)) {
            return $link->column;
        }

        return 'none';
    }

    /**
     * Full public storefront URL on the Next.js frontend.
     */
    public function liveUrl(): string
    {
        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
        return $frontendUrl . '/pages/' . urlencode($this->slug);
    }
}
