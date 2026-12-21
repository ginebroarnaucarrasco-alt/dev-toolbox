<?php

namespace Database\Seeders;

use App\Models\PomodoroSession;
use App\Models\SlugHistory;
use App\Models\Task;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Task::count() === 0) {
            $task1 = Task::create([
                'title' => 'Revisar pull request de autenticación API',
                'notes' => 'Validar refresh tokens y tests de expiración',
                'priority' => 'high',
                'estimated_pomodoros' => 2,
                'completed_pomodoros' => 1,
                'is_completed' => false,
            ]);

            Task::create([
                'title' => 'Optimizar consultas N+1 en el listado principal',
                'notes' => 'Usar eager loading con ::with()',
                'priority' => 'medium',
                'estimated_pomodoros' => 3,
                'completed_pomodoros' => 0,
                'is_completed' => false,
            ]);

            Task::create([
                'title' => 'Actualizar documentación del README',
                'notes' => null,
                'priority' => 'low',
                'estimated_pomodoros' => 1,
                'completed_pomodoros' => 1,
                'is_completed' => true,
                'completed_at' => now()->subHours(2),
            ]);

            PomodoroSession::create([
                'task_id' => $task1->id,
                'mode' => 'work',
                'duration_minutes' => 25,
                'completed_at' => now()->subMinutes(40),
            ]);
        }

        if (SlugHistory::count() === 0) {
            SlugHistory::create([
                'original' => 'Cómo optimizar consultas Eloquent en Laravel 13',
                'slug' => 'como-optimizar-consultas-eloquent-en-laravel-13',
                'separator' => '-',
                'lowercase' => true,
            ]);

            SlugHistory::create([
                'original' => 'Guía rápida de Docker para desarrollo local',
                'slug' => 'guia-rapida-de-docker-para-desarrollo-local',
                'separator' => '-',
                'lowercase' => true,
            ]);
        }
    }
}
