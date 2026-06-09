<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CandidatePositionHr extends Model
{
    protected $table = 'hr_candidate_positions';

    protected $fillable = ['name', 'slug', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
