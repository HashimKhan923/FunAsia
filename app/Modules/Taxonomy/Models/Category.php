<?php

namespace App\Modules\Taxonomy\Models;

use App\Modules\Taxonomy\Data\CategoryData;
use App\Modules\Taxonomy\Enums\ListingType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Enum casts are declared here because Larastan reads column types from the migrations.
 *
 * @property ListingType $listing_type
 */
class Category extends Model
{
    protected $fillable = [
        'parent_id', 'slug', 'path', 'name', 'listing_type', 'icon',
        'sort_order', 'expires_after_days', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'listing_type' => ListingType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep the URL path in step with the slug and parent.
        static::saving(function (Category $category) {
            $parentPath = $category->parent_id
                ? static::query()->whereKey($category->parent_id)->value('path')
                : null;

            $category->path = ltrim($parentPath.'/'.$category->slug, '/');
        });
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /** @return BelongsToMany<AttributeDefinition, $this, CategoryAttribute> */
    public function attributeDefinitions(): BelongsToMany
    {
        return $this->belongsToMany(AttributeDefinition::class, 'category_attribute')
            ->using(CategoryAttribute::class)
            ->withPivot(['is_required', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    /** @param Builder<Category> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function toData(): CategoryData
    {
        return new CategoryData(
            id: $this->id,
            parentId: $this->parent_id,
            slug: $this->slug,
            path: $this->path,
            name: $this->name,
            listingType: $this->listing_type,
            isLeaf: ! $this->children()->exists(),
            isActive: $this->is_active,
            expiresAfterDays: $this->expires_after_days ?? $this->listing_type->defaultExpiryDays(),
            icon: $this->icon,
        );
    }
}
