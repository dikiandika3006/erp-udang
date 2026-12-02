<?php

namespace App\Filament\Resources\ShrimpSpeciesResource\Pages;

use App\Filament\Resources\ShrimpSpeciesResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageShrimpSpecies extends ManageRecords
{
    protected static string $resource = ShrimpSpeciesResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
