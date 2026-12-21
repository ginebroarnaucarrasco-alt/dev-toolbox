@extends('layouts.app')

@section('title', 'Pomodoro y Tareas')
@section('topbar_title', 'Cronómetro Pomodoro y Tareas')
@section('page_id', 'pomodoro')

@section('content')
    <div class="page-header">
        <div>
            <h1>Pomodoro y Tareas Pendientes</h1>
            <p>Gestiona tus bloques de concentración y tus tareas diarias. El temporizador sigue activo aunque navegues a otra herramienta.</p>
        </div>
        <div class="flex gap-2">
            <label class="checkbox-row">
                <input type="checkbox" id="sound-toggle" checked>
                <span>Sonido al finalizar</span>
            </label>
        </div>
    </div>

    <div class="grid grid-4 mb-4">
        <div class="stat-card">
            <span class="stat-label">Pomodoros hoy</span>
            <span class="stat-value" id="stat-pomodoros">{{ $stats['pomodoros_today'] }}</span>
            <span class="stat-meta">Sesiones de enfoque</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Minutos enfocados</span>
            <span class="stat-value" id="stat-minutes">{{ $stats['minutes_today'] }}m</span>
            <span class="stat-meta">Hoy</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Pendientes</span>
            <span class="stat-value" id="stat-pending">{{ $stats['pending_tasks'] }}</span>
            <span class="stat-meta">En tu lista</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Completadas hoy</span>
            <span class="stat-value" id="stat-completed">{{ $stats['completed_tasks_today'] }}</span>
            <span class="stat-meta">Tareas cerradas</span>
        </div>
    </div>

    <div class="split-layout">
        {{-- Left: Timer --}}
        <div class="grid" style="gap: 16px;">
            <section class="card">
                <div class="timer-shell">
                    <div class="pill-tabs" id="mode-tabs">
                        <button type="button" class="pill-tab active" data-mode="work">Enfoque</button>
                        <button type="button" class="pill-tab" data-mode="short_break">Descanso corto</button>
                        <button type="button" class="pill-tab" data-mode="long_break">Descanso largo</button>
                    </div>

                    <div class="timer-ring-wrap">
                        <svg class="timer-ring" viewBox="0 0 240 240">
                            <circle class="timer-ring-bg" cx="120" cy="120" r="106" />
                            <circle class="timer-ring-progress" id="timer-progress" cx="120" cy="120" r="106" />
                        </svg>
                        <div class="timer-center">
                            <div class="timer-digits" id="timer-display">25:00</div>
                            <div class="timer-phase" id="timer-phase-label">Listo para enfocarte</div>
                        </div>
                    </div>

                    <div class="text-sm text-muted text-center" id="active-task-banner">
                        Sin tarea seleccionada (haz clic en «Enfocar» en una tarea).
                    </div>

                    <div class="flex gap-2 flex-wrap justify-between">
                        <button type="button" id="btn-start-pause" class="btn btn-primary" style="min-width: 132px;">Iniciar</button>
                        <button type="button" id="btn-reset" class="btn btn-secondary">Reiniciar</button>
                        <button type="button" id="btn-complete-now" class="btn btn-ghost" title="Completar y registrar sesión actual">Completar ya</button>
                    </div>
                </div>

                <div class="grid grid-3 mt-4" style="border-top: 1px solid var(--border); padding-top: 14px;">
                    <div class="field">
                        <label class="field-label" for="dur-work">Enfoque (min)</label>
                        <input id="dur-work" type="number" min="1" max="120" value="25" class="input mono">
                    </div>
                    <div class="field">
                        <label class="field-label" for="dur-short">Corto (min)</label>
                        <input id="dur-short" type="number" min="1" max="60" value="5" class="input mono">
                    </div>
                    <div class="field">
                        <label class="field-label" for="dur-long">Largo (min)</label>
                        <input id="dur-long" type="number" min="1" max="90" value="15" class="input mono">
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Actividad últimos 7 días</h2>
                    <span class="text-sm text-dim">Pomodoros completados</span>
                </div>
                <div class="weekly-bars" id="weekly-bars"></div>
            </section>
        </div>

        {{-- Right: Pending Tasks --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Tareas pendientes</h2>
                <div class="pill-tabs" id="task-filters">
                    <button type="button" class="pill-tab active" data-filter="all">Todas</button>
                    <button type="button" class="pill-tab" data-filter="pending">Pendientes</button>
                    <button type="button" class="pill-tab" data-filter="completed">Hechas</button>
                </div>
            </div>

            <form id="new-task-form" class="mb-4" style="padding: 14px; background: var(--bg-input); border-radius: var(--radius-sm); border: 1px solid var(--border);">
                <div class="field mb-2">
                    <input type="text" id="task-title" class="input" placeholder="¿En qué vas a trabajar? (ej. Implementar endpoint de login)" required maxlength="180">
                </div>
                <div class="field mb-2">
                    <input type="text" id="task-notes" class="input" placeholder="Notas opcionales..." maxlength="1000">
                </div>
                <div class="flex flex-wrap gap-2 items-center justify-between">
                    <div class="flex gap-2 items-center flex-wrap">
                        <select id="task-priority" class="select" style="width: auto;">
                            <option value="high">Prioridad: Alta</option>
                            <option value="medium" selected>Prioridad: Media</option>
                            <option value="low">Prioridad: Baja</option>
                        </select>
                        <label class="flex items-center gap-2 text-sm text-muted">
                            <span>Est.:</span>
                            <input type="number" id="task-est" class="input mono" min="1" max="20" value="1" style="width: 68px;">
                            <span>pom.</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Añadir tarea</button>
                </div>
            </form>

            <div id="tasks-list"></div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const STORAGE_KEY = 'devbox_pomodoro_state';
    const CIRCUMFERENCE = 2 * Math.PI * 106;

    const ring = document.getElementById('timer-progress');
    const display = document.getElementById('timer-display');
    const phaseLabel = document.getElementById('timer-phase-label');
    const startPauseBtn = document.getElementById('btn-start-pause');
    const activeBanner = document.getElementById('active-task-banner');
    const soundToggle = document.getElementById('sound-toggle');
    const durInputs = {
        work: document.getElementById('dur-work'),
        short_break: document.getElementById('dur-short'),
        long_break: document.getElementById('dur-long'),
    };
    const modeNames = {
        work: 'Enfoque',
        short_break: 'Descanso corto',
        long_break: 'Descanso largo',
    };
    const modeColors = {
        work: 'var(--accent)',
        short_break: 'var(--success)',
        long_break: 'var(--info)',
    };

    ring.style.strokeDasharray = CIRCUMFERENCE;

    let tasks = @json($tasks);
    let currentFilter = 'all';
    let intervalId = null;

    let state = {
        mode: 'work',
        durations: { work: 25, short_break: 5, long_break: 15 },
        remaining: 25 * 60,
        running: false,
        endTime: null,
        activeTaskId: null,
    };

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            state = { ...state, ...parsed };
            Object.entries(state.durations).forEach(([k, v]) => {
                if (durInputs[k]) durInputs[k].value = v;
            });
            if (state.running && state.endTime) {
                const left = Math.round((state.endTime - Date.now()) / 1000);
                if (left <= 0) {
                    state.remaining = 0;
                    state.running = false;
                    state.endTime = null;
                    saveState();
                    finishSession();
                } else {
                    state.remaining = left;
                }
            }
        } catch {
            // ignorar estado corrupto
        }
    }

    function saveState() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    }

    function totalForMode(mode) {
        return Math.max(1, (parseInt(state.durations[mode], 10) || 25) * 60);
    }

    function renderTimer() {
        const total = totalForMode(state.mode);
        const ratio = Math.max(0, Math.min(1, state.remaining / total));
        ring.style.strokeDashoffset = CIRCUMFERENCE * (1 - ratio);
        ring.style.stroke = modeColors[state.mode];
        display.textContent = DevBox.formatTime(state.remaining);
        document.title = state.running
            ? `${DevBox.formatTime(state.remaining)} · ${modeNames[state.mode]} — DevBox`
            : 'Pomodoro y Tareas — DevBox';
        phaseLabel.textContent = state.running ? `${modeNames[state.mode]} en curso` : `${modeNames[state.mode]} en pausa`;
        startPauseBtn.textContent = state.running ? 'Pausar' : 'Iniciar';

        document.querySelectorAll('#mode-tabs .pill-tab').forEach((tab) => {
            tab.classList.toggle('active', tab.dataset.mode === state.mode);
        });

        const activeTask = tasks.find((t) => t.id === state.activeTaskId);
        if (activeTask) {
            activeBanner.innerHTML = `Enfocando ahora: <strong style="color:var(--accent-text)">${DevBox.escapeHtml(activeTask.title)}</strong>`;
        } else {
            activeBanner.textContent = 'Sin tarea seleccionada (haz clic en «Enfocar» en una tarea).';
        }
    }

    function startTicking() {
        clearInterval(intervalId);
        intervalId = setInterval(() => {
            if (!state.running || !state.endTime) return;
            const left = Math.round((state.endTime - Date.now()) / 1000);
            if (left <= 0) {
                state.remaining = 0;
                state.running = false;
                state.endTime = null;
                clearInterval(intervalId);
                saveState();
                renderTimer();
                finishSession();
            } else {
                state.remaining = left;
                renderTimer();
            }
        }, 500);
    }

    async function finishSession() {
        if (soundToggle.checked) DevBox.playBeep();
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(`DevBox · ${modeNames[state.mode]} completado`, {
                body: state.mode === 'work' ? '¡Buen bloque de enfoque! Tómate un respiro.' : 'Descanso terminado. ¿Listo para continuar?',
            });
        }

        try {
            const res = await DevBox.api('{{ route('tools.pomodoro.sessions.store') }}', {
                method: 'POST',
                body: {
                    task_id: state.mode === 'work' ? state.activeTaskId : null,
                    mode: state.mode,
                    duration_minutes: Math.max(1, parseInt(state.durations[state.mode], 10) || 25),
                },
            });
            if (res.task) {
                const idx = tasks.findIndex((t) => t.id === res.task.id);
                if (idx >= 0) tasks[idx] = res.task;
                renderTasks();
            }
            if (res.stats) renderStats(res.stats);
            DevBox.toast(`${modeNames[state.mode]} registrado en tus estadísticas`, 'success');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }

        // Cambiar automáticamente al siguiente modo lógico
        state.mode = state.mode === 'work' ? 'short_break' : 'work';
        state.remaining = totalForMode(state.mode);
        saveState();
        renderTimer();
    }

    function renderStats(stats) {
        document.getElementById('stat-pomodoros').textContent = stats.pomodoros_today;
        document.getElementById('stat-minutes').textContent = `${stats.minutes_today}m`;
        document.getElementById('stat-pending').textContent = stats.pending_tasks;
        document.getElementById('stat-completed').textContent = stats.completed_tasks_today;

        const weeklyEl = document.getElementById('weekly-bars');
        const max = Math.max(1, ...(stats.weekly || []).map((d) => d.count));
        weeklyEl.innerHTML = (stats.weekly || []).map((d) => {
            const pct = Math.round((d.count / max) * 100);
            return `
                <div class="weekly-bar-col" title="${d.date}: ${d.count} pomodoros">
                    <span class="text-sm mono text-dim">${d.count}</span>
                    <div class="weekly-bar-track">
                        <div class="weekly-bar-fill ${d.is_today ? 'today' : ''}" style="height:${d.count ? Math.max(12, pct) : 4}%"></div>
                    </div>
                    <span class="weekly-bar-label">${DevBox.escapeHtml(d.label)}</span>
                </div>`;
        }).join('');
    }

    function priorityMeta(prio) {
        if (prio === 'high') return { cls: 'badge-danger', label: 'Alta' };
        if (prio === 'low') return { cls: 'badge-info', label: 'Baja' };
        return { cls: 'badge-warning', label: 'Media' };
    }

    function renderTasks() {
        const list = document.getElementById('tasks-list');
        const filtered = tasks.filter((t) => {
            if (currentFilter === 'pending') return !t.is_completed;
            if (currentFilter === 'completed') return t.is_completed;
            return true;
        });

        if (!filtered.length) {
            list.innerHTML = '<div class="empty-state">No hay tareas en esta vista.</div>';
            return;
        }

        list.innerHTML = filtered.map((t) => {
            const p = priorityMeta(t.priority);
            const isFocus = state.activeTaskId === t.id;
            return `
                <div class="task-item ${t.is_completed ? 'completed' : ''} ${isFocus ? 'active-focus' : ''}" data-id="${t.id}">
                    <input type="checkbox" class="task-toggle" ${t.is_completed ? 'checked' : ''} style="margin-top:4px; accent-color:var(--success); width:16px; height:16px; cursor:pointer;">
                    <div class="task-body">
                        <div class="task-title">${DevBox.escapeHtml(t.title)}</div>
                        ${t.notes ? `<div class="task-notes">${DevBox.escapeHtml(t.notes)}</div>` : ''}
                        <div class="task-meta">
                            <span class="badge ${p.cls}">${p.label}</span>
                            <span class="text-sm text-dim mono">${t.completed_pomodoros}/${t.estimated_pomodoros} pomodoros</span>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        ${!t.is_completed ? `<button type="button" class="btn ${isFocus ? 'btn-primary' : 'btn-secondary'} btn-sm btn-focus">${isFocus ? 'Activa' : 'Enfocar'}</button>` : ''}
                        <button type="button" class="btn btn-ghost btn-sm btn-del-task" title="Eliminar">✕</button>
                    </div>
                </div>`;
        }).join('');

        list.querySelectorAll('.task-item').forEach((row) => {
            const id = parseInt(row.dataset.id, 10);
            row.querySelector('.task-toggle').addEventListener('change', async () => {
                try {
                    const res = await DevBox.api(`/herramientas/pomodoro/tareas/${id}/toggle`, { method: 'POST' });
                    const idx = tasks.findIndex((x) => x.id === id);
                    if (idx >= 0) tasks[idx] = res.task;
                    if (res.task.is_completed && state.activeTaskId === id) state.activeTaskId = null;
                    saveState();
                    renderTasks();
                    renderTimer();
                    renderStats(res.stats);
                } catch (err) {
                    DevBox.toast(err.message, 'danger');
                }
            });
            row.querySelector('.btn-focus')?.addEventListener('click', () => {
                state.activeTaskId = state.activeTaskId === id ? null : id;
                saveState();
                renderTasks();
                renderTimer();
            });
            row.querySelector('.btn-del-task').addEventListener('click', async () => {
                try {
                    const res = await DevBox.api(`/herramientas/pomodoro/tareas/${id}`, { method: 'DELETE' });
                    tasks = tasks.filter((x) => x.id !== id);
                    if (state.activeTaskId === id) state.activeTaskId = null;
                    saveState();
                    renderTasks();
                    renderTimer();
                    renderStats(res.stats);
                    DevBox.toast('Tarea eliminada');
                } catch (err) {
                    DevBox.toast(err.message, 'danger');
                }
            });
        });
    }

    // Events
    startPauseBtn.addEventListener('click', () => {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
        if (state.running) {
            state.remaining = Math.max(0, Math.round((state.endTime - Date.now()) / 1000));
            state.running = false;
            state.endTime = null;
            clearInterval(intervalId);
        } else {
            if (state.remaining <= 0) state.remaining = totalForMode(state.mode);
            state.running = true;
            state.endTime = Date.now() + state.remaining * 1000;
            startTicking();
        }
        saveState();
        renderTimer();
    });

    document.getElementById('btn-reset').addEventListener('click', () => {
        state.running = false;
        state.endTime = null;
        state.remaining = totalForMode(state.mode);
        clearInterval(intervalId);
        saveState();
        renderTimer();
    });

    document.getElementById('btn-complete-now').addEventListener('click', () => {
        state.running = false;
        state.endTime = null;
        clearInterval(intervalId);
        finishSession();
    });

    document.querySelectorAll('#mode-tabs .pill-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            state.running = false;
            state.endTime = null;
            clearInterval(intervalId);
            state.mode = tab.dataset.mode;
            state.remaining = totalForMode(state.mode);
            saveState();
            renderTimer();
        });
    });

    Object.entries(durInputs).forEach(([mode, inputEl]) => {
        inputEl.addEventListener('change', () => {
            const val = Math.max(1, Math.min(120, parseInt(inputEl.value, 10) || 1));
            inputEl.value = val;
            state.durations[mode] = val;
            if (!state.running && state.mode === mode) {
                state.remaining = val * 60;
            }
            saveState();
            renderTimer();
        });
    });

    document.querySelectorAll('#task-filters .pill-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('#task-filters .pill-tab').forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            currentFilter = tab.dataset.filter;
            renderTasks();
        });
    });

    document.getElementById('new-task-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const titleEl = document.getElementById('task-title');
        const notesEl = document.getElementById('task-notes');
        const prioEl = document.getElementById('task-priority');
        const estEl = document.getElementById('task-est');
        try {
            const res = await DevBox.api('{{ route('tools.pomodoro.tasks.store') }}', {
                method: 'POST',
                body: {
                    title: titleEl.value,
                    notes: notesEl.value,
                    priority: prioEl.value,
                    estimated_pomodoros: parseInt(estEl.value, 10) || 1,
                },
            });
            tasks.unshift(res.task);
            titleEl.value = '';
            notesEl.value = '';
            estEl.value = '1';
            renderTasks();
            document.getElementById('stat-pending').textContent = tasks.filter((t) => !t.is_completed).length;
            DevBox.toast('Tarea añadida', 'success');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    });

    loadState();
    renderStats(@json($stats));
    renderTasks();
    renderTimer();
    if (state.running) startTicking();
})();
</script>
@endpush
