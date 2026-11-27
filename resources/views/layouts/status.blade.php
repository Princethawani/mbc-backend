@if (session('status'))
    <div class="mb-3 error">
        {{ session('status') }}
    </div>
@endif

@error('email')
<div class="mb-3 error">{{ $message }}</div>
@enderror

@if (session('msg'))
    <div class="mb-3 error">
        {{ session('msg') }}
    </div>
@endif
