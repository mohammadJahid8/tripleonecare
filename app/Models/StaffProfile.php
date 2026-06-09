<?php

namespace App\Models;

use App\Enums\EmploymentContractType;
use App\Enums\OnboardingStatus;
use Database\Factories\StaffProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class StaffProfile extends Model implements AuditableContract
{
    /** @use HasFactory<StaffProfileFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'candidate_id',
        'user_id',
        'region_id',
        'start_date',
        'full_name',
        'personal_email',
        'work_email',
        'mobile_number',
        'emergency_contact_name',
        'emergency_contact_number',
        'home_address',
        'willing_to_travel',
        'airpoints_number',
        'qantas_number',
        'employment_contract_type',
        'unit_standard_4098_achieved_at',
        'police_vetted_at',
    ];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CandidateHr::class, 'candidate_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function qualifications(): BelongsToMany
    {
        return $this->belongsToMany(Qualification::class, 'staff_profile_qualification')
            ->withPivot(['awarded_at', 'expires_at', 'evidence_file'])
            ->withTimestamps();
    }

    /**
     * Re-link a candidate's staff profile to the promoted user and mark
     * the user onboarded. Intended hook for a future promotion action;
     * operators may also call manually.
     */
    public static function promoteCandidateToUser(CandidateHr $candidate, User $user): void
    {
        $profile = $candidate->staffProfile;
        if ($profile !== null) {
            $profile->update([
                'candidate_id' => null,
                'user_id' => $user->id,
            ]);
        }

        $user->update(['onboarding_status' => OnboardingStatus::Onboarded]);
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'willing_to_travel' => 'boolean',
            'unit_standard_4098_achieved_at' => 'datetime',
            'police_vetted_at' => 'datetime',
            'employment_contract_type' => EmploymentContractType::class,
        ];
    }
}
