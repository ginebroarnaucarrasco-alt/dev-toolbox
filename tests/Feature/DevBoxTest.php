<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\VoiceNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DevBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_tool_pages_return_ok(): void
    {
        $routes = [
            '/',
            '/herramientas/slug',
            '/herramientas/pomodoro',
            '/herramientas/json',
            '/herramientas/codificador',
            '/herramientas/generador',
            '/herramientas/regex',
            '/herramientas/timestamp',
            '/herramientas/jwt',
            '/herramientas/diff',
            '/herramientas/colores',
            '/herramientas/markdown',
            '/herramientas/grabadora',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_slug_generator_converts_phrase_and_saves_history(): void
    {
        $response = $this->postJson('/herramientas/slug/generar', [
            'text' => 'Cómo crear una API en Laravel 13!',
            'separator' => '-',
            'lowercase' => true,
            'remove_stopwords' => false,
            'save' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('slug', 'como-crear-una-api-en-laravel-13')
            ->assertJsonPath('variants.pascal', 'ComoCrearUnaApiEnLaravel13');

        $this->assertDatabaseHas('slug_histories', [
            'slug' => 'como-crear-una-api-en-laravel-13',
        ]);
    }

    public function test_slug_generator_removes_spanish_stopwords(): void
    {
        $response = $this->postJson('/herramientas/slug/generar', [
            'text' => 'Guía de las mejores prácticas en la web',
            'remove_stopwords' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('slug', 'guia-mejores-practicas-web');
    }

    public function test_pomodoro_task_lifecycle_and_session_increment(): void
    {
        $create = $this->postJson('/herramientas/pomodoro/tareas', [
            'title' => 'Escribir pruebas',
            'priority' => 'high',
            'estimated_pomodoros' => 2,
        ]);

        $create->assertCreated()->assertJsonPath('task.title', 'Escribir pruebas');
        $taskId = $create->json('task.id');

        $this->postJson('/herramientas/pomodoro/sesiones', [
            'task_id' => $taskId,
            'mode' => 'work',
            'duration_minutes' => 25,
        ])->assertCreated()->assertJsonPath('task.completed_pomodoros', 1);

        $this->postJson("/herramientas/pomodoro/tareas/{$taskId}/toggle")
            ->assertOk()
            ->assertJsonPath('task.is_completed', true);

        $this->assertDatabaseHas('pomodoro_sessions', [
            'task_id' => $taskId,
            'mode' => 'work',
            'duration_minutes' => 25,
        ]);

        $this->deleteJson("/herramientas/pomodoro/tareas/{$taskId}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertNull(Task::find($taskId));
    }

    public function test_generator_endpoints_return_ids_and_hashes(): void
    {
        $ids = $this->postJson('/herramientas/generador/ids', [
            'type' => 'uuid',
            'count' => 3,
        ]);
        $ids->assertOk()->assertJsonCount(3, 'items');

        $hashRes = $this->postJson('/herramientas/generador/hash', [
            'text' => 'devbox-secret',
            'bcrypt_rounds' => 4,
        ]);
        $hashRes->assertOk()->assertJsonStructure(['md5', 'sha1', 'sha256', 'sha512', 'crc32', 'bcrypt']);

        $bcryptHash = Hash::make('devbox-secret', ['rounds' => 4]);
        $this->postJson('/herramientas/generador/bcrypt-verificar', [
            'text' => 'devbox-secret',
            'hash' => $bcryptHash,
        ])->assertOk()->assertJsonPath('valid', true);
    }

    public function test_voice_note_upload_update_and_delete(): void
    {
        Storage::fake('local');

        $audio = UploadedFile::fake()->create('nota.webm', 64, 'audio/webm');

        $create = $this->postJson('/herramientas/grabadora', [
            'audio' => $audio,
            'title' => 'Idea rápida',
            'duration_seconds' => 12,
            'transcript' => 'Texto transcrito de prueba',
        ]);

        $create->assertCreated()
            ->assertJsonPath('note.title', 'Idea rápida')
            ->assertJsonPath('note.transcript', 'Texto transcrito de prueba');

        $note = VoiceNote::firstOrFail();
        Storage::disk('local')->assertExists($note->file_path);

        $this->get("/herramientas/grabadora/{$note->id}/audio")->assertOk();

        $this->patchJson("/herramientas/grabadora/{$note->id}", [
            'title' => 'Idea actualizada',
            'transcript' => 'Texto editado',
        ])->assertOk()->assertJsonPath('note.title', 'Idea actualizada');

        $this->deleteJson("/herramientas/grabadora/{$note->id}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        Storage::disk('local')->assertMissing($note->file_path);
        $this->assertNull(VoiceNote::find($note->id));
    }

    public function test_voice_note_server_transcription_with_faster_whisper(): void
    {
        Storage::fake('local');
        Process::fake([
            '*' => Process::result(output: 'Hola mundo desde Whisper'),
        ]);

        $file = UploadedFile::fake()->create('demo.webm', 64, 'audio/webm');
        $path = $file->storeAs('voice-notes', 'demo.webm', 'local');
        $note = VoiceNote::create([
            'title' => 'Demo Whisper',
            'file_path' => $path,
            'mime_type' => 'audio/webm',
            'size_bytes' => 64000,
            'duration_seconds' => 10,
        ]);

        $this->postJson("/herramientas/grabadora/{$note->id}/transcribir", [
            'model' => 'tiny',
            'language' => 'es',
        ])->assertOk()
            ->assertJsonPath('engine', 'faster-whisper (tiny)')
            ->assertJsonPath('note.transcript', 'Hola mundo desde Whisper');

        $this->assertDatabaseHas('voice_notes', [
            'id' => $note->id,
            'transcript' => 'Hola mundo desde Whisper',
        ]);
    }
}
