<?php

namespace App\Modules\Businesses\Support;

use App\Modules\Businesses\Enums\BusinessCategory;

/**
 * Decides whether an Overture place belongs in FunAsia's directory, and in which category.
 * Local businesses of every kind in the directory's categories; never places of worship
 * (the site has no religious content).
 */
final class OvertureClassifier
{
    /** Words in Overture's category path that can match a directory category (DuckDB pre-filter). */
    public const PREFILTER = 'restaurant|eatery|cafe|food_court|fast_food|grocery|supermarket|butcher|bakery|dessert|confection|cater|travel_agen|travel_service|lawyer|attorney|legal|notary|tax|accountant|accounting|real_estate|realtor|beauty|salon|barber|spa|clothing|apparel|boutique|jewel|tailor|doctor|dentist|clinic|physician|community_center|cultural_center|tutor|driving_school|language_school|music_school|wedding|event_plan|banquet|event_venue';

    /** @var array<string, BusinessCategory> path pattern => category, first match wins */
    private const RULES = [
        '/bakery|dessert|confection|pastry|donut/' => BusinessCategory::SweetsBakery,
        '/restaurant|eatery|cafe|food_court|fast_food|diner|bistro/' => BusinessCategory::Restaurant,
        '/grocery|supermarket|butcher|meat_shop|food_market/' => BusinessCategory::Grocery,
        '/cater/' => BusinessCategory::Catering,
        '/travel_agen|travel_service|tour_operator/' => BusinessCategory::Travel,
        '/immigration|lawyer|attorney|legal|notary/' => BusinessCategory::Legal,
        '/tax|accountant|accounting|bookkeep/' => BusinessCategory::Tax,
        '/real_estate|realtor/' => BusinessCategory::RealEstate,
        '/beauty|salon|barber|spa\b|nail/' => BusinessCategory::Beauty,
        '/clothing|apparel|boutique|jewel|tailor/' => BusinessCategory::Clothing,
        '/doctor|dentist|clinic|physician|medical_center/' => BusinessCategory::Health,
        '/tutor|driving_school|language_school|music_school|dance_school/' => BusinessCategory::Education,
        '/wedding|event_plan|banquet|event_venue/' => BusinessCategory::Events,
        '/community_center|cultural_center/' => BusinessCategory::Community,
    ];

    /**
     * @param  string  $category  Overture taxonomy.primary, e.g. "italian_restaurant"
     * @param  string  $hierarchy  taxonomy.hierarchy joined with "/", e.g. "food_and_drink/restaurant/italian_restaurant"
     */
    public static function classify(string $category, string $hierarchy): ?BusinessCategory
    {
        $path = strtolower($hierarchy.'/'.$category);

        if (preg_match('/religious|place_of_worship|church|mosque|temple|synagogue|gurdwara|shrine/', $path) === 1) {
            return null; // no religious content
        }

        foreach (self::RULES as $pattern => $mapped) {
            if (preg_match($pattern, $path) === 1) {
                return $mapped;
            }
        }

        return null;
    }
}
