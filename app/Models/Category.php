<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'color',
        'icon',
        'budget_percentage',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'budget_percentage' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Explicit Tailwind class maps (no dynamic string interpolation so Vite/Tailwind v4 always bundles them).
     */
    public const COLOR_STYLES = [
        'purple' => [
            'dot' => 'bg-purple-500',
            'bg' => 'bg-purple-500/15',
            'text' => 'text-[var(--cat-purple)]',
            'accent' => 'accent-purple-600',
            'hex' => '#a855f7',
        ],
        'green' => [
            'dot' => 'bg-green-500',
            'bg' => 'bg-green-500/15',
            'text' => 'text-[var(--cat-green)]',
            'accent' => 'accent-green-600',
            'hex' => '#22c55e',
        ],
        'orange' => [
            'dot' => 'bg-orange-500',
            'bg' => 'bg-orange-500/15',
            'text' => 'text-[var(--cat-orange)]',
            'accent' => 'accent-orange-600',
            'hex' => '#f97316',
        ],
        'pink' => [
            'dot' => 'bg-pink-500',
            'bg' => 'bg-pink-500/15',
            'text' => 'text-[var(--cat-pink)]',
            'accent' => 'accent-pink-600',
            'hex' => '#ec4899',
        ],
        'blue' => [
            'dot' => 'bg-blue-500',
            'bg' => 'bg-blue-500/15',
            'text' => 'text-[var(--accent-blue)]',
            'accent' => 'accent-blue-600',
            'hex' => '#3b82f6',
        ],
        'cyan' => [
            'dot' => 'bg-cyan-500',
            'bg' => 'bg-cyan-500/15',
            'text' => 'text-[var(--cat-cyan)]',
            'accent' => 'accent-cyan-600',
            'hex' => '#06b6d4',
        ],
        'amber' => [
            'dot' => 'bg-amber-500',
            'bg' => 'bg-amber-500/15',
            'text' => 'text-[var(--warning-text)]',
            'accent' => 'accent-amber-600',
            'hex' => '#f59e0b',
        ],
        'red' => [
            'dot' => 'bg-red-500',
            'bg' => 'bg-red-500/15',
            'text' => 'text-[var(--danger-text)]',
            'accent' => 'accent-red-600',
            'hex' => '#ef4444',
        ],
    ];

    public const ICON_PATHS = [
        'transport'     => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        'food'          => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
        'home'          => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'entertainment' => 'M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'health'        => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        'education'     => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
        'shopping'      => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'tag'           => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
    ];

    public const BUILTIN_DEFAULT_NAMES = [
        'transportation' => 'Transportation',
        'food' => 'Food & Dining',
        'home_utilities' => 'Home & Utilities',
        'entertainment' => 'Entertainment',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'category_id');
    }

    /**
     * Localized display name for untouched default categories, or the user's custom name verbatim.
     */
    public function displayName(): string
    {
        if (
            isset(self::BUILTIN_DEFAULT_NAMES[$this->slug])
            && $this->name === self::BUILTIN_DEFAULT_NAMES[$this->slug]
        ) {
            return __('messages.category_' . $this->slug);
        }

        return $this->name;
    }

    public function style(): array
    {
        $base = self::COLOR_STYLES[$this->color] ?? self::COLOR_STYLES['blue'];
        $base['icon'] = self::ICON_PATHS[$this->icon] ?? self::ICON_PATHS['tag'];

        return $base;
    }

    public static function makeUniqueSlug(int $userId, string $name): string
    {
        $base = Str::slug($name, '_') ?: 'category';
        $base = substr($base, 0, 50);
        $slug = $base;
        $counter = 2;

        while (self::where('user_id', $userId)->where('slug', $slug)->exists()) {
            $slug = $base . '_' . $counter;
            $counter++;
        }

        return $slug;
    }
}
