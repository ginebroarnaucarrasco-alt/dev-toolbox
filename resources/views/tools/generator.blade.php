@extends('layouts.app')

@section('title', 'Hash, UUID y Contraseñas')
@section('topbar_title', 'Generador de Hash, UUID y Contraseñas')
@section('page_id', 'generator')

@section('content')
    <div class="page-header">
        <div>
            <h1>Hash, UUID / ULID y Contraseñas</h1>
            <p>Genera identificadores y hashes directamente con PHP/Laravel, además de contraseñas seguras locales.</p>
        </div>
    </div>

    <div class="grid grid-2 mb-4">
        {{-- UUID / ULID --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Generador UUID v4 / ULID</h2>
                <span class="badge badge-accent">Laravel Str</span>
            </div>
            <div class="flex flex-wrap gap-2 items-center mb-3">
                <select id="id-type" class="select" style="width: auto;">
                    <option value="uuid">UUID v4</option>
                    <option value="ulid">ULID</option>
                </select>
                <input id="id-count" type="number" min="1" max="25" value="5" class="input mono" style="width: 82px;">
                <label class="checkbox-row">
                    <input type="checkbox" id="id-upper">
                    <span>MAYÚSCULAS</span>
                </label>
                <button type="button" class="btn btn-primary" id="btn-gen-ids">Generar</button>
            </div>
            <textarea id="id-output" class="textarea mono" rows="6" readonly placeholder="Pulsa «Generar» para obtener UUIDs o ULIDs..."></textarea>
            <button type="button" class="btn btn-secondary btn-sm mt-2" id="btn-copy-ids">Copiar todos</button>
        </section>

        {{-- Password Generator --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Generador de contraseñas seguras</h2>
                <span id="pw-strength" class="badge badge-success">Fuerte</span>
            </div>
            <div class="output-box mb-3">
                <span id="pw-output" style="font-size: 15px; color: var(--accent-text);">—</span>
                <button type="button" class="btn btn-secondary btn-sm" id="btn-copy-pw">Copiar</button>
            </div>
            <div class="field mb-3">
                <label class="field-label" for="pw-len">
                    <span>Longitud</span>
                    <span id="pw-len-val" class="mono">20 caracteres</span>
                </label>
                <input type="range" id="pw-len" min="8" max="64" value="20" style="accent-color: var(--accent);">
            </div>
            <div class="flex flex-wrap gap-3 mb-3">
                <label class="checkbox-row"><input type="checkbox" id="pw-upper" checked><span>Mayúsculas</span></label>
                <label class="checkbox-row"><input type="checkbox" id="pw-lower" checked><span>Minúsculas</span></label>
                <label class="checkbox-row"><input type="checkbox" id="pw-num" checked><span>Números</span></label>
                <label class="checkbox-row"><input type="checkbox" id="pw-sym" checked><span>Símbolos</span></label>
            </div>
            <button type="button" class="btn btn-primary" id="btn-gen-pw">Regenerar contraseña</button>
        </section>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Generador y verificador de Hashes</h2>
            <span class="badge badge-accent">PHP / Bcrypt</span>
        </div>
        <div class="flex flex-wrap gap-3 items-end mb-3">
            <div class="field" style="flex: 1; min-width: 240px;">
                <label class="field-label" for="hash-input">Texto a cifrar</label>
                <input type="text" id="hash-input" class="input mono" placeholder="Escribe un texto o contraseña...">
            </div>
            <div class="field" style="width: 120px;">
                <label class="field-label" for="bcrypt-rounds">Rounds Bcrypt</label>
                <input type="number" id="bcrypt-rounds" class="input mono" min="4" max="14" value="10">
            </div>
            <button type="button" class="btn btn-primary" id="btn-gen-hash">Calcular hashes</button>
        </div>

        <div class="grid" style="gap: 10px;" id="hash-results">
            @foreach(['md5' => 'MD5', 'sha1' => 'SHA-1', 'sha256' => 'SHA-256', 'sha512' => 'SHA-512', 'crc32' => 'CRC32B', 'bcrypt' => 'Bcrypt (Laravel Hash)'] as $key => $label)
                <div class="output-box" style="min-height: 44px; padding: 9px 12px;">
                    <div style="min-width: 0; flex: 1;">
                        <div class="text-dim" style="font-size: 10px; text-transform: uppercase;">{{ $label }}</div>
                        <div id="hash-{{ $key }}" class="mono" style="font-size: 12.5px;">—</div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm copy-hash" data-target="hash-{{ $key }}">Copiar</button>
                </div>
            @endforeach
        </div>

        <div class="mt-4" style="border-top: 1px solid var(--border); padding-top: 16px;">
            <h3 class="card-title mb-2">Verificar hash Bcrypt</h3>
            <div class="grid grid-2 mb-2">
                <input type="text" id="verify-text" class="input mono" placeholder="Texto en claro">
                <input type="text" id="verify-hash" class="input mono" placeholder="$2y$10$...">
            </div>
            <div class="flex items-center gap-3 flex-wrap">
                <button type="button" class="btn btn-secondary" id="btn-verify-bcrypt">Verificar coincidencia</button>
                <span id="verify-result" class="text-sm"></span>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(() => {
    // UUID / ULID
    document.getElementById('btn-gen-ids').addEventListener('click', async () => {
        try {
            const res = await DevBox.api('{{ route('tools.generator.ids') }}', {
                method: 'POST',
                body: {
                    type: document.getElementById('id-type').value,
                    count: parseInt(document.getElementById('id-count').value, 10) || 5,
                    uppercase: document.getElementById('id-upper').checked,
                },
            });
            document.getElementById('id-output').value = res.items.join('\n');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    });
    document.getElementById('btn-copy-ids').addEventListener('click', () => {
        DevBox.copy(document.getElementById('id-output').value, 'Identificadores copiados');
    });

    // Password
    const pwLen = document.getElementById('pw-len');
    const pwLenVal = document.getElementById('pw-len-val');
    const pwOut = document.getElementById('pw-output');
    const pwStrength = document.getElementById('pw-strength');

    function generatePassword() {
        const len = parseInt(pwLen.value, 10);
        pwLenVal.textContent = `${len} caracteres`;
        let charset = '';
        if (document.getElementById('pw-upper').checked) charset += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        if (document.getElementById('pw-lower').checked) charset += 'abcdefghijklmnopqrstuvwxyz';
        if (document.getElementById('pw-num').checked) charset += '0123456789';
        if (document.getElementById('pw-sym').checked) charset += '!@#$%^&*()-_=+[]{}';
        if (!charset) {
            pwOut.textContent = 'Selecciona al menos un juego de caracteres';
            return;
        }
        const arr = new Uint32Array(len);
        crypto.getRandomValues(arr);
        const pwd = Array.from(arr, (n) => charset[n % charset.length]).join('');
        pwOut.textContent = pwd;

        const entropy = Math.round(len * Math.log2(charset.length));
        if (entropy >= 80) { pwStrength.className = 'badge badge-success'; pwStrength.textContent = `Muy fuerte (${entropy} bits)`; }
        else if (entropy >= 60) { pwStrength.className = 'badge badge-info'; pwStrength.textContent = `Fuerte (${entropy} bits)`; }
        else { pwStrength.className = 'badge badge-warning'; pwStrength.textContent = `Media (${entropy} bits)`; }
    }

    pwLen.addEventListener('input', generatePassword);
    document.getElementById('btn-gen-pw').addEventListener('click', generatePassword);
    document.getElementById('btn-copy-pw').addEventListener('click', () => DevBox.copy(pwOut.textContent, 'Contraseña copiada'));
    ['pw-upper', 'pw-lower', 'pw-num', 'pw-sym'].forEach((id) => {
        document.getElementById(id).addEventListener('change', generatePassword);
    });
    generatePassword();

    // Hashes
    document.getElementById('btn-gen-hash').addEventListener('click', async () => {
        const text = document.getElementById('hash-input').value;
        if (!text) return DevBox.toast('Escribe un texto para calcular hashes', 'danger');
        try {
            const res = await DevBox.api('{{ route('tools.generator.hash') }}', {
                method: 'POST',
                body: {
                    text,
                    bcrypt_rounds: parseInt(document.getElementById('bcrypt-rounds').value, 10) || 10,
                },
            });
            Object.entries(res).forEach(([k, v]) => {
                const el = document.getElementById(`hash-${k}`);
                if (el) el.textContent = v;
            });
            DevBox.toast('Hashes calculados', 'success');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    });

    document.querySelectorAll('.copy-hash').forEach((btn) => {
        btn.addEventListener('click', () => {
            const val = document.getElementById(btn.dataset.target)?.textContent;
            if (!val || val === '—') return;
            DevBox.copy(val, 'Hash copiado');
        });
    });

    document.getElementById('btn-verify-bcrypt').addEventListener('click', async () => {
        const resEl = document.getElementById('verify-result');
        const text = document.getElementById('verify-text').value;
        const hash = document.getElementById('verify-hash').value;
        if (!text || !hash) return DevBox.toast('Completa el texto y el hash bcrypt', 'danger');
        try {
            const res = await DevBox.api('{{ route('tools.generator.bcrypt.verify') }}', {
                method: 'POST',
                body: { text, hash },
            });
            resEl.innerHTML = res.valid
                ? '<span class="badge badge-success">✓ Coincide</span>'
                : '<span class="badge badge-danger">✕ No coincide</span>';
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        }
    });
})();
</script>
@endpush
