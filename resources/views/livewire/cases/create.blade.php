<?php

use App\Models\MedicalCase;
use App\Models\Patient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new
#[Layout('components.layouts.clinic')]
#[Title('حالة جديدة')]
class extends Component {
    public Patient $patient;

    public string $visit_date = '';
    public ?string $title = null;
    public ?string $symptoms = null;
    public ?string $diagnosis = null;
    public ?string $treatment_plan = null;
    public ?string $prescription = null;
    public ?string $doctor_notes = null;
    public string $status = 'active';
    public ?string $cost = null;

    public function mount(Patient $patient): void
    {
        $this->patient = $patient;
        $this->visit_date = now()->format('Y-m-d');
    }

    public function save(): void
    {
        $data = $this->validate([
            'visit_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'symptoms' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'treatment_plan' => ['nullable', 'string'],
            'prescription' => ['nullable', 'string'],
            'doctor_notes' => ['nullable', 'string'],
            'status' => ['required', 'in:active,closed'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $case = $this->patient->cases()->create($data + ['created_by' => auth()->id()]);

        session()->flash('success', 'تم إضافة الحالة.');
        $this->redirectRoute('cases.show', ['case' => $case->id], navigate: true);
    }
}; ?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900">حالة جديدة</h1>
            <p class="text-sm text-zinc-500 mt-1">المريض: <span class="font-semibold text-zinc-700">{{ $patient->full_name }}</span></p>
        </div>
        <a href="{{ route('patients.show', $patient) }}" wire:navigate class="btn-secondary">إلغاء</a>
    </div>

    <form wire:submit="save" class="clinic-card p-6 space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">تاريخ الزيارة <span class="text-rose-500">*</span></label>
                <input type="date" wire:model="visit_date" class="input-base" />
                @error('visit_date') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">حالة المتابعة</label>
                <select wire:model="status" class="input-base">
                    <option value="active">نشطة</option>
                    <option value="closed">منتهية</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">عنوان الحالة</label>
                <input type="text" wire:model="title" class="input-base" placeholder="مثال: التهاب الجهاز التنفسي العلوي" />
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الأعراض</label>
                <textarea wire:model="symptoms" rows="3" class="input-base"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">التشخيص</label>
                <textarea wire:model="diagnosis" rows="2" class="input-base"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الخطة العلاجية</label>
                <textarea wire:model="treatment_plan" rows="3" class="input-base"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الوصفة الطبية</label>
                <textarea wire:model="prescription" rows="3" class="input-base"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">ملاحظات الطبيب</label>
                <textarea wire:model="doctor_notes" rows="2" class="input-base"></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">التكلفة (اختياري)</label>
                <input type="number" step="0.01" wire:model="cost" class="input-base" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100">
            <a href="{{ route('patients.show', $patient) }}" wire:navigate class="btn-secondary">إلغاء</a>
            <button type="submit" class="btn-primary">حفظ الحالة</button>
        </div>
    </form>
</div>
