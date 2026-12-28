@props(['title' => 'Take the first step, with bismillah'])

<section class="relative isolate overflow-hidden bg-accent text-primary-deep">
    <x-pattern class="absolute inset-0 -z-10 size-full text-primary-deep/10" />
    <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-8 px-5 py-20 md:flex-row md:items-center">
        <h2 class="section-title max-w-xl">{{ $title }}</h2>
        <x-button-link :href="route('register')" variant="primary">Create your profile</x-button-link>
    </div>
</section>
