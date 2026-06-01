<?php

use App\Models\MedicalCase;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new
#[Layout('components.layouts.clinic')]
#[Title('تعديل الحالة')]
class extends Component {
    public MedicalCase $case;
    public string $visit_date = '';
    public ?string $title = null;
    public ?string $symptoms = null;
    public ?string $diagnosis = null;
    public ?string $treatment_plan = null;
    public ?string $prescription = null;
    public ?string $doctor_notes = null;
    public string $status = 'active';
    public ?string $cost = null;

    public function mount(MedicalCase $case): void
    {
        $this->case = $case;
        $this->visit_date = optional($case->visit_date)->format('Y-m-d') ?? now()->format('Y-m-d');
        $this->title = $case->title;
        $this->symptoms = $case->symptoms;
        $this->diagnosis = $case->diagnosis;
        $this->treatment_plan = $case->treatment_plan;
        $this->prescription = $case->prescription;
        $this->doctor_notes = $case->doctor_notes;
        $this->status = $case->status;
        $this->cost = $case->cost ? (string) $case->cost : null;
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

        $this->case->update($data);

        session()->flash('success', 'تم تحديث الحالة.');
        $this->redirectRoute('cases.show', ['case' => $this->case->id], navigate: true);
    }
}; ?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-zinc-900">تعديل الحالة</h1>
        <a href="{{ route('cases.show', $case) }}" wire:navigate class="btn-secondary">إلغاء</a>
    </div>

    <form wire:submit="save" class="clinic-card p-6 space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">تاريخ الزيارة</label>
                <input type="date" wire:model="visit_date" class="input-base" />
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">حالة المتابعة</label>
                <select wire:model="status" class="input-base">
                    <option value="active">نشطة</option>
                    <option value="closed">منتهية</option>
                </select>
            </div>
            <div class="md:col-span-2"><label class="block text-sm font-semibold text-zinc-700 mb-1.5">عنوان الحالة</label><input type="text" wire:model="title" class="input-base" /></div>
            <div class="md:col-span-2"><label class="block text-sm font-semibold text-zinc-700 mb-1.5">الأعراض</label><textarea wire:model="symptoms" rows="3" class="input-base"></textarea></div>
            <div class="md:col-span-2"><label class="block text-sm font-semibold text-zinc-700 mb-1.5">التشخيص</label><textarea wire:model="diagnosis" rows="2" class="input-base"></textarea></div>
            <div class="md:col-span-2"><label class="block text-sm font-semibold text-zinc-700 mb-1.5">الخطة العلاجية</label><textarea wire:model="treatment_plan" rows="3" class="input-base"></textarea></div>
            <div class="md:col-span-2"><label class="block text-sm font-semibold text-zinc-700 mb-1.5">الوصفة الطبية</label><textarea wire:model="prescription" rows="3" class="input-base"></textarea></div>
            <div class="md:col-span-2"><label class="block text-sm font-semibold text-zinc-700 mb-1.5">ملاحظات الطبيب</label><textarea wire:model="doctor_notes" rows="2" class="input-base"></textarea></div>
            <div><label class="block text-sm font-semibold text-zinc-700 mb-1.5">التكلفة</label><input type="number" step="0.01" wire:model="cost" class="input-base" /></div>
        </div>
        <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100">
            <a href="{{ route('cases.show', $case) }}" wire:navigate class="btn-secondary">إلغاء</a>
            <button type="submit" class="btn-primary">حفظ التغييرات</button>
        </div>
    </form>
</div>
