{{-- Arch frame with a thin accent edge. --}}
<div {{ $attributes->class('arch bg-accent p-[3px]') }}>
    <div class="arch relative size-full overflow-hidden bg-surface-alt">{{ $slot }}</div>
</div>
