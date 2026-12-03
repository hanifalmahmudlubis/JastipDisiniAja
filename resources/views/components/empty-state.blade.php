@props(['icon' => 'inbox', 'title', 'description' => null, 'actionLabel' => null, 'actionHref' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-xl border border-dashed border-stone-200 bg-white px-6 py-10 text-center']) }}>
    <span class="mb-3 grid size-12 place-items-center rounded-full bg-teal-50 text-teal-700">
        <x-icon :name="$icon" />
    </span>
    <p class="text-base font-semibold text-stone-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-stone-600">{{ $description }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <x-button :href="$actionHref" class="mt-4">{{ $actionLabel }}</x-button>
    @endif
    {{ $slot }}
</div>
