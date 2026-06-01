<?php

use App\Models\MedicalCase;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.clinic')]
#[Title('الحالات')]
class extends Component {
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'status', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function with(): array
    {
        $cases = MedicalCase::query()
            ->with(['patient', 'attachments'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('diagnosis', 'like', $term)
                      ->orWhere('title', 'like', $term)
                      ->orWhere('symptoms', 'like', $term)
                      ->orWhereHas('patient', fn ($pq) => $pq->where('full_name', 'like', $term)->orWhere('phone', 'like', $term));
                });
            })
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when($this->from !== '', fn ($q) => $q->whereDate('visit_date', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('visit_date', '<=', $this->to))
            ->latest('visit_date')
            ->paginate(15);

        return ['cases' => $cases];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900">الحالات الطبية</h1>
            <p class="text-sm text-zinc-500 mt-1">تتبع جميع الحالات والتشخيصات.</p>
        </div>
    </div>

    <div class="clinic-card p-5">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2 relative">
                <input wire:model.live.debounce.300ms="search" placeholder="بحث بالتشخيص أو اسم المريض..." class="input-base pr-10" />
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5 absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
            </div>
            <select wire:model.live="status" class="input-base">
                <option value="all">كل الحالات</option>
                <option value="active">نشطة</option>
                <option value="closed">منتهية</option>
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" wire:model.live="from" class="input-base" placeholder="من" />
                <input type="date" wire:model.live="to" class="input-base" placeholder="إلى" />
            </div>
        </div>
    </div>

    <div class="clinic-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="clinic-table">
                <thead>
                    <tr>
                        <th>المريض</th>
                        <th>التشخيص</th>
                        <th>تاريخ الزيارة</th>
                        <th>المرفقات</th>
                        <th>الحالة</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cases as $case)
                        <tr>
                            <td>
                                <a href="{{ route('patients.show', $case->patient) }}" wire:navigate class="flex items-center gap-2 hover:text-indigo-600">
                                    <span class="avatar-circle size-8 text-xs">{{ $case->patient?->initials() }}</span>
                                    <span class="font-semibold text-zinc-900">{{ $case->patient?->full_name }}</span>
                                </a>
                            </td>
                            <td class="text-zinc-700">{{ $case->diagnosis ?? $case->title ?? '—' }}</td>
                            <td class="text-zinc-600">{{ optional($case->visit_date)->format('Y-m-d') }}</td>
                            <td class="text-zinc-600"><span class="badge bg-zinc-50 text-zinc-700">📎 {{ $case->attachments->count() }}</span></td>
                            <td><span class="badge {{ $case->statusColorClass() }}">{{ $case->statusLabel() }}</span></td>
                            <td>
                                <a href="{{ route('cases.show', $case) }}" wire:navigate class="text-indigo-600 hover:underline text-sm">عرض ←</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-zinc-400 py-12">لا توجد حالات مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($cases->hasPages())
            <div class="px-4 py-3 border-t border-zinc-100">{{ $cases->links() }}</div>
        @endif
    </div>
</div>
