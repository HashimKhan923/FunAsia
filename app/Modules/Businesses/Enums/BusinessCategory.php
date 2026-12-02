<?php

namespace App\Modules\Businesses\Enums;

enum BusinessCategory: string
{
    case Restaurant = 'restaurant';
    case Grocery = 'grocery';
    case SweetsBakery = 'sweets_bakery';
    case Catering = 'catering';
    case Community = 'community';        // associations, community and cultural centres
    case Beauty = 'beauty';              // salons, barbers, spas
    case Clothing = 'clothing';          // clothing and jewellery
    case Travel = 'travel';
    case Legal = 'legal';                // lawyers, immigration, notaries
    case Tax = 'tax';                    // tax and accounting
    case RealEstate = 'real_estate';
    case Health = 'health';
    case Education = 'education';        // tutoring, languages, dance and music classes
    case Events = 'events';              // venues, decor, photographers, DJs
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Restaurant => __('Restaurants'),
            self::Grocery => __('Groceries'),
            self::SweetsBakery => __('Bakeries & desserts'),
            self::Catering => __('Catering'),
            self::Community => __('Community & cultural'),
            self::Beauty => __('Beauty & salons'),
            self::Clothing => __('Clothing & jewellery'),
            self::Travel => __('Travel agents'),
            self::Legal => __('Legal & immigration'),
            self::Tax => __('Tax & accounting'),
            self::RealEstate => __('Real estate'),
            self::Health => __('Doctors & health'),
            self::Education => __('Classes & tutoring'),
            self::Events => __('Weddings & events'),
            self::Other => __('Other services'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Restaurant => 'cake',
            self::Grocery => 'shopping-cart',
            self::SweetsBakery => 'gift',
            self::Catering => 'truck',
            self::Community => 'user-group',
            self::Beauty => 'sparkles',
            self::Clothing => 'swatch',
            self::Travel => 'paper-airplane',
            self::Legal => 'scale',
            self::Tax => 'calculator',
            self::RealEstate => 'home-modern',
            self::Health => 'heart',
            self::Education => 'academic-cap',
            self::Events => 'musical-note',
            self::Other => 'building-storefront',
        };
    }

    /** Tailwind gradient for this category's icon tile, so the directory reads at a glance. */
    public function gradient(): string
    {
        return match ($this) {
            self::Restaurant => 'from-orange-400 to-red-500',
            self::Grocery => 'from-lime-400 to-green-600',
            self::SweetsBakery => 'from-pink-400 to-rose-500',
            self::Catering => 'from-amber-400 to-orange-600',
            self::Community => 'from-sky-400 to-blue-600',
            self::Beauty => 'from-fuchsia-400 to-purple-600',
            self::Clothing => 'from-violet-400 to-indigo-600',
            self::Travel => 'from-cyan-400 to-sky-600',
            self::Legal => 'from-slate-500 to-slate-800',
            self::Tax => 'from-teal-400 to-cyan-700',
            self::RealEstate => 'from-emerald-400 to-green-700',
            self::Health => 'from-red-400 to-rose-600',
            self::Education => 'from-blue-400 to-indigo-700',
            self::Events => 'from-rose-400 to-fuchsia-600',
            self::Other => 'from-zinc-400 to-zinc-700',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
