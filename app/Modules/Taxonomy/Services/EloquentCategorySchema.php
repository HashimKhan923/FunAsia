<?php

namespace App\Modules\Taxonomy\Services;

use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Data\CategoryData;
use App\Modules\Taxonomy\Enums\AttributeType;
use App\Modules\Taxonomy\Models\AttributeDefinition;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

class EloquentCategorySchema implements CategorySchema
{
    public function category(int $id): ?CategoryData
    {
        return Category::query()->find($id)?->toData();
    }

    public function categoryByPath(string $path): ?CategoryData
    {
        return Category::query()->where('path', trim($path, '/'))->first()?->toData();
    }

    public function roots(): array
    {
        return $this->listOf(Category::query()->active()->whereNull('parent_id')->orderBy('sort_order')->get());
    }

    public function children(int $parentId): array
    {
        return $this->listOf(Category::query()->active()->where('parent_id', $parentId)->orderBy('sort_order')->get());
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<CategoryData>
     */
    private function listOf(Collection $categories): array
    {
        return array_values($categories->map(fn (Category $category) => $category->toData())->all());
    }

    public function attributesFor(int $categoryId): array
    {
        $category = Category::query()->with('attributeDefinitions')->find($categoryId);

        if ($category === null) {
            return [];
        }

        return array_values($category->attributeDefinitions
            ->map(fn (AttributeDefinition $definition) => $definition->toData($definition->pivot->is_required))
            ->all());
    }

    public function rulesFor(int $categoryId, string $prefix = 'attributes'): array
    {
        $attributes = $this->attributesFor($categoryId);
        $keys = array_map(fn (AttributeData $attribute) => $attribute->key, $attributes);

        // Only this category's own fields are accepted. This is what keeps, for example,
        // "gender preference" off apartment ads (fair housing, master plan section 9).
        $rules = [
            $prefix => $keys === [] ? ['nullable', 'array', 'max:0'] : ['nullable', 'array:'.implode(',', $keys)],
        ];

        foreach ($attributes as $attribute) {
            $field = "{$prefix}.{$attribute->key}";
            $rules[$field] = [$attribute->required ? 'required' : 'nullable', ...$this->typeRules($attribute)];

            if ($attribute->type === AttributeType::MultiSelect) {
                $rules["{$field}.*"] = ['string', Rule::in($attribute->optionValues())];
            }
        }

        return $rules;
    }

    /**
     * @return list<mixed>
     */
    private function typeRules(AttributeData $attribute): array
    {
        return match ($attribute->type) {
            AttributeType::Text => ['string', 'max:'.($attribute->maxLength ?? 255)],
            AttributeType::Number => array_values(array_filter([
                'numeric',
                $attribute->min !== null ? 'min:'.$attribute->min : null,
                $attribute->max !== null ? 'max:'.$attribute->max : null,
            ])),
            AttributeType::Boolean => ['boolean'],
            AttributeType::Select => ['string', Rule::in($attribute->optionValues())],
            AttributeType::MultiSelect => ['array'],
            AttributeType::Date => ['date'],
        };
    }
}
