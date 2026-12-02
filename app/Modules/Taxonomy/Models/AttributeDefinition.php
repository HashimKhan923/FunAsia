<?php

namespace App\Modules\Taxonomy\Models;

use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Enums\AttributeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Enum and array casts are declared here because Larastan reads column types from the migrations.
 *
 * @property AttributeType $type
 * @property list<array{value: string, label: string}>|null $options
 * @property float|null $min
 * @property float|null $max
 * @property-read CategoryAttribute $pivot  present when loaded through a category
 */
class AttributeDefinition extends Model
{
    protected $fillable = [
        'key', 'label', 'type', 'options', 'unit', 'min', 'max',
        'max_length', 'help', 'is_filterable', 'is_facet',
    ];

    protected function casts(): array
    {
        return [
            'type' => AttributeType::class,
            'options' => 'array',
            'min' => 'float',
            'max' => 'float',
            'is_filterable' => 'boolean',
            'is_facet' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Category, $this, CategoryAttribute> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_attribute')
            ->using(CategoryAttribute::class)
            ->withPivot(['is_required', 'sort_order']);
    }

    public function toData(bool $required): AttributeData
    {
        return new AttributeData(
            key: $this->key,
            label: $this->label,
            type: $this->type,
            required: $required,
            options: $this->options ?? [],
            unit: $this->unit,
            min: $this->min,
            max: $this->max,
            maxLength: $this->max_length,
            help: $this->help,
            filterable: $this->is_filterable,
            facet: $this->is_facet,
        );
    }
}
