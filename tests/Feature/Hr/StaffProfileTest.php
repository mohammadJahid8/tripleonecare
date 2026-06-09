<?php

namespace Tests\Feature\Hr;

use App\Enums\OnboardingStatus;
use App\Models\CandidateHr;
use App\Models\Qualification;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_profile_attached_to_candidate(): void
    {
        $candidate = CandidateHr::create([
            'name' => 'Alice Candidate',
            'email' => 'alice@example.com',
            'stage' => 'received_cv',
        ]);

        $profile = StaffProfile::factory()->create([
            'candidate_id' => $candidate->id,
            'user_id' => null,
            'full_name' => 'Alice Candidate',
        ]);

        $this->assertNotNull($profile->candidate);
        $this->assertSame($candidate->id, $profile->candidate->id);
        $this->assertNull($profile->user);
        $this->assertSame($profile->id, $candidate->fresh()->staffProfile->id);
    }

    public function test_can_create_profile_attached_to_user(): void
    {
        $user = User::factory()->create();

        $profile = StaffProfile::factory()->create([
            'user_id' => $user->id,
            'candidate_id' => null,
            'full_name' => $user->name,
        ]);

        $this->assertNotNull($profile->user);
        $this->assertSame($user->id, $profile->user->id);
        $this->assertNull($profile->candidate);
        $this->assertSame($profile->id, $user->fresh()->staffProfile->id);
    }

    public function test_promote_candidate_to_user_relinks_profile_and_sets_onboarded_status(): void
    {
        $candidate = CandidateHr::create([
            'name' => 'Bob Promoter',
            'email' => 'bob@example.com',
            'stage' => 'offer',
        ]);

        $profile = StaffProfile::factory()->create([
            'candidate_id' => $candidate->id,
            'user_id' => null,
            'full_name' => 'Bob Promoter',
        ]);

        $user = User::factory()->create([
            'onboarding_status' => OnboardingStatus::Pending,
        ]);

        StaffProfile::promoteCandidateToUser($candidate, $user);

        $profile->refresh();
        $user->refresh();

        $this->assertNull($profile->candidate_id);
        $this->assertSame($user->id, $profile->user_id);
        $this->assertSame(OnboardingStatus::Onboarded, $user->onboarding_status);
    }

    public function test_qualifications_pivot_stores_awarded_expires_evidence(): void
    {
        $profile = StaffProfile::factory()->create([
            'candidate_id' => null,
            'user_id' => null,
        ]);

        $qualification = Qualification::create([
            'name' => 'Test Qualification',
            'slug' => 'test-qualification',
            'is_active' => true,
        ]);

        $profile->qualifications()->attach($qualification->id, [
            'awarded_at' => '2024-01-15',
            'expires_at' => '2027-01-15',
            'evidence_file' => 'qualifications/cert.pdf',
        ]);

        $profile->refresh();

        $this->assertCount(1, $profile->qualifications);
        $pivot = $profile->qualifications->first()->pivot;
        $this->assertSame('2024-01-15', $pivot->awarded_at);
        $this->assertSame('2027-01-15', $pivot->expires_at);
        $this->assertSame('qualifications/cert.pdf', $pivot->evidence_file);
    }
}
