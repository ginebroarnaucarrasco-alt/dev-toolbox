@extends('layouts.app')

@section('title', 'Timestamp y Cron')
@section('topbar_title', 'Conversor de Timestamps Unix y Cron')
@section('page_id', 'timestamp')

@section('content')
    <div class="page-header">
        <div>
            <h1>Timestamp Unix y Expresiones Cron</h1>
            <p>Convierte fechas y marcas de tiempo Unix (segundos o milisegundos) y arma expresiones Cron al vuelo.</p>
        </div>
    </div>

    <section class="card mb-4">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <div class="text-sm text-muted">Timestamp Unix actual (segundos)</div>
                <div id="live-unix" class="mono" style="font-size: 30px; font-weight: 700; color: var(--accent-text);">—</div>
            </div>
            <div class="flex gap-2 flex-wrap">
                <button type="button" class="btn btn-primary" id="btn-copy-now-s">Copiar segundos</button>
                <button type="button" class="btn btn-secondary" id="btn-copy-now-ms">Copiar milisegundos</button>
            </div>
        </div>
    </section>

    <div class="grid grid-2 mb-4">
        <section class="card">
            <h2 class="card-title mb-3">Timestamp → Fecha legible</h2>
            <div class="flex gap-2 mb-3">
                <input id="ts-input" type="text" class="input mono" placeholder="Ej: 1766085600">
                <button type="button" class="btn btn-secondary" id="btn-ts-now">Ahora</button>
            </div>
            <div class="grid" style="gap: 8px;" id="ts-results">
                <div class="output-box" style="padding: 9px 12px;"><div><div class="text-dim" style="font-size:10px;">LOCAL</div><div id="ts-local" class="mono text-sm">—</div></div></div>
                <div class="output-box" style="padding: 9px 12px;"><div><div class="text-dim" style="font-size:10px;">ISO 8601 (UTC)</div><div id="ts-iso" class="mono text-sm">—</div></div></div>
                <div class="output-box" style="padding: 9px 12px;"><div><div class="text-dim" style="font-size:10px;">TIEMPO RELATIVO</div><div id="ts-rel" class="mono text-sm">—</div></div></div>
            </div>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Fecha → Timestamp Unix</h2>
            <div class="field mb-3">
                <label class="field-label" for="date-input">Fecha y hora local</label>
                <input id="date-input" type="datetime-local" class="input mono">
            </div>
            <div class="grid" style="gap: 8px;">
                <div class="output-box" style="padding: 9px 12px;">
                    <div><div class="text-dim" style="font-size:10px;">SEGUNDOS</div><div id="date-s" class="mono">—</div></div>
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-copy-date-s">Copiar</button>
                </div>
                <div class="output-box" style="padding: 9px 12px;">
                    <div><div class="text-dim" style="font-size:10px;">MILISEGUNDOS</div><div id="date-ms" class="mono">—</div></div>
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-copy-date-ms">Copiar</button>
                </div>
            </div>
        </section>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Constructor rápido de Cron (Laravel Schedule)</h2>
            <button type="button" class="btn btn-secondary btn-sm" id="btn-copy-cron">Copiar expresión</button>
        </div>
        <div class="flex flex-wrap gap-2 mb-3">
            @foreach([
                ['Cada minuto', '* * * * *'],
                ['Cada 5 min', '*/5 * * * *'],
                ['Cada hora', '0 * * * *'],
                ['Cada día 00:00', '0 0 * * *'],
                ['L-V a las 09:00', '0 9 * * 1-5'],
                ['Domingos 03:00', '0 3 * * 0'],
            ] as [$lbl, $expr])
                <button type="button" class="btn btn-secondary btn-sm cron-preset" data-cron="{{ $expr }}">{{ $lbl }}</button>
            @endforeach
        </div>
        <div class="grid grid-4 mb-3">
            <div class="field"><label class="field-label">Minuto (0-59)</label><input id="cron-min" class="input mono" value="0"></div>
            <div class="field"><label class="field-label">Hora (0-23)</label><input id="cron-hour" class="input mono" value="9"></div>
            <div class="field"><label class="field-label">Día mes (1-31)</label><input id="cron-dom" class="input mono" value="*"></div>
            <div class="field"><label class="field-label">Mes (1-12) / Día sem (0-6)</label><div class="flex gap-2"><input id="cron-mon" class="input mono" value="*"><input id="cron-dow" class="input mono" value="1-5"></div></div>
        </div>
        <div class="output-box">
            <span id="cron-output" style="color: var(--accent-text); font-size: 16px;">0 9 * * 1-5</span>
            <span id="cron-laravel" class="text-sm text-dim mono">$schedule->command('...')->cron('0 9 * * 1-5');</span>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const liveUnix = document.getElementById('live-unix');
    const tsInput = document.getElementById('ts-input');
    const dateInput = document.getElementById('date-input');

    const updateLive = () => {
        liveUnix.textContent = Math.floor(Date.now() / 1000);
    };
    updateLive();
    setInterval(updateLive, 1000);

    document.getElementById('btn-copy-now-s').addEventListener('click', () => DevBox.copy(String(Math.floor(Date.now() / 1000))));
    document.getElementById('btn-copy-now-ms').addEventListener('click', () => DevBox.copy(String(Date.now())));

    function relativeText(ms) {
        const diffSec = Math.round((ms - Date.now()) / 1000);
        const abs = Math.abs(diffSec);
        const rtf = new Intl.RelativeTimeFormat('es', { numeric: 'auto' });
        if (abs < 60) return rtf.format(diffSec, 'second');
        if (abs < 3600) return rtf.format(Math.round(diffSec / 60), 'minute');
        if (abs < 86400) return rtf.format(Math.round(diffSec / 3600), 'hour');
        return rtf.format(Math.round(diffSec / 86400), 'day');
    }

    function convertTs() {
        const raw = tsInput.value.trim();
        if (!raw || isNaN(Number(raw))) {
            document.getElementById('ts-local').textContent = '—';
            document.getElementById('ts-iso').textContent = '—';
            document.getElementById('ts-rel').textContent = '—';
            return;
        }
        const num = Number(raw);
        const ms = Math.abs(num) > 1e11 ? num : num * 1000;
        const d = new Date(ms);
        document.getElementById('ts-local').textContent = d.toLocaleString('es-ES');
        document.getElementById('ts-iso').textContent = d.toISOString();
        document.getElementById('ts-rel').textContent = relativeText(ms);
    }

    function convertDate() {
        if (!dateInput.value) return;
        const ms = new Date(dateInput.value).getTime();
        document.getElementById('date-s').textContent = Math.floor(ms / 1000);
        document.getElementById('date-ms').textContent = ms;
    }

    tsInput.value = String(Math.floor(Date.now() / 1000));
    convertTs();
    const nowLocal = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    dateInput.value = nowLocal;
    convertDate();

    tsInput.addEventListener('input', convertTs);
    document.getElementById('btn-ts-now').addEventListener('click', () => {
        tsInput.value = String(Math.floor(Date.now() / 1000));
        convertTs();
    });
    dateInput.addEventListener('input', convertDate);
    document.getElementById('btn-copy-date-s').addEventListener('click', () => DevBox.copy(document.getElementById('date-s').textContent));
    document.getElementById('btn-copy-date-ms').addEventListener('click', () => DevBox.copy(document.getElementById('date-ms').textContent));

    // Cron
    const cronIds = ['cron-min', 'cron-hour', 'cron-dom', 'cron-mon', 'cron-dow'];
    const updateCron = () => {
        const expr = cronIds.map((id) => document.getElementById(id).value.trim() || '*').join(' ');
        document.getElementById('cron-output').textContent = expr;
        document.getElementById('cron-laravel').textContent = `$schedule->command('...')->cron('${expr}');`;
    };
    cronIds.forEach((id) => document.getElementById(id).addEventListener('input', updateCron));
    document.querySelectorAll('.cron-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            const parts = btn.dataset.cron.split(' ');
            cronIds.forEach((id, i) => { document.getElementById(id).value = parts[i]; });
            updateCron();
        });
    });
    document.getElementById('btn-copy-cron').addEventListener('click', () => DevBox.copy(document.getElementById('cron-output').textContent, 'Expresión Cron copiada'));
})();
</script>
@endpush
