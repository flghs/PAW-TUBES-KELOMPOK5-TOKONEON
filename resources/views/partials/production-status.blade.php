@php
    $productionClasses = match ($production->status) {
        'planned' => 'border-yellow-500/50 text-yellow-300',
        'in_progress' => 'border-cyan-500/50 text-cyan-300',
        'completed' => 'border-green-500/50 text-green-300',
        default => 'border-zinc-600 text-zinc-400',
    };
@endphp
<span class="rounded-full border px-2 py-0.5 text-xs {{ $productionClasses }}">{{ $production->statusLabel() }}</span>
