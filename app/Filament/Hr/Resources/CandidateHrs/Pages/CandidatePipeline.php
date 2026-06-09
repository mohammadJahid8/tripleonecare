<?php

namespace App\Filament\Hr\Resources\CandidateHrs\Pages;

use App\Filament\Hr\Actions\GenerateCandidateLoginAction;
use App\Filament\Hr\Resources\CandidateHrs\CandidateHrResource;
use App\Models\CandidateHr;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Relaticle\Flowforge\Board;
use Relaticle\Flowforge\BoardResourcePage;
use Relaticle\Flowforge\Column;

class CandidatePipeline extends BoardResourcePage
{
    protected static string $resource = CandidateHrResource::class;

    protected static ?string $title = 'Candidates';

    protected static bool $shouldRegisterNavigation = false;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('switchView')
                ->label('Table view')
                ->icon(Heroicon::OutlinedTableCells)
                ->color('gray')
                ->url(CandidateHrResource::getUrl('index')),
            Action::make('create')
                ->label('New candidate')
                ->icon(Heroicon::OutlinedPlus)
                ->url(CandidateHrResource::getUrl('create')),
        ];
    }

    public function board(Board $board): Board
    {
        return $board
            ->query($this->getEloquentQuery())
            ->recordTitleAttribute('name')
            ->columnIdentifier('stage')
            ->positionIdentifier('board_position')
            ->cardSchema(fn (Schema $schema): Schema => $schema
                ->components([
                    TextEntry::make('position.name')
                        ->label('')
                        ->size(TextSize::ExtraSmall)
                        ->color('gray'),
                    TextEntry::make('location')
                        ->label('')
                        ->size(TextSize::ExtraSmall)
                        ->color('gray')
                        ->icon('heroicon-m-map-pin'),
                    TextEntry::make('source.name')
                        ->label('')
                        ->size(TextSize::ExtraSmall)
                        ->color('gray'),
                ]))
            ->recordActions([
                GenerateCandidateLoginAction::make(),
            ])
            ->columns([
                Column::make('received_cv')->label('Applied')->color('gray'),
                Column::make('interview')->label('Screening')->color('info'),
                Column::make('confirmation_of_interest')->label('Interview')->color('warning'),
                Column::make('letter_of_offer')->label('Offer')->color('success'),
                Column::make('hired')->label('Hired')->color('success'),
            ]);
    }

    public function getEloquentQuery(): Builder
    {
        return CandidateHr::query();
    }
}
