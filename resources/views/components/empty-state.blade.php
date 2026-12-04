@props(['icon' => 'inbox', 'title', 'description' => null, 'actionLabel' => null, 'actionHref' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-xl border border-dashed border-ink-300 bg-white px-6 py-12 text-center']) }}>
    <span class="mb-4 grid size-14 place-items-center rounded-full bg-ocean-50 text-ocean-700">
        <x-icon :name="$icon" class="size-7" />
    </span>
    <p class="text-lg font-bold text-ink-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-600">{{ $description }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <x-button :href="$actionHref" class="mt-5">{{ $actionLabel }}</x-button>
    @endif
    {{ $slot }}
</div>
