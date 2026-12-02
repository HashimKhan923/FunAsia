<?php

namespace App\Modules\Taxonomy\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Link between a category and one of its fields.
 *
 * @property bool $is_required
 * @property int $sort_order
 */
class CategoryAttribute extends Pivot
{
    protected $table = 'category_attribute';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
