@extends('layouts.app')

@section('title', 'Codificador Base64 / URL / HTML')
@section('topbar_title', 'Codificador Base64, URL y HTML')
@section('page_id', 'encoder')

@section('content')
    <div class="page-header">
        <div>
            <h1>Base64, URL y HTML Entities</h1>
            <p>Codifica y decodifica con soporte completo UTF-8 (acentos, ñ, emojis) e inspecciona query parameters de URLs.</p>
        </div>
        <div class="pill-tabs" id="enc-tabs">
            <button type="button" class="pill-tab active" data-mode="base64">Base64</button>
            <button type="button" class="pill-tab" data-mode="url">URL</button>
            <button type="button" class="pill-tab" data-mode="html">HTML Entities</button>
        </div>
    </div>

    <div class="split-layout">
        <section class="card">
            <div class="field mb-3">
                <label class="field-label" for="enc-input">Entrada</label>
                <textarea id="enc-input" class="textarea mono" rows="7" placeholder="Escribe texto plano, Base64 o una URL con ?param=valor..."></textarea>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" id="btn-encode">Codificar →</button>
                <button type="button" class="btn btn-secondary" id="btn-decode">← Decodificar</button>
                <button type="button" class="btn btn-secondary" id="btn-swap">⇅ Intercambiar</button>
                <button type="button" class="btn btn-ghost" id="btn-clear">Limpiar</button>
            </div>
        </section>

        <section class="card">
            <div class="field mb-3">
                <label class="field-label" for="enc-output">Resultado</label>
                <textarea id="enc-output" class="textarea mono" rows="7" readonly placeholder="Aquí aparecerá el resultado..."></textarea>
            </div>
            <div class="flex gap-2">
                <button type="button" class="btn btn-primary" id="btn-copy">Copiar resultado</button>
            </div>
        </section>
    </div>

    <section class="card mt-4 hidden" id="query-inspector">
        <div class="card-header">
            <h2 class="card-title">Parámetros detectados en la URL</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Clave</th><th>Valor decodificado</th></tr>
                </thead>
                <tbody id="query-tbody"></tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('enc-input');
    const output = document.getElementById('enc-output');
    const queryBox = document.getElementById('query-inspector');
    const queryBody = document.getElementById('query-tbody');
    let mode = 'base64';

    const utf8ToBase64 = (str) => {
        const bytes = new TextEncoder().encode(str);
        let bin = '';
        bytes.forEach((b) => { bin += String.fromCharCode(b); });
        return btoa(bin);
    };

    const base64ToUtf8 = (b64) => {
        const bin = atob(b64.trim());
        const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
        return new TextDecoder().decode(bytes);
    };

    const encodeHtml = (str) => str.replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[ch]));

    const decodeHtml = (str) => {
        const ta = document.createElement('textarea');
        ta.innerHTML = str;
        return ta.value;
    };

    function inspectUrl(raw) {
        if (mode !== 'url' || !raw.includes('?')) {
            queryBox.classList.add('hidden');
            return;
        }
        try {
            const urlObj = new URL(raw.startsWith('http') ? raw : `https://example.com/${raw.replace(/^\/?/, '')}`);
            const entries = Array.from(urlObj.searchParams.entries());
            if (!entries.length) {
                queryBox.classList.add('hidden');
                return;
            }
            queryBody.innerHTML = entries.map(([k, v]) => `
                <tr>
                    <td class="mono" style="color:var(--accent-text)">${DevBox.escapeHtml(k)}</td>
                    <td class="mono">${DevBox.escapeHtml(v)}</td>
                </tr>`).join('');
            queryBox.classList.remove('hidden');
        } catch {
            queryBox.classList.add('hidden');
        }
    }

    document.querySelectorAll('#enc-tabs .pill-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('#enc-tabs .pill-tab').forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            mode = tab.dataset.mode;
            inspectUrl(input.value);
        });
    });

    document.getElementById('btn-encode').addEventListener('click', () => {
        try {
            if (mode === 'base64') output.value = utf8ToBase64(input.value);
            else if (mode === 'url') output.value = encodeURIComponent(input.value);
            else output.value = encodeHtml(input.value);
            inspectUrl(input.value);
        } catch (err) {
            DevBox.toast('Error al codificar: ' + err.message, 'danger');
        }
    });

    document.getElementById('btn-decode').addEventListener('click', () => {
        try {
            if (mode === 'base64') output.value = base64ToUtf8(input.value);
            else if (mode === 'url') output.value = decodeURIComponent(input.value);
            else output.value = decodeHtml(input.value);
            inspectUrl(input.value);
        } catch (err) {
            DevBox.toast('Entrada inválida para decodificar', 'danger');
        }
    });

    document.getElementById('btn-swap').addEventListener('click', () => {
        const tmp = input.value;
        input.value = output.value;
        output.value = tmp;
        inspectUrl(input.value);
    });
    document.getElementById('btn-copy').addEventListener('click', () => DevBox.copy(output.value));
    document.getElementById('btn-clear').addEventListener('click', () => {
        input.value = '';
        output.value = '';
        queryBox.classList.add('hidden');
    });
    input.addEventListener('input', () => inspectUrl(input.value));
})();
</script>
@endpush
