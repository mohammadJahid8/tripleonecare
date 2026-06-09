<?php

namespace App\Models;

use Database\Factories\CustomerLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CustomerLocation extends Model implements AuditableContract
{
    /** @use HasFactory<CustomerLocationFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'contact_id',
        'name',
        'address_line',
        'city',
        'postcode',
        'region_id',
        'contact_person',
        'contact_phone',
        'contact_email',
        'notes',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
