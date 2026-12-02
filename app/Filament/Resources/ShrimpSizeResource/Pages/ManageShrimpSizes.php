<?php

namespace App\Filament\Resources\ShrimpSizeResource\Pages;

use App\Filament\Resources\ShrimpSizeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageShrimpSizes extends ManageRecords
{
    protected static string $resource = ShrimpSizeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
