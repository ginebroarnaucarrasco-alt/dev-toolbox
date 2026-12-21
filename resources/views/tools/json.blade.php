@extends('layouts.app')

@section('title', 'Formateador JSON')
@section('topbar_title', 'Formateador y Validador JSON')
@section('page_id', 'json')

@section('content')
    <div class="page-header">
        <div>
            <h1>Formateador y Validador JSON</h1>
            <p>Embellece, valida, minifica y ordena claves alfabéticamente al instante.</p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <select id="json-indent" class="select" style="width: auto;">
                <option value="2">Indent: 2 espacios</option>
                <option value="4">Indent: 4 espacios</option>
                <option value="tab">Indent: Tabulador</option>
            </select>
            <button type="button" class="btn btn-secondary" id="btn-sample">Cargar ejemplo</button>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-primary" id="btn-format">Formatear</button>
        <button type="button" class="btn btn-secondary" id="btn-minify">Minificar</button>
        <button type="button" class="btn btn-secondary" id="btn-sort">Ordenar claves</button>
        <button type="button" class="btn btn-secondary" id="btn-copy">Copiar salida</button>
        <button type="button" class="btn btn-secondary" id="btn-download">Descargar .json</button>
        <button type="button" class="btn btn-ghost" id="btn-clear">Limpiar</button>
    </div>

    <div id="json-status" class="alert alert-info mb-3 hidden"></div>

    <div class="split-layout">
        <section class="card">
            <div class="field">
                <label class="field-label" for="json-input">
                    <span>Entrada JSON</span>
                    <span id="json-in-meta" class="mono text-dim">0 B</span>
                </label>
                <textarea id="json-input" class="textarea mono" rows="16" placeholder='{"hola": "mundo", "herramientas": ["slug", "pomodoro"]}'></textarea>
            </div>
        </section>

        <section class="card">
            <div class="field">
                <label class="field-label" for="json-output">
                    <span>Salida</span>
                    <span id="json-out-meta" class="mono text-dim">0 B</span>
                </label>
                <textarea id="json-output" class="textarea mono" rows="16" readonly placeholder="Aquí aparecerá el JSON formateado..."></textarea>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('json-input');
    const output = document.getElementById('json-output');
    const indentEl = document.getElementById('json-indent');
    const status = document.getElementById('json-status');
    const inMeta = document.getElementById('json-in-meta');
    const outMeta = document.getElementById('json-out-meta');

    const getIndent = () => indentEl.value === 'tab' ? '\t' : parseInt(indentEl.value, 10);

    function formatBytes(str) {
        const bytes = new Blob([str]).size;
        return bytes < 1024 ? `${bytes} B` : `${(bytes / 1024).toFixed(2)} KB`;
    }

    function measure(val, depth = 1) {
        if (val === null || typeof val !== 'object') return { keys: 0, depth };
        const entries = Object.values(val);
        let keys = Array.isArray(val) ? 0 : Object.keys(val).length;
        let maxD = depth;
        for (const item of entries) {
            const sub = measure(item, depth + 1);
            keys += sub.keys;
            if (sub.depth > maxD) maxD = sub.depth;
        }
        return { keys, depth: maxD };
    }

    function sortDeep(val) {
        if (Array.isArray(val)) return val.map(sortDeep);
        if (val !== null && typeof val === 'object') {
            return Object.keys(val).sort().reduce((acc, k) => {
                acc[k] = sortDeep(val[k]);
                return acc;
            }, {});
        }
        return val;
    }

    function showStatus(msg, type = 'success') {
        status.className = `alert alert-${type} mb-3`;
        status.textContent = msg;
        status.classList.remove('hidden');
    }

    function process(mode = 'format') {
        inMeta.textContent = formatBytes(input.value);
        if (!input.value.trim()) {
            output.value = '';
            outMeta.textContent = '0 B';
            status.classList.add('hidden');
            return;
        }
        try {
            let parsed = JSON.parse(input.value);
            if (mode === 'sort') parsed = sortDeep(parsed);
            const result = mode === 'minify'
                ? JSON.stringify(parsed)
                : JSON.stringify(parsed, null, getIndent());
            output.value = result;
            outMeta.textContent = formatBytes(result);
            const m = measure(parsed);
            showStatus(`JSON válido · ${m.keys} claves · profundidad ${m.depth}`, 'success');
        } catch (err) {
            output.value = '';
            outMeta.textContent = '0 B';
            showStatus(`JSON inválido: ${err.message}`, 'danger');
        }
    }

    document.getElementById('btn-format').addEventListener('click', () => process('format'));
    document.getElementById('btn-minify').addEventListener('click', () => process('minify'));
    document.getElementById('btn-sort').addEventListener('click', () => process('sort'));
    indentEl.addEventListener('change', () => { if (input.value.trim()) process('format'); });
    input.addEventListener('input', () => process('format'));
    document.getElementById('btn-copy').addEventListener('click', () => DevBox.copy(output.value, 'JSON copiado'));
    document.getElementById('btn-clear').addEventListener('click', () => {
        input.value = '';
        output.value = '';
        status.classList.add('hidden');
        inMeta.textContent = '0 B';
        outMeta.textContent = '0 B';
    });
    document.getElementById('btn-download').addEventListener('click', () => {
        if (!output.value) return DevBox.toast('No hay JSON válido para descargar', 'danger');
        const blob = new Blob([output.value], { type: 'application/json' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'devbox-formatted.json';
        a.click();
        URL.revokeObjectURL(a.href);
    });
    document.getElementById('btn-sample').addEventListener('click', () => {
        input.value = JSON.stringify({
            proyecto: 'DevBox',
            version: '1.0.0',
            activo: true,
            herramientas: [
                { nombre: 'Slug', categoria: 'Texto' },
                { nombre: 'Pomodoro', categoria: 'Productividad' }
            ],
            autor: { rol: 'Programador', lenguaje: 'PHP / Laravel' }
        });
        process('format');
    });
})();
</script>
@endpush
