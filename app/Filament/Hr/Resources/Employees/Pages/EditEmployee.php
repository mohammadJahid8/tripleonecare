<?php

namespace App\Filament\Hr\Resources\Employees\Pages;

use App\Filament\Hr\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;
}
