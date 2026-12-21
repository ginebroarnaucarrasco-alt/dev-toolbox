<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PomodoroController;
use App\Http\Controllers\SlugController;
use App\Http\Controllers\ToolsController;
use App\Http\Controllers\VoiceRecorderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('herramientas')->name('tools.')->group(function (): void {
    // Generador de Slugs
    Route::get('/slug', [SlugController::class, 'index'])->name('slug');
    Route::post('/slug/generar', [SlugController::class, 'generate'])->name('slug.generate');
    Route::delete('/slug/historial/{slugHistory}', [SlugController::class, 'destroyHistory'])->name('slug.history.destroy');
    Route::delete('/slug/historial', [SlugController::class, 'clearHistory'])->name('slug.history.clear');

    // Cronómetro Pomodoro y Tareas
    Route::get('/pomodoro', [PomodoroController::class, 'index'])->name('pomodoro');
    Route::post('/pomodoro/tareas', [PomodoroController::class, 'storeTask'])->name('pomodoro.tasks.store');
    Route::patch('/pomodoro/tareas/{task}', [PomodoroController::class, 'updateTask'])->name('pomodoro.tasks.update');
    Route::post('/pomodoro/tareas/{task}/toggle', [PomodoroController::class, 'toggleTask'])->name('pomodoro.tasks.toggle');
    Route::delete('/pomodoro/tareas/{task}', [PomodoroController::class, 'destroyTask'])->name('pomodoro.tasks.destroy');
    Route::post('/pomodoro/sesiones', [PomodoroController::class, 'storeSession'])->name('pomodoro.sessions.store');
    Route::get('/pomodoro/estadisticas', [PomodoroController::class, 'stats'])->name('pomodoro.stats');

    // Herramientas adicionales para programadores
    Route::get('/json', [ToolsController::class, 'json'])->name('json');
    Route::get('/codificador', [ToolsController::class, 'encoder'])->name('encoder');

    Route::get('/generador', [ToolsController::class, 'generator'])->name('generator');
    Route::post('/generador/ids', [ToolsController::class, 'generateIds'])->name('generator.ids');
    Route::post('/generador/hash', [ToolsController::class, 'generateHash'])
        ->middleware('throttle:30,1')
        ->name('generator.hash');
    Route::post('/generador/bcrypt-verificar', [ToolsController::class, 'verifyBcrypt'])
        ->middleware('throttle:30,1')
        ->name('generator.bcrypt.verify');

    Route::get('/regex', [ToolsController::class, 'regex'])->name('regex');
    Route::get('/timestamp', [ToolsController::class, 'timestamp'])->name('timestamp');
    Route::get('/jwt', [ToolsController::class, 'jwt'])->name('jwt');
    Route::get('/diff', [ToolsController::class, 'diff'])->name('diff');
    Route::get('/colores', [ToolsController::class, 'colors'])->name('colors');
    Route::get('/markdown', [ToolsController::class, 'markdown'])->name('markdown');

    // Grabadora de Voz
    Route::get('/grabadora', [VoiceRecorderController::class, 'index'])->name('voice');
    Route::post('/grabadora', [VoiceRecorderController::class, 'store'])->name('voice.store');
    Route::get('/grabadora/{voiceNote}/audio', [VoiceRecorderController::class, 'audio'])->name('voice.audio');
    Route::get('/grabadora/{voiceNote}/descargar', [VoiceRecorderController::class, 'download'])->name('voice.download');
    Route::patch('/grabadora/{voiceNote}', [VoiceRecorderController::class, 'update'])->name('voice.update');
    Route::post('/grabadora/{voiceNote}/transcribir', [VoiceRecorderController::class, 'transcribe'])
        ->middleware('throttle:10,1')
        ->name('voice.transcribe');
    Route::delete('/grabadora/{voiceNote}', [VoiceRecorderController::class, 'destroy'])->name('voice.destroy');
});
