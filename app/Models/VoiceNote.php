<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'file_path',
    'mime_type',
    'size_bytes',
    'duration_seconds',
    'transcript',
])]
class VoiceNote extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function getFormattedSizeAttribute(): string
    {
        if ($this->size_bytes < 1024) {
            return $this->size_bytes.' B';
        }
        if ($this->size_bytes < 1048576) {
            return number_format($this->size_bytes / 1024, 1).' KB';
        }

        return number_format($this->size_bytes / 1048576, 2).' MB';
    }

    public function getFormattedDurationAttribute(): string
    {
        $mins = intdiv($this->duration_seconds, 60);
        $secs = $this->duration_seconds % 60;

        return sprintf('%02d:%02d', $mins, $secs);
    }
}
