<style>
    #layout-menu .mbc-brand {
        height: auto; padding: 1.25rem 1rem 1rem; justify-content: center; position: relative;
    }
    #layout-menu .mbc-brand .app-brand-link {
        display: flex; align-items: center; justify-content: center; width: 100%;
        background: #fff; border-radius: .85rem; padding: .6rem 1rem;
        box-shadow: 0 .35rem 1rem rgba(0, 0, 0, .18);
    }
    #layout-menu .mbc-brand img { height: 44px; width: auto; max-width: 100%; object-fit: contain; }
    #layout-menu .mbc-brand .layout-menu-toggle { color: #fff; position: absolute; right: .5rem; top: .5rem; }
</style>
<div class="app-brand mbc-brand">
    <a href="{{ route('dashboard') }}" class="app-brand-link" aria-label="MBC App CMS dashboard">
        <img src="{{ asset('images/MBC_LOGO_COLOR.png') }}" alt="MBC — inspiring the nation">
    </a>
    {{-- Close button for the slide-in menu on small screens --}}
    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large d-block d-xl-none" aria-label="Close menu">
        <i class="bx bx-x bx-sm"></i>
    </a>
</div>
