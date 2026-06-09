<?php

namespace App\Models;

use Database\Factories\KitTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class KitType extends Model implements AuditableContract
{
    /** @use HasFactory<KitTypeFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'mode',
        'items',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
