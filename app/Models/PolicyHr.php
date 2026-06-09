<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PolicyHr extends Model
{
    protected $table = 'hr_policies';

    protected $fillable = [
        'title', 'version', 'file_path', 'summary',
        'requires_acknowledgement', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'requires_acknowledgement' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function acknowledgements(): HasMany
    {
        return $this->hasMany(PolicyAcknowledgementHr::class, 'policy_id');
    }
}
