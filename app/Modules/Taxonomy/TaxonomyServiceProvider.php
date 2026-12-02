<?php

namespace App\Modules\Taxonomy;

use App\Modules\ModuleServiceProvider;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Services\EloquentCategorySchema;

class TaxonomyServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CategorySchema::class, EloquentCategorySchema::class);
    }
}
