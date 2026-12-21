<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DevBox') — Caja de Herramientas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/devbox.css') }}">
    @stack('styles')
</head>
<body data-page="@yield('page_id', 'dashboard')">
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a href="{{ route('dashboard') }}" class="sidebar-brand">
                <span class="brand-mark">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 18 22 12 16 6"></polyline>
                        <polyline points="8 6 2 12 8 18"></polyline>
                    </svg>
                </span>
                <div>
                    <div class="brand-title">DevBox</div>
                    <div class="brand-subtitle">Caja de Herramientas</div>
                </div>
            </a>

            <nav class="sidebar-nav" aria-label="Menú de herramientas">
                <div class="nav-section">
                    <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        @include('partials.icon', ['name' => 'home'])
                        <span class="nav-item-label">Inicio</span>
                    </a>
                </div>

                @foreach($navGroups as $category => $items)
                    <div class="nav-section">
                        <div class="nav-section-title">{{ $category }}</div>
                        @foreach($items as $tool)
                            <a href="{{ route($tool['route']) }}" class="nav-item {{ request()->routeIs($tool['route']) ? 'active' : '' }}">
                                @include('partials.icon', ['name' => $tool['icon']])
                                <span class="nav-item-label">{{ $tool['name'] }}</span>
                                @if(!empty($tool['badge']))
                                    <span class="nav-badge">{{ $tool['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="sidebar-footer">
                <a href="{{ route('tools.pomodoro') }}" id="sidebar-mini-timer" class="mini-timer">
                    <span class="mini-timer-dot"></span>
                    <div class="mini-timer-info">
                        <div class="mini-timer-mode" id="mini-timer-mode">Enfoque activo</div>
                        <div class="mini-timer-clock" id="mini-timer-clock">25:00</div>
                    </div>
                </a>
                <div class="text-sm text-dim flex items-center justify-between">
                    <span>Laravel {{ app()->version() }}</span>
                    <span class="mono">Ctrl+K</span>
                </div>
            </div>
        </aside>

        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <div class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="btn-icon mobile-menu-btn" id="mobile-menu-btn" aria-label="Abrir menú">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="topbar-title">@yield('topbar_title', 'Panel Principal')</div>
                </div>

                <div class="topbar-actions">
                    <button type="button" class="cmd-trigger" id="cmd-trigger" title="Buscar herramienta">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span class="cmd-trigger-label">Buscar herramienta...</span>
                        <span class="kbd">Ctrl+K</span>
                    </button>

                    <button type="button" class="btn-icon" id="theme-toggle" title="Cambiar tema claro/oscuro" aria-label="Cambiar tema">
                        <svg id="theme-icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                        <svg id="theme-icon-moon" class="hidden" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    </button>
                </div>
            </header>

            <main class="page-content">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Command Palette --}}
    <div class="modal-backdrop" id="cmd-backdrop" role="dialog" aria-modal="true" aria-label="Buscar herramienta">
        <div class="cmd-modal">
            <div class="cmd-input-wrap">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="cmd-input" class="cmd-input" placeholder="Escribe para saltar a una herramienta (ej. slug, pomodoro, json, jwt)..." autocomplete="off">
                <span class="kbd">ESC</span>
            </div>
            <div class="cmd-results">
                <a href="{{ route('dashboard') }}" class="cmd-item" data-search="inicio dashboard panel principal">
                    @include('partials.icon', ['name' => 'home'])
                    <div>
                        <div style="font-weight:600">Inicio</div>
                        <div class="cmd-item-desc">Resumen diario y catálogo completo</div>
                    </div>
                </a>
                @foreach($allTools as $tool)
                    <a href="{{ route($tool['route']) }}" class="cmd-item" data-search="{{ $tool['name'] }} {{ $tool['category'] }} {{ $tool['keywords'] }}">
                        @include('partials.icon', ['name' => $tool['icon']])
                        <div>
                            <div style="font-weight:600">{{ $tool['name'] }}</div>
                            <div class="cmd-item-desc">{{ $tool['category'] }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <script src="{{ asset('js/devbox.js') }}"></script>
    @stack('scripts')
</body>
</html>
