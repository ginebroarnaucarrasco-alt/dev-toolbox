<?php

namespace App\Http\Controllers;

use App\Models\VoiceNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VoiceRecorderController extends Controller
{
    private const DISK = 'local';

    private const DIR = 'voice-notes';

    public function index(): View
    {
        $notes = VoiceNote::latest()->get()->map(fn (VoiceNote $note) => $this->serialize($note));

        return view('tools.voice', [
            'notes' => $notes,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audio' => [
                'required',
                'file',
                'max:51200', // 50 MB
            ],
            'title' => ['nullable', 'string', 'max:180'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'transcript' => ['nullable', 'string', 'max:20000'],
        ]);

        $file = $request->file('audio');
        $rawClientMime = $file->getClientMimeType() ?: 'audio/webm';
        $mimeType = strtolower(trim(explode(';', $rawClientMime)[0]));

        $allowedPrefixes = ['audio/', 'video/webm', 'video/ogg', 'application/ogg'];
        $isAllowed = false;
        foreach ($allowedPrefixes as $prefix) {
            if (str_starts_with($mimeType, $prefix)) {
                $isAllowed = true;
                break;
            }
        }

        // Si el servidor detecta un MIME real no vacío/genérico (ej. text/html o text/x-php), exigir que sea audio/contenedor válido
        $detectedMime = strtolower((string) ($file->getMimeType() ?? ''));
        $genericMimes = ['', 'application/octet-stream', 'application/x-empty', 'inode/x-empty'];
        if ($detectedMime !== '' && ! in_array($detectedMime, $genericMimes, true)) {
            $detectedAllowed = false;
            foreach ($allowedPrefixes as $prefix) {
                if (str_starts_with($detectedMime, $prefix)) {
                    $detectedAllowed = true;
                    break;
                }
            }
            if (! $detectedAllowed) {
                $isAllowed = false;
            }
        }

        if (! $isAllowed) {
            return response()->json([
                'message' => 'El archivo debe ser un formato de audio válido (webm, ogg, mp4, wav, mp3).',
            ], 422);
        }

        $extension = $this->resolveExtension($mimeType);
        $filename = now()->format('Ymd_His').'_'.Str::random(10).'.'.$extension;
        $path = $file->storeAs(self::DIR, $filename, self::DISK);

        $title = isset($data['title']) && trim($data['title']) !== ''
            ? trim($data['title'])
            : 'Nota de voz '.now()->format('d/m/Y H:i');

        $transcript = isset($data['transcript']) && trim($data['transcript']) !== ''
            ? trim($data['transcript'])
            : null;

        $note = VoiceNote::create([
            'title' => $title,
            'file_path' => $path,
            'mime_type' => $mimeType,
            'size_bytes' => $file->getSize() ?: 0,
            'duration_seconds' => (int) ($data['duration_seconds'] ?? 0),
            'transcript' => $transcript,
        ]);

        return response()->json([
            'note' => $this->serialize($note),
        ], 201);
    }

    public function audio(VoiceNote $voiceNote): BinaryFileResponse
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($voiceNote->file_path), 404);

        return response()->file($disk->path($voiceNote->file_path), [
            'Content-Type' => $voiceNote->mime_type,
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(VoiceNote $voiceNote): BinaryFileResponse
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($voiceNote->file_path), 404);

        $ext = pathinfo($voiceNote->file_path, PATHINFO_EXTENSION) ?: 'webm';
        $safeName = Str::slug($voiceNote->title) ?: 'nota-de-voz';

        return response()->download($disk->path($voiceNote->file_path), $safeName.'.'.$ext, [
            'Content-Type' => $voiceNote->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, VoiceNote $voiceNote): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'transcript' => ['nullable', 'string', 'max:20000'],
        ]);

        if (isset($data['title'])) {
            $data['title'] = trim($data['title']);
        }
        if (array_key_exists('transcript', $data)) {
            $data['transcript'] = $data['transcript'] !== null && trim($data['transcript']) !== ''
                ? trim($data['transcript'])
                : null;
        }

        $voiceNote->update($data);

        return response()->json([
            'note' => $this->serialize($voiceNote->fresh()),
        ]);
    }

    public function destroy(VoiceNote $voiceNote): JsonResponse
    {
        $disk = Storage::disk(self::DISK);
        if ($disk->exists($voiceNote->file_path)) {
            $disk->delete($voiceNote->file_path);
        }

        $voiceNote->delete();

        return response()->json(['deleted' => true]);
    }

    public function transcribe(Request $request, VoiceNote $voiceNote): JsonResponse
    {
        $data = $request->validate([
            'model' => ['nullable', 'in:tiny,base,small'],
            'language' => ['nullable', 'in:es,ca,en,auto'],
        ]);

        $disk = Storage::disk(self::DISK);
        abort_unless($disk->exists($voiceNote->file_path), 404);

        $audioPath = $disk->path($voiceNote->file_path);
        $model = $data['model'] ?? 'base';
        $language = $data['language'] ?? 'es';

        // 1. Intentar con faster-whisper (Python)
        $hasFasterWhisper = Process::run(['python3', '-c', 'import faster_whisper'])->successful();
        if ($hasFasterWhisper) {
            $script = <<<'PY'
import sys
from faster_whisper import WhisperModel

audio_path, model_name, lang = sys.argv[1], sys.argv[2], sys.argv[3]
model = WhisperModel(model_name, device="cpu", compute_type="int8")
kwargs = {"vad_filter": True}
if lang != "auto":
    kwargs["language"] = lang
segments, _ = model.transcribe(audio_path, **kwargs)
print(" ".join(seg.text.strip() for seg in segments).strip())
PY;

            $result = Process::timeout(300)->run(['python3', '-c', $script, $audioPath, $model, $language]);
            if ($result->successful()) {
                $transcript = trim($result->output());
                $voiceNote->update(['transcript' => $transcript !== '' ? $transcript : null]);

                return response()->json([
                    'engine' => "faster-whisper ({$model})",
                    'note' => $this->serialize($voiceNote->fresh()),
                ]);
            }

            return response()->json([
                'message' => 'faster-whisper falló al transcribir: '.Str::limit(trim($result->errorOutput() ?: $result->output()), 300),
            ], 500);
        }

        // 2. Intentar con OpenAI Whisper CLI
        $hasWhisperCli = Process::run(['which', 'whisper'])->successful();
        if ($hasWhisperCli) {
            $tmpDir = storage_path('app/private/tmp-whisper-'.Str::random(8));
            if (! is_dir($tmpDir)) {
                mkdir($tmpDir, 0755, true);
            }

            try {
                $cmd = ['whisper', $audioPath, '--model', $model, '--output_format', 'txt', '--output_dir', $tmpDir];
                if ($language !== 'auto') {
                    $cmd[] = '--language';
                    $cmd[] = $language;
                }

                $result = Process::timeout(300)->run($cmd);
                if (! $result->successful()) {
                    return response()->json([
                        'message' => 'Whisper CLI falló: '.Str::limit(trim($result->errorOutput() ?: $result->output()), 300),
                    ], 500);
                }

                $txtFile = $tmpDir.'/'.pathinfo($audioPath, PATHINFO_FILENAME).'.txt';
                $transcript = file_exists($txtFile) ? trim((string) file_get_contents($txtFile)) : '';
                $voiceNote->update(['transcript' => $transcript !== '' ? $transcript : null]);

                return response()->json([
                    'engine' => "whisper-cli ({$model})",
                    'note' => $this->serialize($voiceNote->fresh()),
                ]);
            } finally {
                foreach (glob($tmpDir.'/*') ?: [] as $f) {
                    @unlink($f);
                }
                @rmdir($tmpDir);
            }
        }

        return response()->json([
            'message' => 'No se detectó Whisper en el servidor. Instala faster-whisper (`pip install faster-whisper`) u openai-whisper (`pip install openai-whisper`), o usa el botón «Transcribir IA (Navegador)» que funciona sin instalar nada.',
        ], 422);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(VoiceNote $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'mime_type' => $note->mime_type,
            'size_bytes' => $note->size_bytes,
            'formatted_size' => $note->formatted_size,
            'duration_seconds' => $note->duration_seconds,
            'formatted_duration' => $note->formatted_duration,
            'transcript' => $note->transcript,
            'audio_url' => route('tools.voice.audio', $note),
            'download_url' => route('tools.voice.download', $note),
            'created_at_human' => $note->created_at?->format('d/m/Y H:i') ?? '',
        ];
    }

    private function resolveExtension(string $mimeType): string
    {
        return match (strtolower($mimeType)) {
            'audio/ogg', 'video/ogg', 'application/ogg' => 'ogg',
            'audio/mp4', 'audio/x-m4a', 'audio/m4a' => 'm4a',
            'audio/mpeg', 'audio/mp3' => 'mp3',
            'audio/wav', 'audio/x-wav', 'audio/wave' => 'wav',
            'audio/aac' => 'aac',
            default => 'webm',
        };
    }
}
