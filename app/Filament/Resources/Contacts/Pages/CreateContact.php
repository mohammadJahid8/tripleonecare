<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Concerns\RedirectsToList;
use App\Filament\Resources\Contacts\ContactResource;
use Filament\Resources\Pages\CreateRecord;

class CreateContact extends CreateRecord
{
    use RedirectsToList;

    protected static string $resource = ContactResource::class;
}
