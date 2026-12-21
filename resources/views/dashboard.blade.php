@extends('layouts.app')

@section('title', 'Inicio')
@section('topbar_title', 'Panel Principal')
@section('page_id', 'dashboard')

@section('content')
    <div class="page-header">
        <div>
            <h1>Caja de Herramientas DevBox</h1>
            <p>Tus utilidades diarias de programación, productividad y conversión de texto en un solo lugar.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('tools.slug') }}" class="btn btn-secondary">
                @include('partials.icon', ['name' => 'link'])
                Generar Slug
            </a>
            <a href="{{ route('tools.pomodoro') }}" class="btn btn-primary">
                @include('partials.icon', ['name' => 'timer'])
                Iniciar Pomodoro
            </a>
        </div>
    </div>

    <div class="grid grid-4 mb-4">
        <div class="stat-card">
            <span class="stat-label">Tareas pendientes</span>
            <span class="stat-value">{{ $stats['pending_tasks'] }}</span>
            <span class="stat-meta">{{ $stats['completed_today'] }} completada(s) hoy</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Pomodoros hoy</span>
            <span class="stat-value">{{ $stats['pomodoros_today'] }}</span>
            <span class="stat-meta">Sesiones de enfoque terminadas</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Tiempo enfocado hoy</span>
            <span class="stat-value">{{ $stats['focus_minutes_today'] }}m</span>
            <span class="stat-meta">{{ number_format($stats['focus_minutes_today'] / 60, 1) }} h registradas</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Slugs guardados</span>
            <span class="stat-value">{{ $stats['total_slugs'] }}</span>
            <span class="stat-meta">{{ count($tools) }} herramientas disponibles</span>
        </div>
    </div>

    <div class="flex items-center justify-between flex-wrap gap-3 mb-3">
        <div class="pill-tabs" id="category-tabs">
            <button type="button" class="pill-tab active" data-category="all">Todas ({{ count($tools) }})</button>
            @foreach($categories as $category)
                <button type="button" class="pill-tab" data-category="{{ $category }}">{{ $category }}</button>
            @endforeach
        </div>
        <div style="min-width: 240px;">
            <input type="search" id="tool-filter" class="input" placeholder="Filtrar herramientas...">
        </div>
    </div>

    <div class="grid grid-auto" id="tools-grid">
        @foreach($tools as $tool)
            <a href="{{ route($tool['route']) }}"
               class="tool-card"
               data-category="{{ $tool['category'] }}"
               data-search="{{ strtolower($tool['name'].' '.$tool['description'].' '.$tool['keywords']) }}">
                <div class="tool-card-top">
                    <span class="tool-icon">@include('partials.icon', ['name' => $tool['icon']])</span>
                    @if(!empty($tool['badge']))
                        <span class="badge badge-accent">{{ $tool['badge'] }}</span>
                    @endif
                </div>
                <h3>{{ $tool['name'] }}</h3>
                <p>{{ $tool['description'] }}</p>
                <span class="tool-category-tag">{{ $tool['category'] }}</span>
            </a>
        @endforeach
    </div>

    <div class="grid grid-2 mt-5">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Próximas tareas pendientes</h2>
                <a href="{{ route('tools.pomodoro') }}" class="btn btn-ghost btn-sm">Ver todas →</a>
            </div>
            @forelse($pendingTasks as $task)
                <div class="task-item">
                    <div class="task-body">
                        <div class="task-title">{{ $task->title }}</div>
                        <div class="task-meta">
                            @php
                                $prioClass = match($task->priority) {
                                    'high' => 'badge-danger',
                                    'low' => 'badge-info',
                                    default => 'badge-warning',
                                };
                                $prioLabel = match($task->priority) {
                                    'high' => 'Alta',
                                    'low' => 'Baja',
                                    default => 'Media',
                                };
                            @endphp
                            <span class="badge {{ $prioClass }}">{{ $prioLabel }}</span>
                            <span class="text-sm text-dim mono">{{ $task->completed_pomodoros }}/{{ $task->estimated_pomodoros }} pomodoros</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state">No hay tareas pendientes. ¡Buen trabajo!</div>
            @endforelse
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Últimos slugs guardados</h2>
                <a href="{{ route('tools.slug') }}" class="btn btn-ghost btn-sm">Abrir generador →</a>
            </div>
            @forelse($recentSlugs as $item)
                <div class="flex items-center justify-between gap-3" style="padding: 10px 0; border-bottom: 1px solid var(--border);">
                    <div style="min-width: 0;">
                        <div class="mono" style="font-size: 13px; color: var(--accent-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $item->slug }}</div>
                        <div class="text-sm text-dim" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $item->original }}</div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="DevBox.copy(@js($item->slug), 'Slug copiado')">Copiar</button>
                </div>
            @empty
                <div class="empty-state">Aún no has guardado ningún slug en el historial.</div>
            @endforelse
        </section>
    </div>
@endsection

@push('scripts')
<script>
    const tabs = document.querySelectorAll('#category-tabs .pill-tab');
    const filterInput = document.getElementById('tool-filter');
    const cards = document.querySelectorAll('#tools-grid .tool-card');
    let activeCategory = 'all';

    function applyFilters() {
        const q = filterInput.value.trim().toLowerCase();
        cards.forEach((card) => {
            const matchCat = activeCategory === 'all' || card.dataset.category === activeCategory;
            const matchQuery = !q || card.dataset.search.includes(q);
            card.classList.toggle('hidden', !(matchCat && matchQuery));
        });
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeCategory = tab.dataset.category;
            applyFilters();
        });
    });
    filterInput.addEventListener('input', applyFilters);
</script>
@endpush
