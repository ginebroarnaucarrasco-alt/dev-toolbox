@extends('layouts.app')

@section('title', 'Editor Markdown')
@section('topbar_title', 'Editor y Vista Previa Markdown')
@section('page_id', 'markdown')

@section('content')
    <div class="page-header">
        <div>
            <h1>Editor Markdown y Notas Rápidas</h1>
            <p>Escribe notas técnicas, borradores de README o snippets con vista previa instantánea y autoguardado local.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" class="btn btn-secondary" id="btn-md-copy-html">Copiar HTML</button>
            <button type="button" class="btn btn-ghost" id="btn-md-reset">Restaurar ejemplo</button>
        </div>
    </div>

    <div class="split-layout">
        <section class="card">
            <div class="field">
                <label class="field-label" for="md-input">
                    <span>Markdown</span>
                    <span class="text-dim" id="md-saved">Autoguardado local</span>
                </label>
                <textarea id="md-input" class="textarea mono" rows="18"></textarea>
            </div>
        </section>

        <section class="card">
            <div class="field">
                <span class="field-label">Vista previa</span>
                <div id="md-preview" class="md-preview"></div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const STORAGE_KEY = 'devbox_markdown_note';
    const input = document.getElementById('md-input');
    const preview = document.getElementById('md-preview');

    const sample = `# Notas del Sprint

Aquí puedes redactar **documentación rápida**, listas de control o fragmentos de código.

## Tareas técnicas
- Configurar \`composer run setup\`
- Revisar consultas *Eloquent*
- Probar [DevBox](/) en móvil

> Tip: todo lo que escribas aquí se guarda automáticamente en tu navegador.

\`\`\`php
Route::get('/herramientas/slug', [SlugController::class, 'index']);
\`\`\``;

    function parseMarkdown(md) {
        let html = DevBox.escapeHtml(md);

        // Bloques de código
        html = html.replace(/```(\w*)\n([\s\S]*?)```/g, (_, lang, code) => `<pre><code class="lang-${lang}">${code.trim()}</code></pre>`);
        // Inline code
        html = html.replace(/`([^`\n]+)`/g, '<code>$1</code>');
        // Encabezados
        html = html.replace(/^### (.+)$/gm, '<h3>$1</h3>');
        html = html.replace(/^## (.+)$/gm, '<h2>$1</h2>');
        html = html.replace(/^# (.+)$/gm, '<h1>$1</h1>');
        // HR
        html = html.replace(/^---$/gm, '<hr>');
        // Citas
        html = html.replace(/^&gt; (.+)$/gm, '<blockquote>$1</blockquote>');
        // Negrita y cursiva
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        // Enlaces seguros
        html = html.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]*)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
        // Listas
        html = html.replace(/(?:^- .+(?:\n|$))+/gm, (block) => {
            const items = block.trim().split('\n').map((l) => `<li>${l.replace(/^- /, '')}</li>`).join('');
            return `<ul>${items}</ul>`;
        });
        // Párrafos simples
        html = html.split(/\n{2,}/).map((chunk) => {
            const t = chunk.trim();
            if (!t) return '';
            if (/^<(h[1-3]|ul|ol|pre|blockquote|hr)/.test(t)) return t;
            return `<p>${t.replace(/\n/g, '<br>')}</p>`;
        }).join('\n');

        return html;
    }

    let currentHtml = '';
    function render() {
        currentHtml = parseMarkdown(input.value);
        preview.innerHTML = currentHtml;
        localStorage.setItem(STORAGE_KEY, input.value);
    }

    input.value = localStorage.getItem(STORAGE_KEY) || sample;
    render();
    input.addEventListener('input', render);
    document.getElementById('btn-md-copy-html').addEventListener('click', () => DevBox.copy(currentHtml, 'HTML copiado'));
    document.getElementById('btn-md-reset').addEventListener('click', () => {
        input.value = sample;
        render();
        DevBox.toast('Ejemplo restaurado');
    });
})();
</script>
@endpush
