@extends('layouts.app')

@section('title', 'Generador de Slugs')
@section('topbar_title', 'Generador de Slugs')
@section('page_id', 'slug')

@section('content')
    <div class="page-header">
        <div>
            <h1>Generador de Slugs</h1>
            <p>Transforma cualquier frase en un slug limpio con <code>Str::slug()</code> de Laravel y genera variantes de nomenclatura para tu código.</p>
        </div>
    </div>

    <div class="split-layout">
        <section class="card">
            <div class="field mb-3">
                <label class="field-label" for="slug-input">
                    <span>Frase o título original</span>
                    <span id="slug-stats" class="text-dim mono">0 palabras · 0 chars</span>
                </label>
                <textarea id="slug-input" class="textarea" rows="3" placeholder="Ej: Cómo crear una API REST en Laravel 13 paso a paso!"></textarea>
            </div>

            <div class="grid grid-2 mb-3">
                <div class="field">
                    <label class="field-label" for="slug-separator">Separador</label>
                    <select id="slug-separator" class="select mono">
                        <option value="-">Guion ( - )</option>
                        <option value="_">Guion bajo ( _ )</option>
                        <option value=".">Punto ( . )</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="slug-maxlength">Longitud máxima (0 = sin límite)</label>
                    <input id="slug-maxlength" type="number" min="0" max="300" value="0" class="input mono">
                </div>
            </div>

            <div class="grid grid-2 mb-3">
                <div class="field">
                    <label class="field-label" for="slug-prefix">Prefijo opcional</label>
                    <input id="slug-prefix" type="text" class="input mono" placeholder="ej. blog/">
                </div>
                <div class="field">
                    <label class="field-label" for="slug-suffix">Sufijo opcional</label>
                    <input id="slug-suffix" type="text" class="input mono" placeholder="ej. -2026">
                </div>
            </div>

            <div class="flex flex-wrap gap-4 mb-4">
                <label class="checkbox-row">
                    <input type="checkbox" id="slug-lowercase" checked>
                    <span>Convertir a minúsculas</span>
                </label>
                <label class="checkbox-row">
                    <input type="checkbox" id="slug-stopwords">
                    <span>Eliminar stop words (de, la, el, en, y...)</span>
                </label>
            </div>

            <div class="field">
                <span class="field-label">Resultado</span>
                <div class="output-box">
                    <span id="slug-output" style="color: var(--accent-text);">Escribe una frase arriba...</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 mt-3">
                <button type="button" id="btn-copy-slug" class="btn btn-primary">
                    @include('partials.icon', ['name' => 'copy'])
                    Copiar slug
                </button>
                <button type="button" id="btn-save-slug" class="btn btn-secondary">Guardar en historial</button>
                <button type="button" id="btn-clear-slug" class="btn btn-ghost">Limpiar</button>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Variantes para código</h2>
                <span class="text-sm text-dim">Un clic para copiar</span>
            </div>
            <div id="variants-list" class="grid" style="gap: 10px;">
                @php
                    $caseDefs = [
                        'kebab' => 'kebab-case',
                        'snake' => 'snake_case',
                        'screaming_snake' => 'SCREAMING_SNAKE_CASE',
                        'camel' => 'camelCase',
                        'pascal' => 'PascalCase',
                        'title' => 'Title Case',
                    ];
                @endphp
                @foreach($caseDefs as $key => $label)
                    <div class="output-box" style="min-height: 44px; padding: 9px 12px;">
                        <div style="min-width: 0; flex: 1;">
                            <div class="text-dim" style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.05em;">{{ $label }}</div>
                            <div id="variant-{{ $key }}" class="mono" style="font-size: 13px;">—</div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm copy-variant" data-target="variant-{{ $key }}">Copiar</button>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card mt-5">
        <div class="card-header">
            <h2 class="card-title">Historial de slugs guardados</h2>
            <button type="button" id="btn-clear-history" class="btn btn-danger btn-sm">Vaciar historial</button>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Slug</th>
                        <th>Frase original</th>
                        <th style="width: 110px;">Separador</th>
                        <th style="width: 150px; text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="history-tbody">
                    @forelse($history as $item)
                        <tr data-id="{{ $item->id }}">
                            <td class="mono" style="color: var(--accent-text);">{{ $item->slug }}</td>
                            <td class="text-muted">{{ $item->original }}</td>
                            <td class="mono">{{ $item->separator }}</td>
                            <td style="text-align:right;">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="DevBox.copy(@js($item->slug), 'Slug copiado')">Copiar</button>
                                <button type="button" class="btn btn-ghost btn-sm btn-del-history" data-id="{{ $item->id }}" aria-label="Eliminar">✕</button>
                            </td>
                        </tr>
                    @empty
                        <tr id="history-empty-row">
                            <td colspan="4" class="empty-state">No hay slugs guardados todavía.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('slug-input');
    const separator = document.getElementById('slug-separator');
    const maxLength = document.getElementById('slug-maxlength');
    const prefix = document.getElementById('slug-prefix');
    const suffix = document.getElementById('slug-suffix');
    const lowercase = document.getElementById('slug-lowercase');
    const stopwords = document.getElementById('slug-stopwords');
    const output = document.getElementById('slug-output');
    const stats = document.getElementById('slug-stats');
    const historyBody = document.getElementById('history-tbody');

    let currentSlug = '';
    let debounceTimer = null;

    const payload = (save = false) => ({
        text: input.value,
        separator: separator.value,
        lowercase: lowercase.checked,
        remove_stopwords: stopwords.checked,
        max_length: parseInt(maxLength.value || '0', 10),
        prefix: prefix.value,
        suffix: suffix.value,
        save,
    });

    async function convert(save = false) {
        try {
            const res = await DevBox.api('{{ route('tools.slug.generate') }}', {
                method: 'POST',
                body: payload(save),
            });
            currentSlug = res.slug || '';
            output.textContent = currentSlug || 'Escribe una frase arriba...';
            stats.textContent = `${res.word_count} palabras · ${res.length} chars`;
            Object.entries(res.variants || {}).forEach(([key, val]) => {
                const el = document.getElementById(`variant-${key}`);
                if (el) el.textContent = val || '—';
            });
            if (save && res.saved) {
                prependHistoryRow(res.saved);
                DevBox.toast('Slug guardado en el historial', 'success');
            }
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    }

    function prependHistoryRow(item) {
        document.getElementById('history-empty-row')?.remove();
        const tr = document.createElement('tr');
        tr.dataset.id = item.id;
        tr.innerHTML = `
            <td class="mono" style="color: var(--accent-text);">${DevBox.escapeHtml(item.slug)}</td>
            <td class="text-muted">${DevBox.escapeHtml(item.original)}</td>
            <td class="mono">${DevBox.escapeHtml(item.separator)}</td>
            <td style="text-align:right;">
                <button type="button" class="btn btn-secondary btn-sm btn-copy-row">Copiar</button>
                <button type="button" class="btn btn-ghost btn-sm btn-del-history" data-id="${item.id}" aria-label="Eliminar">✕</button>
            </td>`;
        tr.querySelector('.btn-copy-row').addEventListener('click', () => DevBox.copy(item.slug, 'Slug copiado'));
        tr.querySelector('.btn-del-history').addEventListener('click', () => deleteHistory(item.id, tr));
        historyBody.prepend(tr);
    }

    async function deleteHistory(id, row) {
        try {
            await DevBox.api(`/herramientas/slug/historial/${id}`, { method: 'DELETE' });
            row.remove();
            if (!historyBody.querySelector('tr')) {
                historyBody.innerHTML = '<tr id="history-empty-row"><td colspan="4" class="empty-state">No hay slugs guardados todavía.</td></tr>';
            }
            DevBox.toast('Registro eliminado');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    }

    const scheduleConvert = () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => convert(false), 180);
    };

    [input, separator, maxLength, prefix, suffix, lowercase, stopwords].forEach((el) => {
        el.addEventListener('input', scheduleConvert);
        el.addEventListener('change', scheduleConvert);
    });

    document.getElementById('btn-copy-slug').addEventListener('click', () => DevBox.copy(currentSlug, 'Slug copiado'));
    document.getElementById('btn-save-slug').addEventListener('click', () => {
        if (!input.value.trim()) return DevBox.toast('Primero escribe una frase', 'danger');
        convert(true);
    });
    document.getElementById('btn-clear-slug').addEventListener('click', () => {
        input.value = '';
        prefix.value = '';
        suffix.value = '';
        convert(false);
        input.focus();
    });

    document.querySelectorAll('.copy-variant').forEach((btn) => {
        btn.addEventListener('click', () => {
            const val = document.getElementById(btn.dataset.target)?.textContent;
            if (!val || val === '—') return DevBox.toast('Nada que copiar aún', 'danger');
            DevBox.copy(val, 'Variante copiada');
        });
    });

    document.querySelectorAll('.btn-del-history').forEach((btn) => {
        btn.addEventListener('click', () => deleteHistory(btn.dataset.id, btn.closest('tr')));
    });

    document.getElementById('btn-clear-history').addEventListener('click', async () => {
        if (!confirm('¿Vaciar todo el historial de slugs?')) return;
        try {
            await DevBox.api('{{ route('tools.slug.history.clear') }}', { method: 'DELETE' });
            historyBody.innerHTML = '<tr id="history-empty-row"><td colspan="4" class="empty-state">No hay slugs guardados todavía.</td></tr>';
            DevBox.toast('Historial vaciado', 'success');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    });
})();
</script>
@endpush
