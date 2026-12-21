@props([
    'src' => null,
    'alt' => '',
    'priority' => false,
    'eager' => false,
    'decoding' => 'async',
    'width' => null,
    'height' => null,
    'fallback' => 'media',
    'fallbackLabel' => null,
    'fallbackMonogram' => null,
])
@php
    $normalizedSrc = is_string($src) ? trim($src) : '';
    $fallbackVariant = in_array($fallback, ['content', 'avatar', 'logo', 'media', 'none'], true) ? $fallback : 'media';
    $loadingMode = ($priority || $eager) ? 'eager' : 'lazy';
    $defaultLabel = match ($fallbackVariant) {
        'content' => 'Publikasi Resmi',
        'avatar' => 'Profil Pejabat',
        'logo' => 'Logo Instansi',
        'media' => 'Gambar tidak tersedia',
        default => '',
    };
    $resolvedLabel = is_string($fallbackLabel) && trim($fallbackLabel) !== '' ? trim($fallbackLabel) : $defaultLabel;
    $resolvedAria = trim($alt) !== '' ? $alt : $resolvedLabel;
    $resolvedMonogram = is_string($fallbackMonogram) && trim($fallbackMonogram) !== ''
        ? mb_strtoupper(mb_substr(trim($fallbackMonogram), 0, 2))
        : null;
@endphp
@once
<style nonce="{{ $cspNonce ?? '' }}">
    @keyframes wb-img-shimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    img[data-public-image-state="loading"] {
        background-color: #f1f5f9;
        background-image: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
        background-size: 200% 100%;
        animation: wb-img-shimmer 1.6s ease-in-out infinite;
    }
    @media (prefers-reduced-motion: reduce) {
        img[data-public-image-state="loading"] {
            animation: none;
            background-image: none;
        }
    }
