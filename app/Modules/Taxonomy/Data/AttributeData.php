<?php

namespace App\Modules\Taxonomy\Data;

use App\Modules\Taxonomy\Enums\AttributeType;

final readonly class AttributeData
{
    /**
     * @param  list<array{value: string, label: string}>  $options
     */
    public function __construct(
        public string $key,
        public string $label,
        public AttributeType $type,
        public bool $required,
        public array $options = [],
        public ?string $unit = null,
        public ?float $min = null,
        public ?float $max = null,
        public ?int $maxLength = null,
        public ?string $help = null,
        public bool $filterable = false,
        public bool $facet = false,
    ) {}

    /** @return list<string> */
    public function optionValues(): array
    {
        return array_map(fn (array $option) => (string) $option['value'], $this->options);
    }
}
