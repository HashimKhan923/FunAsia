{{-- The owner's posts with numbers and actions. Expects $listings, $stats, $isPlus. --}}
@inject('presenter', 'App\Modules\Listings\Support\ListingPresenter')
@php
    $badge = [
        'draft' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
        'pending' => 'bg-brand-saffron/20 text-zinc-800 dark:text-brand-saffron',
        'live' => 'bg-trust-soft text-trust dark:bg-trust/15 dark:text-green-300',
        'expired' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400',
        'sold' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400',
        'removed' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    ];
    $label = [
        'draft' => __('Draft'), 'pending' => __('In review'), 'live' => __('Live'),
        'expired' => __('Expired'), 'sold' => __('Sold'), 'removed' => __('Not approved'),
    ];
@endphp
       <ul class="divide-y divide-zinc-200 overflow-hidden rounded-[var(--radius-card)] border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
           @foreach ($listings as $listing)
               <li class="flex flex-wrap items-center gap-4 p-3 sm:flex-nowrap">
                   <div class="size-16 shrink-0 overflow-hidden rounded-md bg-zinc-100 dark:bg-zinc-900">
                       @if ($listing->coverPhoto)
                           <img src="{{ $listing->coverPhoto->thumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                    @else
                        <span class="flex size-full items-center justify-center text-zinc-400"><flux:icon.photo class="size-6" /></span>
                    @endif
                   </div>
                   <div class="min-w-0 flex-1">
                       <a href="{{ $presenter->url($listing) }}" class="block truncate font-medium hover:text-brand-red dark:hover:text-brand-coral">{{ $listing->title }}</a>
                       <p class="text-sm text-zinc-500 dark:text-zinc-400">
                           {{ $listing->formattedPrice() ?? $presenter->category($listing->category_id)?->name }}
                           · {{ $presenter->placeName($listing) }}
                           @if ($listing->expires_at && $listing->status->isPublic())
                               · {{ __('Expires :when', ['when' => $listing->expires_at->diffForHumans()]) }}
                           @endif
                       </p>
                       @php
                           $s = $stats[$listing->id] ?? null;
                       @endphp
                       @if ($s && $listing->status->isPublic())
                           <p class="mt-1 flex flex-wrap items-center gap-x-3 text-xs text-zinc-500 dark:text-zinc-400">
                               <span class="inline-flex items-center gap-1"><flux:icon.eye variant="micro" /> {{ trans_choice(':count view|:count views', $s['views']) }}</span>
                               <span class="inline-flex items-center gap-1"><flux:icon.chat-bubble-left variant="micro" /> {{ trans_choice(':count message|:count messages', $s['messages']) }}</span>
                               <span class="inline-flex items-center gap-1"><flux:icon.heart variant="micro" /> {{ trans_choice(':count save|:count saves', $s['saves']) }}</span>
                               @if ($s['lift'])
                                   <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">
                                       <flux:icon.arrow-trending-up variant="micro" /> {{ __('Featured: :x× more views than the week before', ['x' => rtrim(rtrim(number_format($s['lift'], 1), '0'), '.')]) }}
                                   </span>
                               @endif
                               @if ($isPlus || $listing->isFeatured() || $listing->isHighlighted())
                                   @php
                                       $peak = max(1, max($s['days']));
                                   @endphp
                                   <svg viewBox="0 0 70 16" class="h-4 w-[70px]" role="img" aria-label="{{ __('Views per day, last 14 days') }}">
                                       @foreach ($s['days'] as $i => $v)
                                           <rect x="{{ $i * 5 }}" y="{{ 16 - max(1, $v / $peak * 16) }}" width="4" height="{{ max(1, $v / $peak * 16) }}" rx="1" class="fill-brand-red/70"><title>{{ $v }}</title></rect>
                                       @endforeach
                                   </svg>
                               @endif
                           </p>
                       @endif
                       @if ($listing->latestStatusChange?->reason_code)
                           <p class="mt-1 text-sm text-red-700 dark:text-red-300">
                               {{ $listing->latestStatusChange->reason_code->ownerMessage() }}
                               @if ($listing->latestStatusChange->reason)
                                   <span class="block text-zinc-600 dark:text-zinc-400">{{ __('Note from our team: :note', ['note' => $listing->latestStatusChange->reason]) }}</span>
                               @endif
                           </p>
                       @endif
                   </div>
                   <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge[$listing->status->value] ?? '' }}">
                       {{ $label[$listing->status->value] ?? $listing->status->value }}
                   </span>
                <div class="flex shrink-0 items-center gap-1 max-sm:w-full max-sm:justify-end">
                    @if ($listing->status === \App\Modules\Listings\Enums\ListingStatus::Live)
                        <flux:button size="sm" variant="primary" icon="rocket-launch" :href="$presenter->url($listing).'#promote'">{{ __('Promote') }}</flux:button>
                    @elseif ($listing->status === \App\Modules\Listings\Enums\ListingStatus::Draft)
                        <flux:button size="sm" variant="primary" :href="$presenter->url($listing)">{{ __('Publish') }}</flux:button>
                    @elseif ($listing->status === \App\Modules\Listings\Enums\ListingStatus::Expired)
                        <form method="POST" action="{{ route('listings.status', $listing) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="live"><flux:button type="submit" size="sm" variant="primary" icon="arrow-path">{{ __('Renew') }}</flux:button></form>
                    @endif
                    @if ($listing->status !== \App\Modules\Listings\Enums\ListingStatus::Removed)
                        <flux:dropdown align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" :aria-label="__('More actions')" />
                            <flux:menu>
                                @if (in_array($listing->status, \App\Modules\Listings\Actions\UpdateListing::EDITABLE, true))
                                    <flux:menu.item icon="pencil-square" :href="route('listings.edit', $listing)">{{ __('Edit') }}</flux:menu.item>
                                @endif
                                @if ($listing->status === \App\Modules\Listings\Enums\ListingStatus::Live)
                                    <form method="POST" action="{{ route('listings.status', $listing) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="sold"><flux:menu.item as="button" type="submit" icon="check" class="w-full">{{ __('Mark as sold or filled') }}</flux:menu.item></form>
                                @endif
                                <form method="POST" action="{{ route('listings.status', $listing) }}" onsubmit="return confirm(@js(__('Remove this ad? This cannot be undone.')))">@csrf @method('PATCH')<input type="hidden" name="status" value="removed"><flux:menu.item as="button" type="submit" icon="trash" variant="danger" class="w-full">{{ __('Remove') }}</flux:menu.item></form>
                            </flux:menu>
                        </flux:dropdown>
                    @endif
                </div>
               </li>
           @endforeach
       </ul>
