@extends('layouts.app')

@section('title', 'Colores y Contraste')
@section('topbar_title', 'Conversor de Colores y Contraste WCAG')
@section('page_id', 'colors')

@section('content')
    <div class="page-header">
        <div>
            <h1>Conversor de Colores y Contraste</h1>
            <p>Convierte entre HEX, RGB y HSL y comprueba el contraste de accesibilidad WCAG AA/AAA.</p>
        </div>
    </div>

    <div class="grid grid-2">
        <section class="card">
            <h2 class="card-title mb-3">Selector y conversión</h2>
            <div class="flex gap-3 items-center mb-4">
                <input type="color" id="color-picker" value="#6366f1" style="width: 64px; height: 52px; border: none; background: transparent; cursor: pointer;">
                <div class="field" style="flex: 1;">
                    <label class="field-label" for="color-hex-in">Código HEX</label>
                    <input type="text" id="color-hex-in" value="#6366f1" class="input mono">
                </div>
            </div>

            <div class="grid" style="gap: 10px;">
                <div class="output-box" style="padding: 9px 12px;">
                    <div><div class="text-dim" style="font-size:10px;">HEX</div><div id="out-hex" class="mono">#6366f1</div></div>
                    <button type="button" class="btn btn-secondary btn-sm copy-color" data-target="out-hex">Copiar</button>
                </div>
                <div class="output-box" style="padding: 9px 12px;">
                    <div><div class="text-dim" style="font-size:10px;">RGB</div><div id="out-rgb" class="mono">rgb(99, 102, 241)</div></div>
                    <button type="button" class="btn btn-secondary btn-sm copy-color" data-target="out-rgb">Copiar</button>
                </div>
                <div class="output-box" style="padding: 9px 12px;">
                    <div><div class="text-dim" style="font-size:10px;">HSL</div><div id="out-hsl" class="mono">hsl(239, 84%, 67%)</div></div>
                    <button type="button" class="btn btn-secondary btn-sm copy-color" data-target="out-hsl">Copiar</button>
                </div>
                <div class="output-box" style="padding: 9px 12px;">
                    <div><div class="text-dim" style="font-size:10px;">CSS VARIABLE</div><div id="out-var" class="mono">--color-primary: #6366f1;</div></div>
                    <button type="button" class="btn btn-secondary btn-sm copy-color" data-target="out-var">Copiar</button>
                </div>
            </div>
        </section>

        <section class="card">
            <h2 class="card-title mb-3">Comprobador de contraste WCAG</h2>
            <div class="grid grid-2 mb-3">
                <div class="field">
                    <label class="field-label" for="fg-color">Color texto</label>
                    <input type="color" id="fg-color" value="#ffffff" style="width: 100%; height: 42px; border: 1px solid var(--border); border-radius: 8px; background: transparent; cursor: pointer;">
                </div>
                <div class="field">
                    <label class="field-label" for="bg-color">Color fondo</label>
                    <input type="color" id="bg-color" value="#6366f1" style="width: 100%; height: 42px; border: 1px solid var(--border); border-radius: 8px; background: transparent; cursor: pointer;">
                </div>
            </div>

            <div id="contrast-preview" style="border-radius: 10px; padding: 24px; text-align: center; border: 1px solid var(--border); background: #6366f1; color: #ffffff; margin-bottom: 14px;">
                <div style="font-size: 20px; font-weight: 700;">Texto de muestra DevBox</div>
                <div style="font-size: 13px; opacity: 0.92; margin-top: 4px;">Comprobando legibilidad y accesibilidad WCAG 2.1</div>
            </div>

            <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="mono" style="font-size: 22px; font-weight: 700;" id="contrast-ratio">—</div>
                <div class="flex gap-2" id="contrast-badges"></div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const picker = document.getElementById('color-picker');
    const hexIn = document.getElementById('color-hex-in');
    const fg = document.getElementById('fg-color');
    const bg = document.getElementById('bg-color');

    const hexToRgb = (hex) => {
        const clean = hex.replace('#', '');
        const full = clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean;
        const n = parseInt(full, 16);
        return { r: (n >> 16) & 255, g: (n >> 8) & 255, b: n & 255 };
    };

    const rgbToHsl = ({ r, g, b }) => {
        r /= 255; g /= 255; b /= 255;
        const max = Math.max(r, g, b), min = Math.min(r, g, b);
        let h = 0, s = 0, l = (max + min) / 2;
        if (max !== min) {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            switch (max) {
                case r: h = (g - b) / d + (g < b ? 6 : 0); break;
                case g: h = (b - r) / d + 2; break;
                case b: h = (r - g) / d + 4; break;
            }
            h /= 6;
        }
        return { h: Math.round(h * 360), s: Math.round(s * 100), l: Math.round(l * 100) };
    };

    const luminance = ({ r, g, b }) => {
        const a = [r, g, b].map((v) => {
            v /= 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return a[0] * 0.2126 + a[1] * 0.7152 + a[2] * 0.0722;
    };

    function updateColor(hex) {
        if (!/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(hex)) return;
        const rgb = hexToRgb(hex);
        const hsl = rgbToHsl(rgb);
        document.getElementById('out-hex').textContent = hex.toLowerCase();
        document.getElementById('out-rgb').textContent = `rgb(${rgb.r}, ${rgb.g}, ${rgb.b})`;
        document.getElementById('out-hsl').textContent = `hsl(${hsl.h}, ${hsl.s}%, ${hsl.l}%)`;
        document.getElementById('out-var').textContent = `--color-primary: ${hex.toLowerCase()};`;
        bg.value = hex.length === 7 ? hex : bg.value;
        updateContrast();
    }

    function updateContrast() {
        const preview = document.getElementById('contrast-preview');
        preview.style.color = fg.value;
        preview.style.background = bg.value;
        const l1 = luminance(hexToRgb(fg.value));
        const l2 = luminance(hexToRgb(bg.value));
        const ratio = (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
        document.getElementById('contrast-ratio').textContent = `${ratio.toFixed(2)}:1`;
        const badge = (label, ok) => `<span class="badge ${ok ? 'badge-success' : 'badge-danger'}">${label} ${ok ? '✓' : '✕'}</span>`;
        document.getElementById('contrast-badges').innerHTML = badge('AA Normal', ratio >= 4.5) + badge('AAA', ratio >= 7);
    }

    picker.addEventListener('input', () => { hexIn.value = picker.value; updateColor(picker.value); });
    hexIn.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(hexIn.value.trim())) picker.value = hexIn.value.trim();
        updateColor(hexIn.value.trim());
    });
    fg.addEventListener('input', updateContrast);
    bg.addEventListener('input', updateContrast);
    document.querySelectorAll('.copy-color').forEach((btn) => {
        btn.addEventListener('click', () => DevBox.copy(document.getElementById(btn.dataset.target).textContent));
    });
    updateContrast();
})();
</script>
@endpush
