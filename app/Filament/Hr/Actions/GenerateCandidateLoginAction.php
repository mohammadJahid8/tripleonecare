<?php

namespace App\Filament\Hr\Actions;

use App\Enums\UserType;
use App\Models\CandidateHr;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class GenerateCandidateLoginAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'generateCandidateLogin';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(fn (CandidateHr $record): string => $this->candidateUser($record) ? 'Reset password' : 'Generate login')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->modalHeading(fn (CandidateHr $record): string => $this->candidateUser($record)
                ? 'Reset candidate password'
                : 'Generate candidate login')
            ->modalDescription(fn (CandidateHr $record): string => $this->candidateUser($record)
                ? "This will reset the password for {$record->name}. They'll receive a password-reset email at {$record->email}."
                : "This will create an /onboarding portal login for {$record->name} at {$record->email}.")
            ->modalSubmitActionLabel('Generate')
            ->requiresConfirmation()
            ->action(function (CandidateHr $record): void {
                if (! $record->email) {
                    Notification::make()
                        ->title('Cannot generate login')
                        ->body("{$record->name} has no email address on file.")
                        ->danger()
                        ->send();

                    return;
                }

                $user = $this->candidateUser($record);

                if (! $user) {
                    $user = User::create([
                        'name' => $record->name,
                        'email' => $record->email,
                        'password' => Hash::make(Str::password(16)),
                        'user_type' => UserType::Candidate->value,
                        'candidate_id' => $record->id,
                        'is_active' => true,
                    ]);
                } else {
                    $user->update([
                        'password' => Hash::make(Str::password(16)),
                    ]);
                }

                Password::broker()->sendResetLink(['email' => $user->email]);

                Notification::make()
                    ->title('Login ready')
                    ->body("Password-reset email sent to {$user->email}.")
                    ->success()
                    ->send();
            });
    }

    private function candidateUser(CandidateHr $record): ?User
    {
        return User::query()
            ->where('candidate_id', $record->id)
            ->where('user_type', UserType::Candidate->value)
            ->first();
    }
}
