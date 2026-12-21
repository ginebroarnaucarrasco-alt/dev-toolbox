<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'original',
    'slug',
    'separator',
    'lowercase',
])]
class SlugHistory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lowercase' => 'boolean',
        ];
    }
}
