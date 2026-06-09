<?php

namespace Tests\Feature\Users;

use App\Enums\OnboardingStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_default_to_pending(): void
    {
        $user = User::factory()->create();
        $this->assertSame(OnboardingStatus::Pending, $user->onboarding_status);
        $this->assertFalse($user->isOnboarded());
    }

    public function test_marking_onboarded_flips_helper(): void
    {
        $user = User::factory()->create(['onboarding_status' => OnboardingStatus::Onboarded]);
        $this->assertTrue($user->isOnboarded());
    }
}
