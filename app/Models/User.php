<?php

namespace App\Models;

use App\Authorization\CanonicalRoles;
use App\Enums\OnboardingStatus;
use App\Enums\UserType;
use App\Models\Concerns\BelongsToRegion;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Jeffgreco13\FilamentBreezy\Traits\TwoFactorAuthenticatable;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'user_type', 'phone', 'password', 'department_id', 'region_id', 'direct_manager_id', 'avatar_url', 'is_active', 'onboarding_status', 'candidate_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements AuditableContract, FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    use BelongsToRegion;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'onboarding_status' => 'pending',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(CanonicalRoles::all()),
            // The candidate/Employee-Services staff portal (served at /candidate).
            // super_admin/management/quality_assurance manage it; nso_admin views
            // employees read-only; trainers see only their own onboarding.
            // ('quality_assurance' is an ad-hoc Shield role, not a canonical one.)
            'hr' => $this->hasAnyRole([
                CanonicalRoles::SUPER_ADMIN,
                CanonicalRoles::MANAGEMENT,
                CanonicalRoles::NSO_ADMIN,
                CanonicalRoles::TRAINER,
                'quality_assurance',
            ]),
            'student' => $this->user_type === UserType::Student
                || $this->hasRole(CanonicalRoles::SUPER_ADMIN),
            'candidate' => $this->user_type === UserType::Candidate
                || $this->hasRole(CanonicalRoles::SUPER_ADMIN),
            default => false,
        };
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar_url ? Storage::disk('public')->url($this->avatar_url) : null;
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function directManager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'direct_manager_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'direct_manager_id');
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'assigned_to');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'instructor_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CandidateHr::class, 'candidate_id');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /**
     * Courses (and their levels) this employee is authorised to teach.
     */
    public function authorisedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_user')->withTimestamps();
    }

    /**
     * The staff member's display name, preferring their staff profile.
     */
    public function fullDisplayName(): string
    {
        return trim($this->staffProfile?->full_name ?: ($this->name ?? ''));
    }

    /**
     * Split the display name into first name and surname for timesheet display
     * and CSV export. The surname is everything after the first space.
     *
     * @return array{first: string, surname: string}
     */
    public function nameParts(): array
    {
        $full = $this->fullDisplayName();

        if ($full === '') {
            return ['first' => '', 'surname' => ''];
        }

        $position = strpos($full, ' ');

        if ($position === false) {
            return ['first' => $full, 'surname' => ''];
        }

        return [
            'first' => substr($full, 0, $position),
            'surname' => trim(substr($full, $position + 1)),
        ];
    }

    public static function getBoltUserFullNameAttribute(): string
    {
        return 'name';
    }

    public function isOnboarded(): bool
    {
        return $this->onboarding_status === OnboardingStatus::Onboarded;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'user_type' => UserType::class,
            'onboarding_status' => OnboardingStatus::class,
        ];
    }
}
