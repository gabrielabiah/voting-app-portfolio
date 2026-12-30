@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <div class="settings-page-header">
        <h1>Settings</h1>
        <p class="text-muted mb-0">Configure ballot rules, tokens, system theme, and election maintenance.</p>
    </div>

    <div class="settings-layout">
        <aside class="settings-sidebar panel panel--flat">
            <nav class="settings-sidebar__nav" aria-label="Settings sections">
                <a href="#voting-session" class="settings-sidebar__link">Voting session</a>
                <a href="#ballot" class="settings-sidebar__link">Ballot</a>
                <a href="#tokens" class="settings-sidebar__link">Tokens</a>
                <a href="#theme" class="settings-sidebar__link">Theme</a>
                <a href="#maintenance" class="settings-sidebar__link">Maintenance</a>
            </nav>
        </aside>

        <div class="settings-content">
            @include('partials.admin-settings-voting-session')
            @include('partials.admin-settings-ballot')
            @include('partials.admin-settings-tokens')
            @include('partials.admin-settings-theme')
            @include('partials.admin-reset-form')
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const links = Array.from(document.querySelectorAll('.settings-sidebar__link'));
            const sections = links
                .map((link) => document.querySelector(link.getAttribute('href')))
                .filter(Boolean);

            if (links.length === 0 || sections.length === 0) {
                return;
            }

            const setActive = (id) => {
                links.forEach((link) => {
                    link.classList.toggle('is-active', link.getAttribute('href') === `#${id}`);
                });
            };

            const syncFromHash = () => {
                const hash = window.location.hash.replace('#', '');
                if (hash && document.getElementById(hash)) {
                    setActive(hash);
                } else {
                    setActive(sections[0].id);
                }
            };

            links.forEach((link) => {
                link.addEventListener('click', () => {
                    setActive(link.getAttribute('href').replace('#', ''));
                });
            });

            window.addEventListener('hashchange', syncFromHash);
            syncFromHash();
        })();
    </script>
@endpush
