<?php

namespace App\Filament\Resources\ProductFormResource\Pages;

use App\Filament\Resources\ProductFormResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageProductForms extends ManageRecords
{
    protected static string $resource = ProductFormResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
