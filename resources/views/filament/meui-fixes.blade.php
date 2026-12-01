{{-- MeUI reads --collapsed-sidebar-width, but Filament defines --sidebar-collapsed-width. Bridge them so the collapsed rail offsets the topbar (and its toggle button). --}}
<style>
    :root {
        --collapsed-sidebar-width: var(--sidebar-collapsed-width, 5rem);
    }
</style>

{{-- The tenant switcher lives in the topbar on desktop, so hide the sidebar copy there. --}}
<style>
    @media (min-width: 1024px) {
        .meui-sidebar-workspace { display: none; }
    }
</style>
