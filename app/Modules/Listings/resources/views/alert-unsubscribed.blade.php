<x-layouts::public :title="__('Alert stopped')">
    <div class="mx-auto max-w-md px-4 py-16 text-center sm:px-6">
        <div class="mx-auto grid size-14 place-items-center rounded-full bg-zinc-100 text-zinc-500 dark:bg-zinc-800"><flux:icon.bell-slash class="size-7" /></div>
        <h1 class="mt-5 font-display text-3xl">{{ __('Alert stopped') }}</h1>
        <p class="mt-2 text-zinc-600 dark:text-zinc-300">{{ __('You will no longer get emails for “:label”.', ['label' => $search->label]) }}</p>
        <flux:button class="mt-6" :href="route('alerts.index')">{{ __('Manage alerts') }}</flux:button>
    </div>
</x-layouts::public>
