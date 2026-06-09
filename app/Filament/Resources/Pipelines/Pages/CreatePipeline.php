<?php

namespace App\Filament\Resources\Pipelines\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Pipelines\PipelineResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePipeline extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = PipelineResource::class;
}
