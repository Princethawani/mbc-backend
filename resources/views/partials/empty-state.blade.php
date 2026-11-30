{{-- @param string $icon  @param string $message  @param string|null $clearUrl --}}
<div class="col-12">
    <div class="card border-0 shadow-sm text-center py-5" style="border-radius: 15px;">
        <div class="card-body">
            <i class="bx {{ $icon }} text-muted d-block mb-2" style="font-size: 3rem;"></i>
            <p class="text-muted mb-0">{{ $message }}</p>
            @if(!empty($clearUrl))
                <a href="{{ $clearUrl }}" class="btn btn-sm btn-outline-secondary mt-3">Clear search</a>
            @endif
        </div>
    </div>
</div>
