<x-app-layout title="Profil & keamanan">
    <h1 class="text-xl font-bold md:text-2xl">Profil & keamanan</h1>

    <div class="mt-6 grid max-w-2xl gap-6">
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-6">
            @include('profile.partials.update-profile-information-form')
        </section>
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-6">
            @include('profile.partials.update-password-form')
        </section>
        <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-6">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
