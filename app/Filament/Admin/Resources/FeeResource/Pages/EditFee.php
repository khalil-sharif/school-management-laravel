<?php

namespace App\Filament\Admin\Resources\FeeResource\Pages;

use App\Filament\Admin\Resources\FeeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFee extends EditRecord
{
    protected static string $resource = FeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
