@props([
    'src',
    'alt' => '',
    'priority' => false,
    'eager' => false,
    'decoding' => 'async',
    'width' => null,
    'height' => null,
])
@php
    $loadingMode = ($priority || $eager) ? 'eager' : 'lazy';
@endphp
<img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $loadingMode }}" decoding="{{ $decoding }}"@if($priority) fetchpriority="high"@endif @if($width !== null) width="{{ $width }}"@endif @if($height !== null) height="{{ $height }}"@endif {{ $attributes }}>
