<?php

namespace App\Enums;

enum OnboardingStatus: string
{
    case Pending = 'pending';
    case Onboarded = 'onboarded';
}
