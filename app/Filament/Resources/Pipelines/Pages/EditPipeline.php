<?php

namespace App\Filament\Resources\Pipelines\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Pipelines\PipelineResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPipeline extends EditRecord
{
    use RedirectsToList;

    protected static string $resource = PipelineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
