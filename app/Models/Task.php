<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'notes',
    'priority',
    'estimated_pomodoros',
    'completed_pomodoros',
    'is_completed',
    'completed_at',
])]
class Task extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_pomodoros' => 'integer',
            'completed_pomodoros' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(PomodoroSession::class);
    }
}
