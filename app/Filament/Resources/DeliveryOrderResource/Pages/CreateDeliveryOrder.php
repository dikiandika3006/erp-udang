<?php

namespace App\Filament\Resources\DeliveryOrderResource\Pages;

use App\Filament\Resources\DeliveryOrderResource;
use App\Models\SalesOrder;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOrder extends CreateRecord
{
    protected static string $resource = DeliveryOrderResource::class;

    protected function afterFill(): void
    {
        $so = SalesOrder::with('items')->find(request()->query('so'));
        if (! $so) {
            return;
        }
        $this->form->fill(array_merge($this->form->getRawState(), [
            'sales_order_id' => $so->id,
            'customer_id' => $so->customer_id,
            'items' => $so->items->filter(fn ($i) => $i->qty_kg > $i->delivered_kg)->mapWithKeys(fn ($i) => [(string) str()->uuid() => [
                'sales_order_item_id' => $i->id,
                'stock_lot_id' => null,
                'qty_kg' => round((float) $i->qty_kg - (float) $i->delivered_kg, 3),
                'cartons' => $i->cartons,
            ]])->all(),
        ]));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
