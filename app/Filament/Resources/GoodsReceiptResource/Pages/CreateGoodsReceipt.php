<?php

namespace App\Filament\Resources\GoodsReceiptResource\Pages;

use App\Filament\Resources\GoodsReceiptResource;
use App\Models\PurchaseOrder;
use Filament\Resources\Pages\CreateRecord;

class CreateGoodsReceipt extends CreateRecord
{
    protected static string $resource = GoodsReceiptResource::class;

    protected function afterFill(): void
    {
        $po = PurchaseOrder::with('items')->find(request()->query('po'));
        if (! $po) {
            return;
        }
        $this->form->fill(array_merge($this->form->getRawState(), [
            'supplier_id' => $po->supplier_id,
            'purchase_order_id' => $po->id,
            'items' => $po->items->mapWithKeys(fn ($i) => [(string) str()->uuid() => [
                'product_id' => $i->product_id,
                'shrimp_size_id' => $i->shrimp_size_id,
                'grade_id' => null,
                'qty_kg' => (float) $i->qty_kg,
                'price_per_kg' => (float) $i->price_per_kg,
                'subtotal' => (float) $i->subtotal,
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
