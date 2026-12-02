<?php

namespace App\Modules\Taxonomy\Database\Seeders;

use App\Modules\Taxonomy\Enums\AttributeType;
use App\Modules\Taxonomy\Enums\ListingType;
use App\Modules\Taxonomy\Models\AttributeDefinition;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Launch categories and their fields (master plan, sections 4 and 5).
 *
 * Fair housing (section 9): "gender_preference" and "vegetarian_kitchen" are attached
 * only to shared rooms, never to whole apartments.
 */
class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        $attributes = $this->attributes();

        foreach ($this->tree() as $rootOrder => $root) {
            $parent = Category::query()->updateOrCreate(
                ['path' => $root['slug']],
                [
                    'parent_id' => null,
                    'slug' => $root['slug'],
                    'name' => $root['name'],
                    'listing_type' => $root['type'],
                    'icon' => $root['icon'],
                    'sort_order' => $rootOrder,
                ],
            );

            foreach ($root['children'] as $childOrder => $child) {
                $category = Category::query()->updateOrCreate(
                    ['path' => $root['slug'].'/'.$child['slug']],
                    [
                        'parent_id' => $parent->id,
                        'slug' => $child['slug'],
                        'name' => $child['name'],
                        'listing_type' => $root['type'],
                        'sort_order' => $childOrder,
                    ],
                );

                $sync = [];
                foreach ($child['fields'] ?? [] as $order => $field) {
                    $required = str_ends_with($field, '!');
                    $key = rtrim($field, '!');
                    $sync[$attributes[$key]->id] = ['is_required' => $required, 'sort_order' => $order];
                }
                $category->attributeDefinitions()->sync($sync);
            }
        }
    }

    /**
     * Fields ending in "!" are required.
     *
     * @return list<array{slug: string, name: string, type: ListingType, icon: string, children: list<array{slug: string, name: string, fields?: list<string>}>}>
     */
    private function tree(): array
    {
        $condition = ['condition!'];
        $eventDates = ['starts_at!', 'ends_at'];

        return [
            ['slug' => 'housing', 'name' => 'Housing', 'type' => ListingType::Housing, 'icon' => 'home-modern', 'children' => [
                ['slug' => 'rooms-roommates', 'name' => 'Rooms & roommates', 'fields' => [
                    'move_in_date!', 'bathroom', 'furnished', 'gender_preference', 'vegetarian_kitchen', 'near',
                ]],
                ['slug' => 'apartments', 'name' => 'Apartments for rent', 'fields' => [
                    'bedrooms!', 'bathrooms!', 'move_in_date!', 'square_feet', 'furnished', 'pets_allowed',
                ]],
            ]],
            ['slug' => 'for-sale', 'name' => 'For Sale', 'type' => ListingType::Goods, 'icon' => 'shopping-bag', 'children' => [
                ['slug' => 'furniture', 'name' => 'Furniture', 'fields' => $condition],
                ['slug' => 'electronics', 'name' => 'Electronics', 'fields' => [...$condition, 'brand']],
                ['slug' => 'vehicles', 'name' => 'Cars & vehicles', 'fields' => ['make!', 'model!', 'year!', 'mileage']],
                ['slug' => 'home-kitchen', 'name' => 'Home & kitchen', 'fields' => $condition],
                ['slug' => 'clothing', 'name' => 'Clothing & jewellery', 'fields' => $condition],
                ['slug' => 'other', 'name' => 'Everything else', 'fields' => $condition],
            ]],
            ['slug' => 'jobs', 'name' => 'Jobs', 'type' => ListingType::Job, 'icon' => 'briefcase', 'children' => [
                ['slug' => 'full-part-time', 'name' => 'Full-time & part-time', 'fields' => [
                    'employment_type!', 'pay_min', 'pay_max', 'pay_period', 'work_mode',
                ]],
                ['slug' => 'shift-gig', 'name' => 'Shift & gig work', 'fields' => [
                    'pay_min!', 'pay_period!', 'schedule',
                ]],
            ]],
            ['slug' => 'services', 'name' => 'Services', 'type' => ListingType::Service, 'icon' => 'wrench-screwdriver', 'children' => [
                ['slug' => 'catering-meal-prep', 'name' => 'Catering & meal prep', 'fields' => ['service_area']],
                ['slug' => 'tutoring', 'name' => 'Tutoring & lessons', 'fields' => ['service_area']],
                ['slug' => 'beauty-wellness', 'name' => 'Beauty & wellness', 'fields' => ['service_area']],
                ['slug' => 'home-services', 'name' => 'Home services & repairs', 'fields' => ['service_area']],
                // Someone on the same flight to help elderly parents travelling alone (no parcels: see the master plan).
                ['slug' => 'travel-companions', 'name' => 'Travel companions', 'fields' => ['route!', 'travel_date!']],
                ['slug' => 'other', 'name' => 'Other services', 'fields' => ['service_area']],
            ]],
            ['slug' => 'events', 'name' => 'Events', 'type' => ListingType::Event, 'icon' => 'calendar-days', 'children' => [
                ['slug' => 'festivals', 'name' => 'Festivals & cultural', 'fields' => $eventDates],
                ['slug' => 'concerts-shows', 'name' => 'Concerts & shows', 'fields' => $eventDates],
                ['slug' => 'community-cultural', 'name' => 'Community & cultural', 'fields' => $eventDates],
                ['slug' => 'classes-workshops', 'name' => 'Classes & workshops', 'fields' => $eventDates],
            ]],
        ];
    }

    /**
     * @return array<string, AttributeDefinition>
     */
    private function attributes(): array
    {
        $options = fn (array $pairs): array => array_map(
            fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys($pairs),
            array_values($pairs),
        );

        $definitions = [
            // Housing
            'move_in_date' => ['label' => 'Move-in date', 'type' => AttributeType::Date, 'is_filterable' => true],
            'bathroom' => ['label' => 'Bathroom', 'type' => AttributeType::Select, 'options' => $options(['private' => 'Private', 'shared' => 'Shared']), 'is_filterable' => true, 'is_facet' => true],
            'furnished' => ['label' => 'Furnished', 'type' => AttributeType::Boolean, 'is_filterable' => true],
            'gender_preference' => ['label' => 'Roommate preference', 'type' => AttributeType::Select, 'options' => $options(['any' => 'Anyone', 'female' => 'Female', 'male' => 'Male']), 'help' => 'Allowed only for shared living spaces.', 'is_filterable' => true, 'is_facet' => true],
            'vegetarian_kitchen' => ['label' => 'Vegetarian kitchen', 'type' => AttributeType::Boolean, 'is_filterable' => true],
            'near' => ['label' => 'Near (campus, office or station)', 'type' => AttributeType::Text, 'max_length' => 80],
            'bedrooms' => ['label' => 'Bedrooms', 'type' => AttributeType::Number, 'min' => 0, 'max' => 10, 'is_filterable' => true, 'is_facet' => true],
            'bathrooms' => ['label' => 'Bathrooms', 'type' => AttributeType::Number, 'min' => 0, 'max' => 10, 'is_filterable' => true],
            'square_feet' => ['label' => 'Size', 'type' => AttributeType::Number, 'unit' => 'sq ft', 'min' => 50, 'max' => 20000],
            'pets_allowed' => ['label' => 'Pets allowed', 'type' => AttributeType::Boolean, 'is_filterable' => true],
            // For sale
            'condition' => ['label' => 'Condition', 'type' => AttributeType::Select, 'options' => $options(['new' => 'New', 'like_new' => 'Like new', 'good' => 'Good', 'fair' => 'Fair']), 'is_filterable' => true, 'is_facet' => true],
            'brand' => ['label' => 'Brand', 'type' => AttributeType::Text, 'max_length' => 60, 'is_facet' => true],
            'make' => ['label' => 'Make', 'type' => AttributeType::Text, 'max_length' => 40, 'is_filterable' => true, 'is_facet' => true],
            'model' => ['label' => 'Model', 'type' => AttributeType::Text, 'max_length' => 60],
            'year' => ['label' => 'Year', 'type' => AttributeType::Number, 'min' => 1950, 'max' => (int) date('Y') + 1, 'is_filterable' => true],
            'mileage' => ['label' => 'Mileage', 'type' => AttributeType::Number, 'unit' => 'mi', 'min' => 0, 'max' => 1000000, 'is_filterable' => true],
            // Jobs
            'employment_type' => ['label' => 'Job type', 'type' => AttributeType::Select, 'options' => $options(['full_time' => 'Full-time', 'part_time' => 'Part-time', 'contract' => 'Contract', 'internship' => 'Internship']), 'is_filterable' => true, 'is_facet' => true],
            'pay_min' => ['label' => 'Pay from', 'type' => AttributeType::Number, 'unit' => 'USD', 'min' => 0, 'is_filterable' => true],
            'pay_max' => ['label' => 'Pay up to', 'type' => AttributeType::Number, 'unit' => 'USD', 'min' => 0],
            'pay_period' => ['label' => 'Pay period', 'type' => AttributeType::Select, 'options' => $options(['hour' => 'Per hour', 'shift' => 'Per shift', 'day' => 'Per day', 'month' => 'Per month', 'year' => 'Per year'])],
            'work_mode' => ['label' => 'Work mode', 'type' => AttributeType::Select, 'options' => $options(['on_site' => 'On-site', 'hybrid' => 'Hybrid', 'remote' => 'Remote']), 'is_filterable' => true, 'is_facet' => true],
            'schedule' => ['label' => 'Schedule', 'type' => AttributeType::Text, 'max_length' => 120],
            // Services
            'service_area' => ['label' => 'Areas served', 'type' => AttributeType::Text, 'max_length' => 120],
            'route' => ['label' => 'Route', 'type' => AttributeType::Text, 'max_length' => 80, 'help' => 'For example DFW → Cancún, or Toronto → London via Reykjavik.'],
            'travel_date' => ['label' => 'Travel date', 'type' => AttributeType::Date, 'is_filterable' => true],
            // Events
            'starts_at' => ['label' => 'Starts', 'type' => AttributeType::Date, 'is_filterable' => true],
            'ends_at' => ['label' => 'Ends', 'type' => AttributeType::Date],
        ];

        $models = [];
        foreach ($definitions as $key => $definition) {
            $models[$key] = AttributeDefinition::query()->updateOrCreate(['key' => $key], $definition);
        }

        return $models;
    }
}
