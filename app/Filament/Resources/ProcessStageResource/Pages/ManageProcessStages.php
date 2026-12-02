<?php

namespace App\Filament\Resources\ProcessStageResource\Pages;

use App\Filament\Resources\ProcessStageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProcessStages extends ManageRecords
{
    protected static string $resource = ProcessStageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
