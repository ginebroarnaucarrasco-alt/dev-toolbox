@extends('layouts.app')

@section('title', 'Grabadora de Voz')
@section('topbar_title', 'Grabadora de Voz y Transcripción')
@section('page_id', 'voice')

@push('styles')
<style>
    .voice-recorder-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        padding: 16px 10px 8px;
    }

    .voice-canvas {
        width: 100%;
        height: 92px;
        border-radius: var(--radius-sm);
        background: var(--bg-input);
        border: 1px solid var(--border);
        display: block;
    }

    .voice-timer {
        font-family: var(--font-mono);
        font-size: 40px;
        font-weight: 700;
        letter-spacing: -0.03em;
        line-height: 1;
    }

    .voice-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--text-muted);
    }

    .voice-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: var(--text-dim);
    }

    .voice-dot.recording {
        background: var(--danger);
        animation: pulse 1s infinite;
    }

    .voice-dot.paused {
        background: var(--warning);
    }

    .voice-note-card {
        background: var(--bg-input);
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .voice-note-card + .voice-note-card {
        margin-top: 12px;
    }

    .voice-note-card audio {
        width: 100%;
        height: 38px;
    }

    .voice-transcript-box {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        padding: 10px 12px;
        font-size: 13px;
        color: var(--text-muted);
        white-space: pre-wrap;
        word-break: break-word;
    }

    .progress-bar-wrap {
        width: 100%;
        height: 8px;
        background: var(--bg-input);
        border-radius: 999px;
        overflow: hidden;
        border: 1px solid var(--border);
        margin-top: 8px;
    }

    .progress-bar-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, var(--accent), #8b5cf6);
        transition: width 0.2s ease;
    }
</style>
@endpush

