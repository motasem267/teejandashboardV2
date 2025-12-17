<?php

namespace App\Filament\Resources\Marks\Pages;

use App\Filament\Resources\Marks\MarkResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditMark extends EditRecord
{
    protected static string $resource = MarkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // التحقق من وجود درجة مكررة (باستثناء السجل الحالي)
        if (\App\Models\mark::markExists(
            $data['student_id'],
            $data['subject_id'],
            $data['AcademicPeriodID'],
            $data['academic_year_id'],
            $this->record->id
        )) {
            Notification::make()
                ->title('خطأ في التعديل')
                ->body('الدرجة موجودة مسبقاً. لا يمكن تعديل الدرجة لتصبح مكررة لنفس الطالب في نفس المادة والفترة والسنة.')
                ->danger()
                ->persistent()
                ->send();
            
            $this->halt();
        }
        
        return $data;
    }
    
    protected function onValidationError(\Illuminate\Validation\ValidationException $exception): void
    {
        Notification::make()
            ->title('خطأ في البيانات المدخلة')
            ->body('يرجى التحقق من صحة البيانات المدخلة.')
            ->danger()
            ->send();
    }
    
    protected function getSavedNotificationTitle(): ?string
    {
        return 'تم تحديث الدرجة بنجاح';
    }
}
