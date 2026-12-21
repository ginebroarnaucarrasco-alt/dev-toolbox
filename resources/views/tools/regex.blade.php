@extends('layouts.app')

@section('title', 'Probador Regex')
@section('topbar_title', 'Probador de Expresiones Regulares')
@section('page_id', 'regex')

@section('content')
    <div class="page-header">
        <div>
            <h1>Probador Regex</h1>
            <p>Evalúa patrones en tiempo real con resaltado de coincidencias, grupos de captura y presets habituales.</p>
        </div>
    </div>

    <section class="card mb-4">
        <div class="flex flex-wrap gap-2 mb-3">
            @foreach([
                ['Email', '^[\\w.-]+@[\\w.-]+\\.[a-zA-Z]{2,}$', 'gm'],
                ['URL', 'https?:\\/\\/[\\w.-]+(?:\\.[\\w.-]+)+[\\w\\-._~:/?#[\\]@!$&\'()*+,;=%]*', 'gi'],
                ['IPv4', '\\b(?:(?:25[0-5]|2[0-4]\\d|[01]?\\d\\d?)\\.){3}(?:25[0-5]|2[0-4]\\d|[01]?\\d\\d?)\\b', 'g'],
                ['Fecha ISO', '\\b(\\d{4})-(\\d{2})-(\\d{2})\\b', 'g'],
                ['Color HEX', '#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})\\b', 'g'],
                ['Slug', '\\b[a-z0-9]+(?:-[a-z0-9]+)*\\b', 'g'],
            ] as [$label, $pat, $flg])
                <button type="button" class="btn btn-secondary btn-sm regex-preset" data-pattern="{{ $pat }}" data-flags="{{ $flg }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="flex gap-3 flex-wrap">
            <div class="field" style="flex: 1; min-width: 240px;">
                <label class="field-label" for="rx-pattern">Expresión regular</label>
                <input id="rx-pattern" type="text" class="input mono" value="(\d{4})-(\d{2})-(\d{2})" placeholder="Ej: (\w+)@(\w+\.\w+)">
            </div>
            <div class="field" style="width: 110px;">
                <label class="field-label" for="rx-flags">Flags</label>
                <input id="rx-flags" type="text" class="input mono" value="g" placeholder="gim">
            </div>
        </div>

        <div id="rx-error" class="alert alert-danger mt-3 hidden"></div>
    </section>

    <div class="split-layout">
        <section class="card">
            <div class="field">
                <label class="field-label" for="rx-text">Texto de prueba</label>
                <textarea id="rx-text" class="textarea mono" rows="8">Fechas de release:
- v1.0: 2026-01-15
- v1.1: 2026-06-30
- v2.0: 2026-12-18
Contacto: dev@ejemplo.com</textarea>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Coincidencias resaltadas</h2>
                <span id="rx-count" class="badge badge-accent">0 coincidencias</span>
            </div>
            <div id="rx-preview" class="regex-preview"></div>
        </section>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="card-title">Detalle y grupos de captura</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>#</th><th>Coincidencia</th><th>Índice</th><th>Grupos</th></tr>
                </thead>
                <tbody id="rx-tbody"></tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const patternEl = document.getElementById('rx-pattern');
    const flagsEl = document.getElementById('rx-flags');
    const textEl = document.getElementById('rx-text');
    const previewEl = document.getElementById('rx-preview');
    const countEl = document.getElementById('rx-count');
    const errorEl = document.getElementById('rx-error');
    const tbody = document.getElementById('rx-tbody');

    function run() {
        const pattern = patternEl.value;
        const flags = flagsEl.value.replace(/[^gimsuy]/g, '');
        const text = textEl.value;

        if (!pattern) {
            errorEl.classList.add('hidden');
            previewEl.textContent = text;
            countEl.textContent = '0 coincidencias';
            tbody.innerHTML = '';
            return;
        }

        let rx;
        try {
            const safeFlags = flags.includes('g') ? flags : flags + 'g';
            rx = new RegExp(pattern, safeFlags);
            errorEl.classList.add('hidden');
        } catch (err) {
            errorEl.textContent = 'Regex inválida: ' + err.message;
            errorEl.classList.remove('hidden');
            previewEl.textContent = text;
            countEl.textContent = 'Error';
            tbody.innerHTML = '';
            return;
        }

        const matches = [];
        let m;
        while ((m = rx.exec(text)) !== null) {
            matches.push(m);
            if (m[0].length === 0) rx.lastIndex++;
            if (matches.length > 500) break;
        }

        let html = '';
        let cursor = 0;
        for (const match of matches) {
            html += DevBox.escapeHtml(text.slice(cursor, match.index));
            html += `<mark class="regex-match">${DevBox.escapeHtml(match[0])}</mark>`;
            cursor = match.index + match[0].length;
        }
        html += DevBox.escapeHtml(text.slice(cursor));
        previewEl.innerHTML = html || '<span class="text-dim">Sin texto de prueba</span>';
        countEl.textContent = `${matches.length} coincidencia${matches.length === 1 ? '' : 's'}`;

        tbody.innerHTML = matches.length
            ? matches.map((match, i) => {
                const groups = match.slice(1).map((g, idx) => `<span class="badge badge-info">$${idx + 1}: ${DevBox.escapeHtml(g ?? 'undefined')}</span>`).join(' ');
                return `<tr><td class="mono text-dim">${i + 1}</td><td class="mono" style="color:var(--accent-text)">${DevBox.escapeHtml(match[0])}</td><td class="mono">${match.index}</td><td>${groups || '<span class="text-dim">—</span>'}</td></tr>`;
            }).join('')
            : '<tr><td colspan="4" class="empty-state">Sin coincidencias.</td></tr>';
    }

    [patternEl, flagsEl, textEl].forEach((el) => el.addEventListener('input', run));
    document.querySelectorAll('.regex-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            patternEl.value = btn.dataset.pattern;
            flagsEl.value = btn.dataset.flags;
            run();
        });
    });
    run();
})();
</script>
@endpush