@section('content')
    <div class="page-header">
        <div>
            <h1>Grabadora de Voz</h1>
            <p>Graba notas de voz, guárdalas en <code>storage/app/private/voice-notes</code> y transcribe gratis con <strong>Web Speech API</strong>, <strong>Whisper en el navegador (Transformers.js)</strong> o <strong>Whisper local en servidor</strong>.</p>
        </div>
        <div class="flex gap-2 items-center flex-wrap">
            <label class="btn btn-secondary btn-sm" style="cursor:pointer;">
                Subir audio existente
                <input type="file" id="upload-audio-input" accept="audio/*" class="hidden">
            </label>
        </div>
    </div>

    {{-- Configuración global de transcripción con Whisper --}}
    <section class="card mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <div style="font-weight: 600; font-size: 13px;">Motor de transcripción gratuita</div>
                    <div class="text-sm text-dim">Configura el idioma y el modelo Whisper para transcribir grabaciones guardadas</div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="speech-lang" class="select" style="width: auto; padding: 6px 10px; font-size: 13px;">
                    <option value="es-ES" data-whisper="spanish" data-code="es" selected>Español (ES)</option>
                    <option value="es-MX" data-whisper="spanish" data-code="es">Español (MX)</option>
                    <option value="ca-ES" data-whisper="catalan" data-code="ca">Català</option>
                    <option value="en-US" data-whisper="english" data-code="en">English (US)</option>
                </select>
                <select id="whisper-model" class="select" style="width: auto; padding: 6px 10px; font-size: 13px;">
                    <option value="tiny" selected>Whisper Tiny (rápido, ~40 MB)</option>
                    <option value="base">Whisper Base (más preciso, ~75 MB)</option>
                </select>
            </div>
        </div>

        <div id="whisper-status-box" class="hidden mt-3">
            <div class="flex items-center justify-between text-sm">
                <span id="whisper-status-text" style="color: var(--accent-text); font-weight: 600;">Preparando modelo…</span>
                <span id="whisper-status-pct" class="mono text-dim">0%</span>
            </div>
            <div class="progress-bar-wrap">
                <div id="whisper-progress-fill" class="progress-bar-fill"></div>
            </div>
        </div>
    </section>

    <div class="split-layout">
        {{-- Left: Recorder --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Estudio de grabación</h2>
                <span id="speech-support-badge" class="badge badge-info">Comprobando micrófono…</span>
            </div>

            <div class="voice-recorder-box">
                <canvas id="waveform-canvas" class="voice-canvas" width="600" height="92"></canvas>

                <div class="voice-status">
                    <span class="voice-dot" id="voice-dot"></span>
                    <span id="voice-status-text">Listo para grabar</span>
                </div>

                <div class="voice-timer" id="voice-timer">00:00</div>

                <div class="flex flex-wrap gap-2 justify-between">
                    <button type="button" id="btn-record" class="btn btn-primary" style="min-width: 130px;">
                        @include('partials.icon', ['name' => 'mic'])
                        Grabar
                    </button>
                    <button type="button" id="btn-pause" class="btn btn-secondary hidden">Pausar</button>
                    <button type="button" id="btn-stop" class="btn btn-danger hidden">Detener</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 mt-3" style="border-top: 1px solid var(--border); padding-top: 12px;">
                <label class="checkbox-row">
                    <input type="checkbox" id="live-transcribe-toggle" checked>
                    <span>Transcribir en vivo gratis (Web Speech API)</span>
                </label>
            </div>

            <div id="mic-error" class="alert alert-danger mt-3 hidden"></div>

            {{-- Preview & Save Panel --}}
            <div id="save-panel" class="mt-4" style="border-top: 1px solid var(--border); padding-top: 14px;">
                <div class="field mb-3">
                    <label class="field-label" for="note-title">Título de la nota</label>
                    <input type="text" id="note-title" class="input" placeholder="Ej: Idea para refactorizar el módulo de pagos" maxlength="180">
                </div>

                <div id="preview-wrap" class="mb-3 hidden">
                    <span class="field-label mb-2">Vista previa del audio grabado</span>
                    <audio id="preview-audio" controls style="width: 100%;"></audio>
                </div>

                <div class="field mb-3">
                    <label class="field-label" for="note-transcript">
                        <span>Transcripción (editable)</span>
                        <span id="transcript-interim" class="text-dim text-sm"></span>
                    </label>
                    <textarea id="note-transcript" class="textarea" rows="4" placeholder="Aquí aparecerá el texto si activas Web Speech API en vivo, pulsas «Transcribir IA (Navegador)», o escribes manualmente..."></textarea>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="btn-save-note" class="btn btn-success" disabled>Guardar audio</button>
                    <button type="button" id="btn-transcribe-preview" class="btn btn-secondary" disabled>Transcribir IA (Navegador)</button>
                    <button type="button" id="btn-copy-live-transcript" class="btn btn-secondary">Copiar texto</button>
                    <button type="button" id="btn-discard-note" class="btn btn-ghost" disabled>Descartar</button>
                </div>
            </div>
        </section>

        {{-- Right: Saved Recordings --}}
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Audios guardados</h2>
                <span class="badge badge-accent" id="notes-count">{{ count($notes) }} grabación(es)</span>
            </div>

            <div id="notes-list"></div>
        </section>
    </div>

    <div class="alert alert-info mt-4">
        <div>
            <strong>3 modos gratuitos integrados:</strong>
            (1) <strong>Web Speech API</strong> transcribe en vivo mientras hablas (Chrome/Edge, sin descargas).
            (2) <strong>Transcribir IA (Navegador)</strong> usa <code>@huggingface/transformers</code> + Whisper WASM 100% en tu PC (la primera vez descarga el modelo y queda cacheado; funciona con cualquier audio guardado).
            (3) <strong>Whisper Servidor</strong> ejecuta <code>faster-whisper</code> u <code>openai-whisper</code> desde Laravel si lo instalas localmente (<code>pip install faster-whisper</code>).
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const storeUrl = @json(route('tools.voice.store'));
    let notes = @json($notes);

    const canvas = document.getElementById('waveform-canvas');
    const ctx = canvas.getContext('2d');
    const dot = document.getElementById('voice-dot');
    const statusText = document.getElementById('voice-status-text');
    const timerEl = document.getElementById('voice-timer');
    const btnRecord = document.getElementById('btn-record');
    const btnPause = document.getElementById('btn-pause');
    const btnStop = document.getElementById('btn-stop');
    const btnSave = document.getElementById('btn-save-note');
    const btnTranscribePreview = document.getElementById('btn-transcribe-preview');
    const btnDiscard = document.getElementById('btn-discard-note');
    const previewWrap = document.getElementById('preview-wrap');
    const previewAudio = document.getElementById('preview-audio');
    const titleInput = document.getElementById('note-title');
    const transcriptInput = document.getElementById('note-transcript');
    const interimEl = document.getElementById('transcript-interim');
    const micError = document.getElementById('mic-error');
    const liveToggle = document.getElementById('live-transcribe-toggle');
    const speechLang = document.getElementById('speech-lang');
    const whisperModelEl = document.getElementById('whisper-model');
    const whisperBox = document.getElementById('whisper-status-box');
    const whisperText = document.getElementById('whisper-status-text');
    const whisperPct = document.getElementById('whisper-status-pct');
    const whisperFill = document.getElementById('whisper-progress-fill');
    const supportBadge = document.getElementById('speech-support-badge');
    const notesList = document.getElementById('notes-list');
    const notesCount = document.getElementById('notes-count');

    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (SpeechRecognition) {
        supportBadge.className = 'badge badge-success';
        supportBadge.textContent = 'Web Speech en vivo disponible';
    } else {
        supportBadge.className = 'badge badge-warning';
        supportBadge.textContent = 'Sin Web Speech (usa Whisper IA)';
        liveToggle.checked = false;
        liveToggle.disabled = true;
    }

    let mediaRecorder = null;
    let mediaStream = null;
    let audioCtx = null;
    let analyser = null;
    let rafId = null;
    let chunks = [];
    let recordedBlob = null;
    let recordedMime = 'audio/webm';
    let previewUrl = null;
    let timerInterval = null;
    let elapsedSeconds = 0;
    let isPaused = false;
    let recognition = null;

    // Cache del pipeline de Transformers.js por modelo
    const whisperPipelines = {};
    let whisperBusy = false;

    function getSelectedLangInfo() {
        const opt = speechLang.options[speechLang.selectedIndex];
        return {
            bcp47: opt.value,
            whisperName: opt.dataset.whisper || 'spanish',
            isoCode: opt.dataset.code || 'es',
        };
    }

    function setWhisperProgress(message, percent = null) {
        whisperBox.classList.remove('hidden');
        whisperText.textContent = message;
        if (percent !== null) {
            const p = Math.max(0, Math.min(100, Math.round(percent)));
            whisperPct.textContent = `${p}%`;
            whisperFill.style.width = `${p}%`;
        }
    }

    function hideWhisperProgress() {
        whisperBox.classList.add('hidden');
        whisperFill.style.width = '0%';
        whisperPct.textContent = '0%';
    }

    async function decodeBlobTo16kHz(blob) {
        const arrayBuffer = await blob.arrayBuffer();
        const decodeCtx = new (window.AudioContext || window.webkitAudioContext)();
        let audioBuffer;
        try {
            audioBuffer = await decodeCtx.decodeAudioData(arrayBuffer);
        } finally {
            await decodeCtx.close().catch(() => {});
        }

        const targetRate = 16000;
        const length = Math.max(1, Math.ceil(audioBuffer.duration * targetRate));
        const offline = new OfflineAudioContext(1, length, targetRate);
        const src = offline.createBufferSource();
        src.buffer = audioBuffer;
        src.connect(offline.destination);
        src.start(0);
        const rendered = await offline.startRendering();
        return rendered.getChannelData(0);
    }

    async function loadBrowserWhisper(modelKey) {
        const modelId = modelKey === 'base' ? 'Xenova/whisper-base' : 'Xenova/whisper-tiny';
        if (whisperPipelines[modelId]) return whisperPipelines[modelId];

        setWhisperProgress(`Descargando motor Transformers.js y modelo ${modelId}…`, 5);
        const { pipeline, env } = await import('https://cdn.jsdelivr.net/npm/@huggingface/transformers@3');
        env.allowLocalModels = false;

        const transcriber = await pipeline('automatic-speech-recognition', modelId, {
            progress_callback: (info) => {
                if (info.status === 'progress' && typeof info.progress === 'number') {
                    setWhisperProgress(`Descargando ${info.file || 'modelo'}…`, info.progress);
                } else if (info.status === 'ready') {
                    setWhisperProgress('Modelo cargado. Transcribiendo audio…', 95);
                }
            },
        });

        whisperPipelines[modelId] = transcriber;
        return transcriber;
    }

    async function transcribeWithBrowserWhisper(blob) {
        if (whisperBusy) {
            DevBox.toast('Ya hay una transcripción en curso', 'warning');
            return null;
        }
        whisperBusy = true;
        try {
            const transcriber = await loadBrowserWhisper(whisperModelEl.value);
            setWhisperProgress('Decodificando audio a 16 kHz…', 30);
            const pcm = await decodeBlobTo16kHz(blob);
            setWhisperProgress('Transcribiendo localmente con Whisper…', 65);
            const langInfo = getSelectedLangInfo();
            const result = await transcriber(pcm, {
                language: langInfo.whisperName,
                task: 'transcribe',
                chunk_length_s: 30,
                stride_length_s: 5,
            });
            setWhisperProgress('¡Transcripción completada!', 100);
            setTimeout(hideWhisperProgress, 1800);
            return (result?.text || '').trim();
        } catch (err) {
            hideWhisperProgress();
            throw err;
        } finally {
            whisperBusy = false;
        }
    }

    function pickMimeType() {
        const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
        return candidates.find((m) => window.MediaRecorder && MediaRecorder.isTypeSupported(m)) || '';
    }

    function drawIdleWave() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.strokeStyle = 'rgba(148, 163, 184, 0.35)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(0, canvas.height / 2);
        ctx.lineTo(canvas.width, canvas.height / 2);
        ctx.stroke();
    }

    function drawWaveform() {
        if (!analyser) return;
        const data = new Uint8Array(analyser.frequencyBinCount);
        analyser.getByteTimeDomainData(data);

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.lineWidth = 2.5;
        ctx.strokeStyle = isPaused ? '#f59e0b' : '#6366f1';
        ctx.beginPath();

        const slice = canvas.width / data.length;
        let x = 0;
        for (let i = 0; i < data.length; i++) {
            const v = data[i] / 128.0;
            const y = (v * canvas.height) / 2;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
            x += slice;
        }
        ctx.lineTo(canvas.width, canvas.height / 2);
        ctx.stroke();
        rafId = requestAnimationFrame(drawWaveform);
    }

    function startSpeech() {
        if (!SpeechRecognition || !liveToggle.checked) return;
        try {
            recognition = new SpeechRecognition();
            recognition.continuous = true;
            recognition.interimResults = true;
            recognition.lang = getSelectedLangInfo().bcp47;
            recognition.onresult = (event) => {
                let interim = '';
                let finalChunk = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const txt = event.results[i][0].transcript;
                    if (event.results[i].isFinal) finalChunk += txt + ' ';
                    else interim += txt;
                }
                if (finalChunk) {
                    const sep = transcriptInput.value && !transcriptInput.value.endsWith(' ') ? ' ' : '';
                    transcriptInput.value = (transcriptInput.value + sep + finalChunk).trimStart();
                }
                interimEl.textContent = interim ? `Escuchando: ${interim}` : '';
            };
            recognition.onerror = () => {
                interimEl.textContent = '';
            };
            recognition.onend = () => {
                interimEl.textContent = '';
                if (mediaRecorder && mediaRecorder.state === 'recording' && liveToggle.checked) {
                    try { recognition.start(); } catch {}
                }
            };
            recognition.start();
        } catch {
            // Ignorar si ya está iniciada
        }
    }

    function stopSpeech() {
        if (recognition) {
            const r = recognition;
            recognition = null;
            try { r.stop(); } catch {}
        }
        interimEl.textContent = '';
    }

    function cleanupStream() {
        cancelAnimationFrame(rafId);
        rafId = null;
        clearInterval(timerInterval);
        timerInterval = null;
        if (mediaStream) {
            mediaStream.getTracks().forEach((t) => t.stop());
            mediaStream = null;
        }
        if (audioCtx) {
            audioCtx.close().catch(() => {});
            audioCtx = null;
            analyser = null;
        }
        drawIdleWave();
    }

    function setUiState(mode) {
        dot.className = 'voice-dot';
        if (mode === 'recording') {
            dot.classList.add('recording');
            statusText.textContent = 'Grabando audio…';
            btnRecord.classList.add('hidden');
            btnPause.classList.remove('hidden');
            btnPause.textContent = 'Pausar';
            btnStop.classList.remove('hidden');
        } else if (mode === 'paused') {
            dot.classList.add('paused');
            statusText.textContent = 'Grabación en pausa';
            btnPause.textContent = 'Reanudar';
        } else {
            statusText.textContent = recordedBlob ? 'Listo para guardar' : 'Listo para grabar';
            btnRecord.classList.remove('hidden');
            btnPause.classList.add('hidden');
            btnStop.classList.add('hidden');
        }
        btnSave.disabled = !recordedBlob;
        btnTranscribePreview.disabled = !recordedBlob;
        btnDiscard.disabled = !recordedBlob;
    }

    async function startRecording() {
        micError.classList.add('hidden');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            micError.textContent = 'Tu navegador no permite acceso al micrófono (usa localhost o HTTPS).';
            micError.classList.remove('hidden');
            return;
        }

        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch (err) {
            micError.textContent = 'No se pudo acceder al micrófono: ' + err.message;
            micError.classList.remove('hidden');
            return;
        }

        chunks = [];
        recordedBlob = null;
        elapsedSeconds = 0;
        isPaused = false;
        timerEl.textContent = '00:00';
        previewWrap.classList.add('hidden');

        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const source = audioCtx.createMediaStreamSource(mediaStream);
        analyser = audioCtx.createAnalyser();
        analyser.fftSize = 1024;
        source.connect(analyser);
        drawWaveform();

        const preferredMime = pickMimeType();
        mediaRecorder = preferredMime
            ? new MediaRecorder(mediaStream, { mimeType: preferredMime })
            : new MediaRecorder(mediaStream);
        recordedMime = mediaRecorder.mimeType || preferredMime || 'audio/webm';

        mediaRecorder.ondataavailable = (e) => {
            if (e.data && e.data.size > 0) chunks.push(e.data);
        };
        mediaRecorder.onstop = () => {
            recordedBlob = new Blob(chunks, { type: recordedMime.split(';')[0] });
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(recordedBlob);
            previewAudio.src = previewUrl;
            previewWrap.classList.remove('hidden');
            cleanupStream();
            stopSpeech();
            setUiState('idle');
        };

        mediaRecorder.start(250);
        startSpeech();
        setUiState('recording');

        timerInterval = setInterval(() => {
            if (!isPaused) {
                elapsedSeconds++;
                timerEl.textContent = DevBox.formatTime(elapsedSeconds);
            }
        }, 1000);
    }

    btnRecord.addEventListener('click', startRecording);

    btnPause.addEventListener('click', () => {
        if (!mediaRecorder) return;
        if (mediaRecorder.state === 'recording') {
            mediaRecorder.pause();
            isPaused = true;
            stopSpeech();
            setUiState('paused');
        } else if (mediaRecorder.state === 'paused') {
            mediaRecorder.resume();
            isPaused = false;
            startSpeech();
            setUiState('recording');
        }
    });

    btnStop.addEventListener('click', () => {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
    });

    btnDiscard.addEventListener('click', () => {
        recordedBlob = null;
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        previewAudio.removeAttribute('src');
        previewWrap.classList.add('hidden');
        elapsedSeconds = 0;
        timerEl.textContent = '00:00';
        setUiState('idle');
    });

    btnTranscribePreview.addEventListener('click', async () => {
        if (!recordedBlob) return;
        btnTranscribePreview.disabled = true;
        try {
            const text = await transcribeWithBrowserWhisper(recordedBlob);
            if (text) {
                transcriptInput.value = text;
                DevBox.toast('Transcripción IA completada en el navegador', 'success');
            }
        } catch (err) {
            DevBox.toast('Error al transcribir en navegador: ' + err.message, 'danger');
        } finally {
            btnTranscribePreview.disabled = !recordedBlob;
        }
    });

    document.getElementById('btn-copy-live-transcript').addEventListener('click', () => {
        DevBox.copy(transcriptInput.value, 'Transcripción copiada');
    });

    function extensionFromMime(mime) {
        const clean = (mime || '').split(';')[0].toLowerCase();
        if (clean.includes('ogg')) return 'ogg';
        if (clean.includes('mp4') || clean.includes('m4a')) return 'm4a';
        if (clean.includes('mpeg') || clean.includes('mp3')) return 'mp3';
        if (clean.includes('wav')) return 'wav';
        return 'webm';
    }

    btnSave.addEventListener('click', async () => {
        if (!recordedBlob) return;
        btnSave.disabled = true;
        btnSave.textContent = 'Guardando…';

        try {
            const fd = new FormData();
            const ext = extensionFromMime(recordedBlob.type || recordedMime);
            fd.append('audio', recordedBlob, `grabacion.${ext}`);
            fd.append('title', titleInput.value.trim());
            fd.append('duration_seconds', String(elapsedSeconds));
            fd.append('transcript', transcriptInput.value.trim());

            const res = await DevBox.api(storeUrl, {
                method: 'POST',
                body: fd,
            });
            notes.unshift(res.note);
            renderNotes();

            titleInput.value = '';
            transcriptInput.value = '';
            recordedBlob = null;
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = null;
            previewWrap.classList.add('hidden');
            elapsedSeconds = 0;
            timerEl.textContent = '00:00';
            DevBox.toast('Audio guardado correctamente', 'success');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        } finally {
            btnSave.textContent = 'Guardar audio';
            setUiState('idle');
        }
    });

    // Subir archivo de audio externo
    document.getElementById('upload-audio-input').addEventListener('change', async (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        try {
            const fd = new FormData();
            fd.append('audio', file);
            fd.append('title', file.name.replace(/\.[^/.]+$/, ''));
            fd.append('duration_seconds', '0');

            const res = await DevBox.api(storeUrl, {
                method: 'POST',
                body: fd,
            });
            notes.unshift(res.note);
            renderNotes();
            DevBox.toast('Archivo de audio subido', 'success');
        } catch (err) {
            DevBox.toast(err.message, 'danger');
        } finally {
            e.target.value = '';
        }
    });

    function renderNotes() {
        notesCount.textContent = `${notes.length} grabación(es)`;
        if (!notes.length) {
            notesList.innerHTML = '<div class="empty-state">Aún no tienes grabaciones guardadas. Pulsa «Grabar» para empezar.</div>';
            return;
        }

        notesList.innerHTML = notes.map((n) => `
            <article class="voice-note-card" data-id="${n.id}">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <strong style="font-size: 14px;">${DevBox.escapeHtml(n.title)}</strong>
                    <span class="text-sm text-dim mono">${DevBox.escapeHtml(n.formatted_duration)} · ${DevBox.escapeHtml(n.formatted_size)} · ${DevBox.escapeHtml(n.created_at_human)}</span>
                </div>

                <audio controls preload="metadata" src="${n.audio_url}"></audio>

                ${n.transcript ? `<div class="voice-transcript-box">${DevBox.escapeHtml(n.transcript)}</div>` : ''}

                <div class="hidden edit-area">
                    <input type="text" class="input mb-2 edit-title" value="${DevBox.escapeHtml(n.title)}" maxlength="180">
                    <textarea class="textarea edit-transcript mb-2" rows="3" placeholder="Añade o corrige la transcripción...">${DevBox.escapeHtml(n.transcript || '')}</textarea>
                    <div class="flex gap-2">
                        <button type="button" class="btn btn-success btn-sm btn-save-edit">Guardar cambios</button>
                        <button type="button" class="btn btn-ghost btn-sm btn-cancel-edit">Cancelar</button>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 items-center justify-between">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary btn-sm btn-tr-browser">Transcribir IA</button>
                        <button type="button" class="btn btn-secondary btn-sm btn-tr-server" title="Ejecuta faster-whisper o whisper CLI en el servidor">Whisper servidor</button>
                        <a href="${n.download_url}" class="btn btn-secondary btn-sm">Descargar</a>
                        ${n.transcript ? '<button type="button" class="btn btn-secondary btn-sm btn-copy-tr">Copiar texto</button>' : ''}
                        <button type="button" class="btn btn-ghost btn-sm btn-edit">Editar</button>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm btn-delete">Eliminar</button>
                </div>
            </article>
        `).join('');

        notesList.querySelectorAll('.voice-note-card').forEach((card) => {
            const id = parseInt(card.dataset.id, 10);
            const note = notes.find((x) => x.id === id);
            const editArea = card.querySelector('.edit-area');

            card.querySelector('.btn-tr-browser').addEventListener('click', async (e) => {
                const btn = e.currentTarget;
                btn.disabled = true;
                btn.textContent = 'Transcribiendo…';
                try {
                    const audioResp = await fetch(note.audio_url);
                    if (!audioResp.ok) throw new Error('No se pudo cargar el audio.');
                    const blob = await audioResp.blob();
                    const text = await transcribeWithBrowserWhisper(blob);
                    if (text) {
                        const res = await DevBox.api(`/herramientas/grabadora/${id}`, {
                            method: 'PATCH',
                            body: { transcript: text },
                        });
                        const idx = notes.findIndex((x) => x.id === id);
                        if (idx >= 0) notes[idx] = res.note;
                        renderNotes();
                        DevBox.toast('Transcripción guardada en SQLite', 'success');
                    }
                } catch (err) {
                    DevBox.toast(err.message, 'danger');
                    btn.disabled = false;
                    btn.textContent = 'Transcribir IA';
                }
            });

            card.querySelector('.btn-tr-server').addEventListener('click', async (e) => {
                const btn = e.currentTarget;
                btn.disabled = true;
                btn.textContent = 'Procesando…';
                try {
                    const langInfo = getSelectedLangInfo();
                    const res = await DevBox.api(`/herramientas/grabadora/${id}/transcribir`, {
                        method: 'POST',
                        body: {
                            model: whisperModelEl.value,
                            language: langInfo.isoCode,
                        },
                    });
                    const idx = notes.findIndex((x) => x.id === id);
                    if (idx >= 0) notes[idx] = res.note;
                    renderNotes();
                    DevBox.toast(`Transcrito con ${res.engine}`, 'success');
                } catch (err) {
                    DevBox.toast(err.message, 'danger');
                    btn.disabled = false;
                    btn.textContent = 'Whisper servidor';
                }
            });

            card.querySelector('.btn-copy-tr')?.addEventListener('click', () => {
                DevBox.copy(note.transcript || '', 'Transcripción copiada');
            });
            card.querySelector('.btn-edit').addEventListener('click', () => {
                editArea.classList.toggle('hidden');
            });
            card.querySelector('.btn-cancel-edit').addEventListener('click', () => {
                editArea.classList.add('hidden');
            });
            card.querySelector('.btn-save-edit').addEventListener('click', async () => {
                try {
                    const res = await DevBox.api(`/herramientas/grabadora/${id}`, {
                        method: 'PATCH',
                        body: {
                            title: card.querySelector('.edit-title').value,
                            transcript: card.querySelector('.edit-transcript').value,
                        },
                    });
                    const idx = notes.findIndex((x) => x.id === id);
                    if (idx >= 0) notes[idx] = res.note;
                    renderNotes();
                    DevBox.toast('Nota actualizada', 'success');
                } catch (err) {
                    DevBox.toast(err.message, 'danger');
                }
            });
            card.querySelector('.btn-delete').addEventListener('click', async () => {
                if (!confirm(`¿Eliminar "${note.title}" de forma permanente?`)) return;
                try {
                    await DevBox.api(`/herramientas/grabadora/${id}`, { method: 'DELETE' });
                    notes = notes.filter((x) => x.id !== id);
                    renderNotes();
                    DevBox.toast('Audio eliminado');
                } catch (err) {
                    DevBox.toast(err.message, 'danger');
                }
            });
        });
    }

    drawIdleWave();
    renderNotes();
})();
</script>
@endpush
