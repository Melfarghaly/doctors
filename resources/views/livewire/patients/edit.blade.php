<?php

use App\Models\Patient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new
#[Layout('components.layouts.clinic')]
#[Title('تعديل بيانات المريض')]
class extends Component {
    public Patient $patient;
    public string $full_name = '';
    public ?string $phone = null;
    public ?int $age = null;
    public string $age_unit = 'years';
    public ?string $gender = null;
    public ?string $address = null;
    public ?string $national_id = null;
    public ?string $blood_type = null;
    public ?string $allergies = null;
    public ?string $chronic_diseases = null;
    public ?string $notes = null;

    public function mount(Patient $patient): void
    {
        $this->patient = $patient;
        $this->full_name = $patient->full_name;
        $this->phone = $patient->phone;
        $this->age = $patient->age;
        $this->age_unit = $patient->age_unit ?? 'years';
        $this->gender = $patient->gender;
        $this->address = $patient->address;
        $this->national_id = $patient->national_id;
        $this->blood_type = $patient->blood_type;
        $this->allergies = $patient->allergies;
        $this->chronic_diseases = $patient->chronic_diseases;
        $this->notes = $patient->notes;
    }

    public function save(): void
    {
        $data = $this->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'age' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'age_unit' => ['required', 'in:years,months,days'],
            'gender' => ['nullable', 'in:male,female'],
            'address' => ['nullable', 'string', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'blood_type' => ['nullable', 'string', 'max:5'],
            'allergies' => ['nullable', 'string'],
            'chronic_diseases' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->patient->update($data);

        session()->flash('success', 'تم تحديث بيانات المريض.');
        $this->redirectRoute('patients.show', ['patient' => $this->patient->id], navigate: true);
    }
}; ?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-zinc-900">تعديل بيانات: {{ $patient->full_name }}</h1>
        <a href="{{ route('patients.show', $patient) }}" wire:navigate class="btn-secondary">إلغاء</a>
    </div>

    <form wire:submit="save" class="clinic-card p-6 space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الاسم بالكامل <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="full_name" class="input-base" />
                @error('full_name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">رقم الهاتف</label>
                <input type="text" wire:model="phone" class="input-base" dir="ltr" />
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">العمر</label>
                <div class="flex gap-2">
                    <input type="number" wire:model="age" class="input-base flex-1 min-w-0" min="0" max="9999" placeholder="0" />
                    <select wire:model="age_unit" class="input-base w-28 shrink-0">
                        <option value="years">سنة</option>
                        <option value="months">شهر</option>
                        <option value="days">يوم</option>
                    </select>
                </div>
                @error('age') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">النوع</label>
                <select wire:model="gender" class="input-base">
                    <option value="">اختر</option>
                    <option value="male">ذكر</option>
                    <option value="female">أنثى</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">العنوان</label>
                <input type="text" wire:model="address" class="input-base" />
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الرقم القومي</label>
                <input type="text" wire:model="national_id" class="input-base" dir="ltr" />
            </div>
            <div>
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">فصيلة الدم</label>
                <select wire:model="blood_type" class="input-base">
                    <option value="">—</option>
                    @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt)
                        <option value="{{ $bt }}">{{ $bt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الحساسيات</label>
                <textarea wire:model="allergies" rows="2" class="input-base"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الأمراض المزمنة</label>
                <textarea wire:model="chronic_diseases" rows="2" class="input-base"></textarea>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-zinc-700 mb-1.5">ملاحظات عامة</label>
                <textarea wire:model="notes" rows="3" class="input-base"></textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100">
            <a href="{{ route('patients.show', $patient) }}" wire:navigate class="btn-secondary">إلغاء</a>
            <button type="submit" class="btn-primary">حفظ التغييرات</button>
        </div>
    </form>
</div>
