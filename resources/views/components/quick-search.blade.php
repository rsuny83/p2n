@props(['filters' => []])

@php
    $location = $filters['Location'] ?? '';
@endphp
<form action="{{ route('search') }}" method="GET" {{ $attributes->class('grid gap-4 rounded-card border-t-4 border-accent bg-panel p-5 text-ink shadow-xl shadow-primary-deep/15 sm:grid-cols-2 lg:grid-cols-[1fr_1.5fr_1.4fr_auto] lg:items-end lg:p-7') }}>
    <x-field name="looking_for" label="I am looking for a" icon="heart" class="max-lg:sm:col-span-2">
        <select id="looking_for" name="looking_for" data-select class="control-input">
            <option value="bride">Bride</option>
            <option value="groom" @selected(($filters['Looking for'] ?? null) === 'groom')>Groom</option>
        </select>
    </x-field>
    <x-range-slider label="Aged between" icon="calendar" from="age_from" to="age_to"
        :min="config('profile.minimum_age')" :max="config('profile.maximum_age')"
        :low="$filters['Age from'] ?? 24" :high="$filters['Age to'] ?? 35" class="max-lg:sm:col-span-2" />
    <x-field name="location" label="Living in or near" icon="map-pin" class="max-lg:sm:col-span-2">
        <select id="location" name="location" data-select data-create data-search="Search or type a town" class="control-input">
            <option value="">Anywhere in the UK</option>
            @foreach (collect(config('profile.cities'))->when($location, fn ($cities) => $cities->push($location)->unique()) as $city)
                <option value="{{ $city }}" @selected($city === $location)>{{ $city }}</option>
            @endforeach
        </select>
    </x-field>
    <button class="lift btn-primary max-lg:sm:col-span-2"><x-heroicon-o-magnifying-glass class="size-5" /> Search</button>
</form>
