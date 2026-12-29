@props(['question', 'options', 'columns' => 4])

{{-- A question on the paper form with boxes to tick. --}}
<fieldset {{ $attributes }}>
    <legend class="mb-[1mm] font-semibold">{{ $question }}</legend>
    <ul class="{{ [2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4'][$columns] }} grid gap-x-[4mm] gap-y-[1.3mm]">
        @foreach ($options as $option)
            <li class="flex items-start gap-[1.8mm] leading-tight"><span class="size-[3.6mm] shrink-0 rounded-[0.7mm] border border-ink/70 bg-white"></span>{{ $option }}</li>
        @endforeach
    </ul>
</fieldset>
