<?php

namespace App\Modules\Listings\Support;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Data\CategoryData;

/**
 * Professional posting fees (earning strategy, step 3). Individuals stay free: every
 * fee category has a free allowance (`funasia.billing.posting`); only posts beyond it
 * need a posting credit, bought one at a time or with a Recruiter, Landlord or Dealer pack.
 */
final class PostingFees
{
    public function __construct(private readonly CategorySchema $categories) {}

    /** The posting product a category belongs to ('job_post', 'rental_post', 'vehicle_post'), if any. */
    public function productFor(CategoryData $category): ?string
    {
        foreach (config('funasia.billing.posting', []) as $product => $rule) {
            foreach ($rule['paths'] as $path) {
                if ($category->path === $path || str_starts_with($category->path, $path.'/')) {
                    return $product;
                }
            }
        }

        return null;
    }

    /** The posting credit this new ad needs, or null when it is free. */
    public function required(User $user, CategoryData $category, ?int $exceptListingId = null): ?string
    {
        $product = $this->productFor($category);
        if ($product === null) {
            return null;
        }

        return $this->used($user, $product, $exceptListingId) < (int) config("funasia.billing.posting.{$product}.free") ? null : $product;
    }

    /** How much of the free allowance the member has used. */
    public function used(User $user, string $product, ?int $exceptListingId = null): int
    {
        $rule = config("funasia.billing.posting.{$product}");
        $query = Listing::query()->where('user_id', $user->id)->whereIn('category_id', $this->categoryIds($rule['paths']))
            ->when($exceptListingId, fn ($q, int $id) => $q->whereKeyNot($id));

        match ($rule['window']) {
            'live' => $query->whereIn('status', [ListingStatus::Pending, ListingStatus::Live]),
            'days' => $query->where('submitted_at', '>=', now()->subDays((int) ($rule['days'] ?? 30))),
            default => $query->where('submitted_at', '>=', now()->startOfMonth()),
        };

        return $query->count();
    }

    /**
     * @param  list<string>  $paths
     * @return list<int>
     */
    private function categoryIds(array $paths): array
    {
        $ids = [];
        foreach ($paths as $path) {
            $category = $this->categories->categoryByPath($path);
            if ($category === null) {
                continue;
            }
            $ids[] = $category->id;
            foreach ($this->categories->children($category->id) as $child) {
                $ids[] = $child->id;
            }
        }

        return $ids;
    }
}
