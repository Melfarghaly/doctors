<?php

use App\Models\Patient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.clinic')]
#[Title('المرضى')]
class extends Component {
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $gender = 'all';

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'gender'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        if (! auth()->user()->isDoctor()) {
            session()->flash('error', 'لا تملك صلاحية الحذف.');
            return;
        }

        Patient::query()->whereKey($id)->delete();
        session()->flash('success', 'تم حذف بيانات المريض.');
    }

    public function with(): array
    {
        $patients = Patient::query()
            ->withCount(['cases', 'appointments'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('full_name', 'like', $term)
                      ->orWhere('phone', 'like', $term)
                      ->orWhere('national_id', 'like', $term);
                });
            })
            ->when($this->gender !== 'all', fn ($q) => $q->where('gender', $this->gender))
            ->latest()
            ->paginate(15);

        return ['patients' => $patients];
    }
}; ?>

<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900">المرضى</h1>
            <p class="text-sm text-zinc-500 mt-1">جميع المرضى المسجلين بالعيادة.</p>
        </div>
        <a href="{{ route('patients.create') }}" wire:navigate class="btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            إضافة مريض
        </a>
    </div>

    <div class="clinic-card p-5">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="md:col-span-2 relative">
                <input wire:model.live.debounce.300ms="search" placeholder="بحث بالاسم أو رقم الهاتف أو الرقم القومي..." class="input-base pr-10" />
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5 absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            </div>
            <select wire:model.live="gender" class="input-base">
                <option value="all">كل الأنواع</option>
                <option value="male">ذكر</option>
                <option value="female">أنثى</option>
            </select>
        </div>
    </div>

    <div class="clinic-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="clinic-table">
                <thead>
                    <tr>
                        <th>المريض</th>
                        <th>الهاتف</th>
                        <th>العمر</th>
                        <th>النوع</th>
                        <th>الحالات</th>
                        <th>المواعيد</th>
                        <th class="text-left">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <td>
                                <a href="{{ route('patients.show', $patient) }}" wire:navigate class="flex items-center gap-3 hover:text-indigo-600">
                                    <span class="avatar-circle size-9 text-xs">{{ $patient->initials() }}</span>
                                    <div>
                                        <div class="font-semibold text-zinc-900">{{ $patient->full_name }}</div>
                                        <div class="text-xs text-zinc-500">{{ $patient->address ?? '—' }}</div>
                                    </div>
                                </a>
                            </td>
                            <td class="text-zinc-600 ltr:text-left">{{ $patient->phone ?? '—' }}</td>
                            <td class="text-zinc-600">{{ $patient->ageLabel() }}</td>
                            <td class="text-zinc-600">{{ $patient->genderLabel() }}</td>
                            <td>
                                <span class="badge bg-indigo-50 text-indigo-700">{{ $patient->cases_count }}</span>
                            </td>
                            <td>
                                <span class="badge bg-amber-50 text-amber-700">{{ $patient->appointments_count }}</span>
                            </td>
                            <td>
                                <div class="flex items-center gap-1 justify-start">
                                    <a href="{{ route('patients.show', $patient) }}" wire:navigate class="btn-ghost" title="عرض">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                    </a>
                                    <a href="{{ route('patients.edit', $patient) }}" wire:navigate class="btn-ghost" title="تعديل">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg>
                                    </a>
                                    @if (auth()->user()->isDoctor())
                                        <button wire:click="delete({{ $patient->id }})" wire:confirm="هل أنت متأكد من حذف بيانات هذا المريض؟" class="btn-ghost text-rose-600 hover:bg-rose-50" title="حذف">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-zinc-400 py-12">لا يوجد مرضى مطابقين.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($patients->hasPages())
            <div class="px-4 py-3 border-t border-zinc-100">
                {{ $patients->links() }}
            </div>
        @endif
    </div>
</div>
