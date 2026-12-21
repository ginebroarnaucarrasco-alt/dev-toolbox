@extends('layouts.app')

@section('title', 'Decodificador JWT')
@section('topbar_title', 'Decodificador JWT')
@section('page_id', 'jwt')

@section('content')
    <div class="page-header">
        <div>
            <h1>Decodificador JWT</h1>
            <p>Inspecciona Header y Payload de un JSON Web Token de forma 100% local (tu token nunca sale del navegador).</p>
        </div>
        <button type="button" class="btn btn-secondary" id="btn-jwt-sample">Cargar ejemplo</button>
    </div>

    <section class="card mb-4">
        <div class="field">
            <label class="field-label" for="jwt-input">Token JWT</label>
            <textarea id="jwt-input" class="textarea mono" rows="4" placeholder="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."></textarea>
        </div>
        <div id="jwt-status" class="alert alert-info mt-3 hidden"></div>
    </section>

    <div class="grid grid-2">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Header</h2>
                <button type="button" class="btn btn-secondary btn-sm" id="btn-copy-header">Copiar</button>
            </div>
            <pre class="code-block" id="jwt-header">—</pre>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Payload</h2>
                <button type="button" class="btn btn-secondary btn-sm" id="btn-copy-payload">Copiar</button>
            </div>
            <pre class="code-block" id="jwt-payload">—</pre>
        </section>
    </div>

    <section class="card mt-4 hidden" id="jwt-claims-card">
        <div class="card-header">
            <h2 class="card-title">Claims temporales y metadatos</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Claim</th><th>Significado</th><th>Valor</th></tr></thead>
                <tbody id="jwt-claims-body"></tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('jwt-input');
    const headerEl = document.getElementById('jwt-header');
    const payloadEl = document.getElementById('jwt-payload');
    const status = document.getElementById('jwt-status');
    const claimsCard = document.getElementById('jwt-claims-card');
    const claimsBody = document.getElementById('jwt-claims-body');

    function decodePart(part) {
        const padded = part.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(part.length / 4) * 4, '=');
        const bin = atob(padded);
        const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
        return JSON.parse(new TextDecoder().decode(bytes));
    }

    function parseJwt() {
        const raw = input.value.trim();
        if (!raw) {
            headerEl.textContent = '—';
            payloadEl.textContent = '—';
            status.classList.add('hidden');
            claimsCard.classList.add('hidden');
            return;
        }
        const parts = raw.split('.');
        if (parts.length !== 3) {
            status.className = 'alert alert-danger mt-3';
            status.textContent = 'Un JWT válido debe tener 3 segmentos separados por puntos (header.payload.signature).';
            status.classList.remove('hidden');
            claimsCard.classList.add('hidden');
            return;
        }
        try {
            const header = decodePart(parts[0]);
            const payload = decodePart(parts[1]);
            headerEl.textContent = JSON.stringify(header, null, 2);
            payloadEl.textContent = JSON.stringify(payload, null, 2);

            if (payload.exp) {
                const expMs = payload.exp * 1000;
                const expired = Date.now() >= expMs;
                const expDate = new Date(expMs).toLocaleString('es-ES');
                status.className = `alert ${expired ? 'alert-danger' : 'alert-success'} mt-3`;
                status.textContent = expired
                    ? `Token EXPIRADO el ${expDate}`
                    : `Token VIGENTE hasta el ${expDate}`;
            } else {
                status.className = 'alert alert-warning mt-3';
                status.textContent = 'JWT decodificado (no contiene claim de expiración "exp").';
            }
            status.classList.remove('hidden');

            const claimDefs = [
                ['iss', 'Emisor (Issuer)', false],
                ['sub', 'Sujeto (Subject)', false],
                ['aud', 'Audiencia (Audience)', false],
                ['iat', 'Emitido el (Issued At)', true],
                ['nbf', 'Válido desde (Not Before)', true],
                ['exp', 'Expira el (Expiration)', true],
            ];
            const rows = claimDefs
                .filter(([k]) => payload[k] !== undefined)
                .map(([k, desc, isTime]) => {
                    const val = isTime ? new Date(payload[k] * 1000).toLocaleString('es-ES') : JSON.stringify(payload[k]);
                    return `<tr><td class="mono" style="color:var(--accent-text)">${k}</td><td class="text-muted">${desc}</td><td class="mono">${DevBox.escapeHtml(val)}</td></tr>`;
                });
            if (rows.length) {
                claimsBody.innerHTML = rows.join('');
                claimsCard.classList.remove('hidden');
            } else {
                claimsCard.classList.add('hidden');
            }
        } catch (err) {
            status.className = 'alert alert-danger mt-3';
            status.textContent = 'No se pudo decodificar el JWT: ' + err.message;
            status.classList.remove('hidden');
            claimsCard.classList.add('hidden');
        }
    }

    input.addEventListener('input', parseJwt);
    document.getElementById('btn-copy-header').addEventListener('click', () => DevBox.copy(headerEl.textContent));
    document.getElementById('btn-copy-payload').addEventListener('click', () => DevBox.copy(payloadEl.textContent));
    document.getElementById('btn-jwt-sample').addEventListener('click', () => {
        const b64u = (obj) => btoa(JSON.stringify(obj)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        const now = Math.floor(Date.now() / 1000);
        input.value = `${b64u({ alg: 'HS256', typ: 'JWT' })}.${b64u({ sub: 'dev_42', name: 'Dev User', role: 'developer', iss: 'devbox.local', iat: now - 300, exp: now + 7200 })}.firma_de_ejemplo`;
        parseJwt();
    });
})();
</script>
@endpush
