<?php

namespace App\Filament\Concerns;

trait RedirectsToList
{
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
