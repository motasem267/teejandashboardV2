<?php

namespace App\Filament\Resources\Marks\Pages;

use App\Filament\Resources\Marks\MarkResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\UniqueConstraintViolationException;

class CreateMark extends CreateRecord
{
    protected static string $resource = MarkResource::class;
    
    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('حفظ')
                ->color('gray'),
            $this->getCreateAnotherFormAction()
                ->label('إضافة')
                ->color('primary'),
            $this->getCancelFormAction()
                ->label('إلغاء'),
        ];
    }
    
    protected function getCreateAnotherFormAction(): Action
    {
        return Action::make('createAnother')
            ->action('createAnother')
            ->keyBindings(['mod+shift+s'])
            ->color('primary');
    }
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // التحقق من وجود درجة مكررة
        if (\App\Models\mark::markExists(
            $data['student_id'],
            $data['subject_id'],
            $data['AcademicPeriodID'],
            $data['academic_year_id']
        )) {
            Notification::make()
                ->title('خطأ في الإضافة')
                ->body('الدرجة موجودة مسبقاً. لا يمكن إضافة درجة مكررة لنفس الطالب في نفس المادة والفترة والسنة.')
                ->danger()
                ->persistent()
                ->send();
            
            $this->halt();
        }
        
        // حفظ جميع البيانات (بما فيها الصف) للاستخدام بعد الإنشاء
        session()->put('last_mark_data', [
            'grade_id' => $data['grade_id'] ?? null,
            'student_id' => $data['student_id'],
            'subject_id' => $data['subject_id'],
            'AcademicPeriodID' => $data['AcademicPeriodID'],
            'academic_year_id' => $data['academic_year_id'],
        ]);
        
        // إزالة grade_id من البيانات لأنه ليس جزءاً من جدول marks
        unset($data['grade_id']);
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // إعادة تعيين النموذج بالاختيارات المحفوظة وتصفير حقل الدرجة فقط
        $this->form->fill([
            'grade_id' => session('last_mark_data.grade_id'),
            'student_id' => session('last_mark_data.student_id'),
            'subject_id' => session('last_mark_data.subject_id'),
            'AcademicPeriodID' => session('last_mark_data.AcademicPeriodID'),
            'academic_year_id' => session('last_mark_data.academic_year_id'),
            'student_mark' => null, // تصفير الدرجة فقط
        ]);
    }
    
    protected function onValidationError(\Illuminate\Validation\ValidationException $exception): void
    {
        Notification::make()
            ->title('خطأ في البيانات المدخلة')
            ->body('يرجى التحقق من صحة البيانات المدخلة.')
            ->danger()
            ->send();
    }
    
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'تم إضافة الدرجة بنجاح';
    }
}
