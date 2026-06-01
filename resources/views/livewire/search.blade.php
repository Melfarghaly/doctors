<?php

use App\Models\MedicalCase;
use App\Models\Patient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new
#[Layout('components.layouts.clinic')]
#[Title('بحث')]
class extends Component {
    #[Url(as: 'q', except: '')]
    public string $q = '';

    public function with(): array
    {
        $term = trim($this->q);
        $patients = collect();
        $cases = collect();

        if ($term !== '') {
            $like = '%'.$term.'%';
            $patients = Patient::query()
                ->where('full_name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('national_id', 'like', $like)
                ->limit(20)
                ->get();

            $cases = MedicalCase::query()
                ->with('patient')
                ->where(function ($q) use ($like) {
                    $q->where('diagnosis', 'like', $like)
                      ->orWhere('title', 'like', $like)
                      ->orWhere('symptoms', 'like', $like);
                })
                ->latest('visit_date')
                ->limit(20)
                ->get();
        }

        return ['patients' => $patients, 'cases' => $cases];
    }
}; ?>

<div class="space-y-6">
    <h1 class="text-2xl font-bold text-zinc-900">نتائج البحث</h1>

    <div class="clinic-card p-5">
        <div class="relative">
            <input wire:model.live.debounce.300ms="q" class="input-base pr-10" placeholder="ابحث بالاسم، الهاتف، التشخيص..." autofocus />
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5 absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
        </div>
    </div>

    @if (trim($q) !== '')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-3">المرضى ({{ $patients->count() }})</h2>
                <div class="space-y-2">
                    @forelse ($patients as $p)
                        <a href="{{ route('patients.show', $p) }}" wire:navigate class="flex items-center gap-3 p-2 rounded-xl hover:bg-zinc-50">
                            <span class="avatar-circle size-9 text-xs">{{ $p->initials() }}</span>
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-zinc-900 truncate">{{ $p->full_name }}</div>
                                <div class="text-xs text-zinc-500">{{ $p->phone ?? '—' }}</div>
                            </div>
                        </a>
                    @empty
                        <div class="text-sm text-zinc-400 text-center py-4">لا يوجد مرضى مطابقين.</div>
                    @endforelse
                </div>
            </div>

            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-3">الحالات ({{ $cases->count() }})</h2>
                <div class="space-y-2">
                    @forelse ($cases as $c)
                        <a href="{{ route('cases.show', $c) }}" wire:navigate class="block p-3 rounded-xl hover:bg-zinc-50 border border-zinc-100">
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-semibold text-zinc-900 truncate">{{ $c->diagnosis ?? $c->title }}</div>
                                <span class="text-xs text-zinc-500 shrink-0">{{ optional($c->visit_date)->format('Y-m-d') }}</span>
                            </div>
                            <div class="text-xs text-zinc-500 mt-1">{{ $c->patient?->full_name }}</div>
                        </a>
                    @empty
                        <div class="text-sm text-zinc-400 text-center py-4">لا توجد حالات مطابقة.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        <div class="text-center text-zinc-400 py-12">اكتب كلمة للبحث في المرضى والحالات.</div>
    @endif
</div>
