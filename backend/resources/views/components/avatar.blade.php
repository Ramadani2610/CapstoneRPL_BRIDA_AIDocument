@props([
    'user' => null,
    'name' => null,
    'size' => 'md',
    'shape' => 'circle',
    'tone' => 'brand',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'h-9 w-9 text-xs',
        'lg' => 'h-12 w-12 text-base',
        default => 'h-10 w-10 text-sm',
    };

    $shapeClass = $shape === 'rounded' ? 'rounded-lg' : 'rounded-full';

    $toneClass = match ($tone) {
        'neutral' => 'bg-slate-200 text-slate-700',
        default => 'bg-maroon text-white hover:bg-maroon-hover',
    };

    $photoUrl = ($user && $user->profile_photo_path)
        ? asset('storage/'.$user->profile_photo_path)
        : null;

    if ($user) {
        $initials = $user->initials;
    } else {
        $parts = preg_split('/\s+/', trim((string) ($name ?? 'U'))) ?: [];
        $initials = count($parts) >= 2
            ? strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1))
            : strtoupper(mb_substr($parts[0] ?? 'U', 0, 2));
    }
@endphp

@if ($photoUrl)
    <img
        src="{{ $photoUrl }}"
        alt="{{ $user?->name ?? $name ?? 'Pengguna' }}"
        {{ $attributes->merge(['class' => "{$sizeClass} {$shapeClass} shrink-0 object-cover"]) }}
    >
@else
    <span {{ $attributes->merge(['class' => "inline-flex {$sizeClass} {$shapeClass} {$toneClass} shrink-0 items-center justify-center font-bold transition"]) }}>
        {{ $initials }}
    </span>
@endif
