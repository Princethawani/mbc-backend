@component('mail::message')
    {{$salutation}}

    {{$body}}

    Thanks,
    {{ config('app.name') }}
@endcomponent
