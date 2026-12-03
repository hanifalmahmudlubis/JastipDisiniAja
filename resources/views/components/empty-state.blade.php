@props(['icon' => 'inbox', 'title', 'description' => null, 'actionLabel' => null, 'actionHref' => null])
<div {{ $attributes->merge(['class' => 'relative isolate flex flex-col items-center overflow-hidden rounded-2xl border border-dashed border-teal-700/20 bg-white/80 px-6 py-12 text-center backdrop-blur animate-fade-up']) }}>
    <span class="blob -left-10 -top-10 size-32 bg-teal-200"></span>
    <span class="blob -bottom-12 -right-8 size-36 bg-violet-200 [animation-delay:-4s]"></span>
    <span class="relative mb-4 grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-teal-600 to-violet-600 text-white shadow-lg shadow-violet-700/20 animate-float [animation-duration:6s]">
        <x-icon :name="$icon" class="size-8" />
    </span>
    <p class="relative text-lg font-bold text-stone-900">{{ $title }}</p>
    @if ($description)
        <p class="relative mt-1 max-w-sm text-sm text-stone-600">{{ $description }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <x-button :href="$actionHref" class="relative mt-5">{{ $actionLabel }}</x-button>
    @endif
    {{ $slot }}
</div>
