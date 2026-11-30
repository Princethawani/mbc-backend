{{--
    Summary tile matching the dashboard top cards.
    @param string $label
    @param string $value
    @param string $icon   boxicons class, e.g. "bx-wallet"
    @param string $sub    optional helper line (escaped)
    @param string $tone   optional accent: brand|success|warning|danger|secondary
--}}
@php
    $toneColors = [
        'brand'     => '#941e25',
        'success'   => '#28a745',
        'warning'   => '#f0a500',
        'danger'    => '#dc3545',
        'secondary' => '#6c757d',
    ];
    $accent = $toneColors[$tone ?? 'brand'] ?? $toneColors['brand'];
@endphp
<div class="card card-hover border-0 shadow-sm h-100" style="border-radius: 15px; overflow: hidden;">
    <div class="card-body p-4 d-flex align-items-start gap-3">
        <div class="rounded flex-shrink-0 d-inline-flex align-items-center justify-content-center"
             style="background-color: {{ $accent }}; width: 48px; height: 48px;">
            <i class="bx {{ $icon }} fs-4 text-white"></i>
        </div>
        <div class="min-w-0">
            <h6 class="text-uppercase text-secondary mb-1 small">{{ $label }}</h6>
            <h3 class="mb-0 fw-bold text-truncate">{{ $value }}</h3>
            @if(!empty($sub))
                <small class="text-muted d-block mt-1">{{ $sub }}</small>
            @endif
        </div>
    </div>
</div>
