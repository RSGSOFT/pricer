{{-- Shown when a scan or search matches no item. $q: what was scanned or typed. --}}
<div class="not-found" role="status">
    <div class="nf-icon" aria-hidden="true">
        <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round">
            <path d="M10 14v32M18 14v32M25 14v32M34 14v18M42 14v14M50 14v14"/>
            <circle cx="46" cy="44" r="12"/>
            <path d="M42 40l8 8M50 40l-8 8"/>
        </svg>
    </div>
    <div class="nf-title">{{ __('ui.not_found') }}</div>
    <div class="nf-query">{{ \Illuminate\Support\Str::limit($q, 60) }}</div>
    <div class="nf-text">{{ __('ui.not_found_text') }}</div>
</div>
