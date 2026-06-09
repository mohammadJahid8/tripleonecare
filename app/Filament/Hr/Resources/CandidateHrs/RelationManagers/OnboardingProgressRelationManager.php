<?php

namespace App\Filament\Hr\Resources\CandidateHrs\RelationManagers;

use App\Models\CandidateHr;
use App\Models\CandidateOnboardingProgressHr;
use App\Models\OnboardingStepHr;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class OnboardingProgressRelationManager extends RelationManager
{
    protected static string $relationship = 'onboardingProgress';

    protected static ?string $title = 'Onboarding Checklist';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')
                ->options([
                    'pending' => 'Not Started',
                    'in_progress' => 'In Progress',
                    'completed' => 'Completed',
                ])
                ->required(),
            DatePicker::make('due_date')->label('Due date'),
            Textarea::make('notes')->rows(3)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('onboardingStep.name')
            ->columns([
                TextColumn::make('onboardingStep.name')->label('Step')->searchable(),
                TextColumn::make('onboardingStep.category')
                    ->label('Category')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'document' => 'info',
                        'internal' => 'warning',
                        'equipment' => 'success',
                        'induction' => 'primary',
                        default => 'gray',
                    })
                    ->placeholder('—'),
                TextColumn::make('onboardingStep.responsible_role')->label('Responsible')->placeholder('—'),
                TextColumn::make('effective_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'in_progress' => 'info',
                        'overdue' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'completed' => 'Completed',
                        'in_progress' => 'In Progress',
                        'overdue' => 'Overdue',
                        default => 'Not Started',
                    }),
                TextColumn::make('due_date')
                    ->label('Due')
                    ->date()
                    ->color(fn (CandidateOnboardingProgressHr $r): ?string => ($r->due_date && $r->due_date->isPast() && $r->status !== 'completed') ? 'danger' : null)
                    ->placeholder('—'),
                TextColumn::make('completed_at')->label('Completed')->dateTime()->placeholder('—'),
                TextColumn::make('completedByUser.name')->label('By')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Not Started',
                    'in_progress' => 'In Progress',
                    'completed' => 'Completed',
                ]),
            ])
            ->recordActions([EditAction::make()])
            ->headerActions([
                Action::make('initChecklist')
                    ->label('Initialize Checklist')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->color('gray')
                    ->action(function (): void {
                        /** @var CandidateHr $candidate */
                        $candidate = $this->getOwnerRecord();

                        $existingStepIds = $candidate->onboardingProgress()->pluck('onboarding_step_id');
                        $typeSlug = $candidate->type?->slug;

                        $steps = OnboardingStepHr::query()
                            ->where('is_active', true)
                            ->where(function ($query) use ($typeSlug) {
                                $query->where('applies_to', 'all');
                                if ($typeSlug !== null) {
                                    $query->orWhere('applies_to', $typeSlug);
                                }
                            })
                            ->whereNotIn('id', $existingStepIds)
                            ->get();

                        foreach ($steps as $step) {
                            $candidate->onboardingProgress()->create([
                                'onboarding_step_id' => $step->id,
                                'status' => 'pending',
                            ]);
                        }

                        Notification::make()
                            ->title($steps->count().' checklist items added')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markCompleted')
                        ->label('Mark Completed')
                        ->icon('heroicon-o-check-circle')
                        ->action(fn (Collection $records) => $records->each->update([
                            'status' => 'completed',
                            'completed_at' => now(),
                            'completed_by' => auth()->id(),
                        ]))
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation(),
                    BulkAction::make('markInProgress')
                        ->label('Mark In Progress')
                        ->icon('heroicon-o-arrow-path')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'in_progress']))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('markPending')
                        ->label('Mark Pending')
                        ->icon('heroicon-o-clock')
                        ->action(fn (Collection $records) => $records->each->update([
                            'status' => 'pending',
                            'completed_at' => null,
                            'completed_by' => null,
                        ]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->modifyQueryUsing(fn ($query) => $query
                ->join('hr_onboarding_steps', 'hr_candidate_onboarding_progress.onboarding_step_id', '=', 'hr_onboarding_steps.id')
                ->orderBy('hr_onboarding_steps.sort_order')
                ->select('hr_candidate_onboarding_progress.*')
            );
    }
}