</style>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    if (window.__webuildImageFallbackBound) return;
    window.__webuildImageFallbackBound = true;

    var DEFAULT_LABELS = {
        content: 'Publikasi Resmi',
        avatar: 'Profil Pejabat',
        logo: 'Logo Instansi',
        media: 'Gambar tidak tersedia',
    };

    var ICONS = {
        content: '<svg class="w-8 h-8 max-w-[45%] max-h-[45%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>',
        avatar: '<svg class="w-7 h-7 max-w-[55%] max-h-[55%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        logo: '<svg class="w-6 h-6 max-w-[55%] max-h-[55%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/></svg>',
        media: '<svg class="w-8 h-8 max-w-[45%] max-h-[45%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>',
    };

    function sanitizeClasses(raw, theme) {
        var cleaned = (raw || '')
            .replace(/\b(?:object-[^\s]+|group-hover:scale-[^\s]+|hover:scale-[^\s]+|transition-transform|duration-\d+|ease-[^\s]+|will-change-[^\s]+)\b/g, '');
        if (theme === 'modern') {
            cleaned = cleaned.replace(/\brounded-(?:xl|2xl|3xl)\b/g, '');
        }
        return cleaned.replace(/\s+/g, ' ').trim();
    }

    function escapeText(str) {
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function markLoaded(img) {
        if (img && img.tagName === 'IMG' && img.getAttribute('data-public-image-state') === 'loading') {
            img.setAttribute('data-public-image-state', 'loaded');
        }
    }

    function replaceWithFallback(img) {
        if (!img || img.tagName !== 'IMG' || img.dataset.fallbackReplaced === '1') return;
        if (!img.parentNode) return;

        var variant = img.getAttribute('data-public-image-fallback');
        if (variant === 'none') {
            img.setAttribute('data-public-image-state', 'error');
            return;
        }

        var inProse = !variant && Boolean(img.closest('.prose'));
        if (!variant && !inProse) return;

        var theme = img.getAttribute('data-fallback-theme') || 'global';
        img.dataset.fallbackReplaced = '1';

        if (variant) {
            var parent = img.parentNode;
            var siblingFallback = parent.querySelector ? parent.querySelector('[data-org-photo-fallback]') : null;
            if (siblingFallback) {
                img.style.display = 'none';
                siblingFallback.classList.remove('hidden');
                return;
            }

            var label = img.getAttribute('data-fallback-label') || DEFAULT_LABELS[variant] || DEFAULT_LABELS.media;
            var monogram = img.getAttribute('data-fallback-monogram') || '';
            var aria = img.getAttribute('alt') || label;
            var showText = variant === 'content' || variant === 'media';
            var layoutClass = sanitizeClasses(img.getAttribute('class') || '', theme);
            var radiusClass = theme === 'modern' ? ' rounded' : '';
            var monogramColor = theme === 'modern' ? 'civic-primary-text' : (theme === 'default' ? 'theme-primary-text' : 'text-slate-500');

            var el = document.createElement('span');
            el.setAttribute('role', 'img');
            el.setAttribute('aria-label', aria);
            el.setAttribute('data-public-image-fallback-el', 'true');
            el.setAttribute('data-fallback-variant', variant);
            el.setAttribute('data-fallback-theme', theme);
            el.className = (layoutClass + ' inline-flex flex-col items-center justify-center gap-1 select-none bg-slate-100 text-slate-400' + radiusClass).trim();

            if (monogram && (variant === 'avatar' || variant === 'logo')) {
                el.innerHTML = '<span class="text-sm font-bold tracking-wide ' + monogramColor + '">' + escapeText(monogram) + '</span>';
            } else {
                var html = ICONS[variant] || ICONS.media;
                if (showText && label) {
                    html += '<span class="px-2 text-center text-[11px] font-medium leading-tight text-slate-400">' + escapeText(label) + '</span>';
                }
                el.innerHTML = html;
            }

            parent.replaceChild(el, img);
            return;
        }

        var proseFallback = document.createElement('span');
        proseFallback.setAttribute('role', 'img');
        proseFallback.setAttribute('aria-label', img.getAttribute('alt') || 'Gambar tidak tersedia');
        proseFallback.setAttribute('data-public-image-fallback-el', 'true');
        proseFallback.setAttribute('data-fallback-variant', 'media');
        proseFallback.setAttribute('data-fallback-theme', theme);
        proseFallback.className = 'my-4 flex min-h-32 w-full flex-col items-center justify-center gap-1.5 ' + (theme === 'modern' ? 'rounded' : 'rounded-xl') + ' border border-slate-200/80 bg-slate-50 px-4 py-6 text-slate-400 select-none';
        proseFallback.innerHTML = ICONS.media + '<span class="text-xs font-medium text-slate-400">Gambar tidak tersedia</span>';
        img.parentNode.replaceChild(proseFallback, img);
    }

    document.addEventListener('load', function (event) {
        if (event.target && event.target.tagName === 'IMG') {
            markLoaded(event.target);
        }
    }, true);

    document.addEventListener('error', function (event) {
        if (event.target && event.target.tagName === 'IMG') {
            replaceWithFallback(event.target);
        }
    }, true);

    function sweepImages() {
        var imgs = document.querySelectorAll('img[data-public-image-state="loading"], img[data-public-image-fallback], .prose img');
        for (var i = 0; i < imgs.length; i++) {
            var img = imgs[i];
            if (!img.complete) continue;
            if (img.naturalWidth > 0) {
                markLoaded(img);
            } else {
                replaceWithFallback(img);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', sweepImages);
    } else {
        sweepImages();
    }
})();
</script>
@endonce
@if($normalizedSrc !== '')
<img src="{{ $normalizedSrc }}" alt="{{ $alt }}" loading="{{ $loadingMode }}" decoding="{{ $decoding }}"@if($priority) fetchpriority="high"@endif @if($width !== null) width="{{ $width }}"@endif @if($height !== null) height="{{ $height }}"@endif data-public-image-state="loading" @if($fallbackVariant !== 'none') data-public-image-fallback="{{ $fallbackVariant }}" data-fallback-theme="global"@if($resolvedLabel !== '') data-fallback-label="{{ $resolvedLabel }}"@endif @if($resolvedMonogram !== null) data-fallback-monogram="{{ $resolvedMonogram }}"@endif @endif {{ $attributes }}>
@elseif($fallbackVariant !== 'none')
@php
    $rawClasses = (string) $attributes->get('class', '');
    $filteredClasses = preg_replace('/\b(?:object-[^\s]+|group-hover:scale-[^\s]+|hover:scale-[^\s]+|transition-transform|duration-\d+|ease-[^\s]+|will-change-[^\s]+)\b/', '', $rawClasses) ?? '';
    $layoutClasses = trim(preg_replace('/\s+/', ' ', $filteredClasses) ?? '');
    $baseClasses = 'inline-flex flex-col items-center justify-center gap-1 select-none bg-slate-100 text-slate-400';
    $showTextLabel = in_array($fallbackVariant, ['content', 'media'], true) && $resolvedLabel !== '';
    $mergedAttrs = $attributes->except(['class', 'style']);
@endphp
<span role="img" aria-label="{{ $resolvedAria }}" data-public-image-fallback-el="true" data-fallback-variant="{{ $fallbackVariant }}" data-fallback-theme="global" class="{{ trim($layoutClasses.' '.$baseClasses) }}" {{ $mergedAttrs }}>
    @if($resolvedMonogram !== null && in_array($fallbackVariant, ['avatar', 'logo'], true))
        <span class="text-sm font-semibold tracking-wide text-slate-500">{{ $resolvedMonogram }}</span>
    @elseif($fallbackVariant === 'content')
        <svg class="w-8 h-8 max-w-[45%] max-h-[45%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
    @elseif($fallbackVariant === 'avatar')
        <svg class="w-7 h-7 max-w-[55%] max-h-[55%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    @elseif($fallbackVariant === 'logo')
        <svg class="w-6 h-6 max-w-[55%] max-h-[55%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/></svg>
    @else
        <svg class="w-8 h-8 max-w-[45%] max-h-[45%] text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
    @endif
    @if($showTextLabel)
        <span class="px-2 text-center text-[11px] font-medium leading-tight text-slate-400">{{ $resolvedLabel }}</span>
    @endif
</span>
@endif
