<?php

namespace App\Modules\Community\Enums;

enum Topic: string
{
    case Immigration = 'immigration';
    case Housing = 'housing';
    case Jobs = 'jobs';
    case Money = 'money';
    case Health = 'health';
    case Education = 'education';
    case Family = 'family';
    case Food = 'food';
    case Travel = 'travel';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Immigration => __('Visas & immigration'),
            self::Housing => __('Housing'),
            self::Jobs => __('Jobs & careers'),
            self::Money => __('Money & taxes'),
            self::Health => __('Health'),
            self::Education => __('Schools & studies'),
            self::Family => __('Family & kids'),
            self::Food => __('Food & shopping'),
            self::Travel => __('Travel'),
            self::General => __('Everything else'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Immigration => 'identification',
            self::Housing => 'home',
            self::Jobs => 'briefcase',
            self::Money => 'banknotes',
            self::Health => 'heart',
            self::Education => 'academic-cap',
            self::Family => 'user-group',
            self::Food => 'shopping-bag',
            self::Travel => 'paper-airplane',
            self::General => 'chat-bubble-left-right',
        };
    }
}
