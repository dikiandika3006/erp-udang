<?php

namespace App\Filament\Resources\ShrinkageStandardResource\Pages;

use App\Filament\Resources\ShrinkageStandardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageShrinkageStandards extends ManageRecords
{
    protected static string $resource = ShrinkageStandardResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
