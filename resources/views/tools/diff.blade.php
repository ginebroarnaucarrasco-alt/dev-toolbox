@extends('layouts.app')

@section('title', 'Comparador Diff')
@section('topbar_title', 'Comparador de Texto y Código (Diff)')
@section('page_id', 'diff')

@section('content')
    <div class="page-header">
        <div>
            <h1>Comparador de Texto (Diff)</h1>
            <p>Compara dos versiones de texto o código línea por línea para detectar adiciones y eliminaciones.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" class="btn btn-secondary" id="btn-diff-sample">Cargar ejemplo</button>
            <button type="button" class="btn btn-primary" id="btn-diff-run">Comparar</button>
        </div>
    </div>

    <div class="grid grid-2 mb-4">
        <section class="card">
            <div class="field">
                <label class="field-label" for="diff-a">Texto original (A)</label>
                <textarea id="diff-a" class="textarea mono" rows="10" placeholder="Pega la versión original..."></textarea>
            </div>
        </section>
        <section class="card">
            <div class="field">
                <label class="field-label" for="diff-b">Texto modificado (B)</label>
                <textarea id="diff-b" class="textarea mono" rows="10" placeholder="Pega la versión nueva..."></textarea>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Resultado de la comparación</h2>
            <div class="flex gap-2" id="diff-summary"></div>
        </div>
        <div class="table-wrap" style="border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-input);">
            <table class="diff-table">
                <tbody id="diff-body">
                    <tr><td class="empty-state">Introduce dos textos y pulsa «Comparar».</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const aEl = document.getElementById('diff-a');
    const bEl = document.getElementById('diff-b');
    const body = document.getElementById('diff-body');
    const summary = document.getElementById('diff-summary');

    function computeDiff(aLines, bLines) {
        const m = aLines.length;
        const n = bLines.length;
        const dp = Array.from({ length: m + 1 }, () => new Array(n + 1).fill(0));
        for (let i = m - 1; i >= 0; i--) {
            for (let j = n - 1; j >= 0; j--) {
                dp[i][j] = aLines[i] === bLines[j] ? 1 + dp[i + 1][j + 1] : Math.max(dp[i + 1][j], dp[i][j + 1]);
            }
        }
        const out = [];
        let i = 0, j = 0, lineA = 1, lineB = 1;
        while (i < m && j < n) {
            if (aLines[i] === bLines[j]) {
                out.push({ type: 'eq', a: lineA++, b: lineB++, text: aLines[i] });
                i++; j++;
            } else if (dp[i + 1][j] >= dp[i][j + 1]) {
                out.push({ type: 'del', a: lineA++, b: '', text: aLines[i] });
                i++;
            } else {
                out.push({ type: 'add', a: '', b: lineB++, text: bLines[j] });
                j++;
            }
        }
        while (i < m) out.push({ type: 'del', a: lineA++, b: '', text: aLines[i++] });
        while (j < n) out.push({ type: 'add', a: '', b: lineB++, text: bLines[j++] });
        return out;
    }

    function runDiff() {
        const rows = computeDiff(aEl.value.split('\n'), bEl.value.split('\n'));
        const added = rows.filter((r) => r.type === 'add').length;
        const removed = rows.filter((r) => r.type === 'del').length;
        summary.innerHTML = `<span class="badge badge-success">+${added} añadida(s)</span> <span class="badge badge-danger">-${removed} eliminada(s)</span>`;
        body.innerHTML = rows.map((r) => {
            const cls = r.type === 'add' ? 'diff-add' : (r.type === 'del' ? 'diff-del' : '');
            const sign = r.type === 'add' ? '+' : (r.type === 'del' ? '-' : ' ');
            return `<tr class="${cls}"><td class="diff-num">${r.a}</td><td class="diff-num">${r.b}</td><td class="diff-sign">${sign}</td><td>${DevBox.escapeHtml(r.text)}</td></tr>`;
        }).join('');
    }

    document.getElementById('btn-diff-run').addEventListener('click', runDiff);
    document.getElementById('btn-diff-sample').addEventListener('click', () => {
        aEl.value = `Route::get('/posts', [PostController::class, 'index']);\nRoute::get('/posts/{id}', [PostController::class, 'show']);\nRoute::delete('/posts/{id}', [PostController::class, 'destroy']);`;
        bEl.value = `Route::get('/posts', [PostController::class, 'index'])->name('posts.index');\nRoute::get('/posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');\nRoute::post('/posts', [PostController::class, 'store'])->name('posts.store');\nRoute::delete('/posts/{post:slug}', [PostController::class, 'destroy'])->name('posts.destroy');`;
        runDiff();
    });
})();
</script>
@endpush
