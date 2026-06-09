<?php

namespace App\Models;

use Database\Factories\QualificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Qualification extends Model implements AuditableContract
{
    /** @use HasFactory<QualificationFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    public function staffProfiles(): BelongsToMany
    {
        return $this->belongsToMany(StaffProfile::class, 'staff_profile_qualification')
            ->withPivot(['awarded_at', 'expires_at', 'evidence_file'])
            ->withTimestamps();
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
