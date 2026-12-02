<?php

namespace App\Modules\Taxonomy\Contracts;

use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Data\CategoryData;

/**
 * How other modules read categories and their attribute schema.
 */
interface CategorySchema
{
    public function category(int $id): ?CategoryData;

    public function categoryByPath(string $path): ?CategoryData;

    /**
     * Active top-level categories, in display order.
     *
     * @return list<CategoryData>
     */
    public function roots(): array;

    /**
     * Active subcategories of a category, in display order.
     *
     * @return list<CategoryData>
     */
    public function children(int $parentId): array;

    /**
     * Attributes a listing in this category carries, in display order.
     *
     * @return list<AttributeData>
     */
    public function attributesFor(int $categoryId): array;

    /**
     * Laravel validation rules for a listing's attributes, keyed "{$prefix}.{key}".
     *
     * @return array<string, list<mixed>>
     */
    public function rulesFor(int $categoryId, string $prefix = 'attributes'): array;
}
