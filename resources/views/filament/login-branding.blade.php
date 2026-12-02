{{-- Login branding: photo background, centred card, company logo. Scoped to guest simple pages (login, password reset). --}}
<style>
    .fi-body:has(> .meui-root) .fi-simple-layout:not(:has(.fi-simple-layout-header)) {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 100dvh;
        padding: 24px !important;
        background:
            linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.45)),
            url('{{ asset('storage/Website_Slider.jpg') }}') center / cover no-repeat fixed !important;
    }

    .fi-simple-layout:not(:has(.fi-simple-layout-header)) .meui-auth-aside {
        display: none !important;
    }

    .fi-simple-layout:not(:has(.fi-simple-layout-header)) .fi-simple-main {
        width: 100%;
        background: rgba(255, 255, 255, 0.96);
        border-radius: 16px;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.35);
        backdrop-filter: blur(6px);
    }

    .dark .fi-simple-layout:not(:has(.fi-simple-layout-header)) .fi-simple-main {
        background: rgba(24, 24, 27, 0.92);
    }

    /* Replace the text brand name above the heading with the company logo. */
    .fi-simple-layout:not(:has(.fi-simple-layout-header)) .fi-simple-header .fi-logo {
        display: none;
    }

    .fi-simple-layout:not(:has(.fi-simple-layout-header)) .fi-simple-header::before {
        content: '';
        display: block;
        width: 100%;
        height: 3.25rem;
        margin-bottom: 1.25rem;
        background: url('{{ asset('storage/logo_caputra.png') }}') center / contain no-repeat;
    }

    /* The logo is dark on transparent, so keep it readable on the dark card. */
    .dark .fi-simple-layout:not(:has(.fi-simple-layout-header)) .fi-simple-header::before {
        background-color: #fff;
        border-radius: 8px;
        padding: 0.5rem;
        background-origin: content-box;
    }
</style>
