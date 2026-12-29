<?php

namespace App\Filament\Resources\CustomPackageResource\Pages;

use App\Filament\Resources\CustomPackageResource;
use Filament\Actions;
use Filament\Pages\Actions\Action;
use Filament\Pages\Actions\CreateAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Request;

class EditCustomPackage extends EditRecord
{
    protected static string $resource = CustomPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Action::make('Save as New')
                ->label('Save as new custom package')
                ->color('gray')
                ->action(fn () => $this->saveAsNew($this->record))
                ->successNotificationTitle('New custom package saved')
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function saveAsNew($record)
    {
        $model = $this->getModel();
        $inputValues = $this->form->getState();
        $newModel = $record->replicate();
        unset($inputValues['id']);
        $newModel->fill($inputValues);
        $newModel->save();
        $this->redirect($this->getResource()::getUrl('index'));
    }
}
