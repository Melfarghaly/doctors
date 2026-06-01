<?php

use App\Models\Appointment;
use App\Models\Patient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.clinic')]
#[Title('المواعيد')]
class extends Component {
    use WithPagination;

    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: 'upcoming')]
    public string $when = 'upcoming'; // upcoming, today, past, all

    // form
    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $patient_id = null;
    public string $scheduled_at = '';
    public string $form_status = 'scheduled';
    public ?string $reason = null;
    public ?string $notes = null;

    public function updating(string $name): void
    {
        if (in_array($name, ['status', 'when'], true)) {
            $this->resetPage();
        }
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'patient_id', 'reason', 'notes']);
        $this->scheduled_at = now()->addDay()->format('Y-m-d\TH:i');
        $this->form_status = 'scheduled';
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $appt = Appointment::query()->findOrFail($id);
        $this->editingId = $appt->id;
        $this->patient_id = $appt->patient_id;
        $this->scheduled_at = $appt->scheduled_at->format('Y-m-d\TH:i');
        $this->form_status = $appt->status;
        $this->reason = $appt->reason;
        $this->notes = $appt->notes;
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'scheduled_at' => ['required', 'date'],
            'form_status' => ['required', 'in:scheduled,done,cancelled,no_show'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $payload = [
            'patient_id' => $data['patient_id'],
            'scheduled_at' => $data['scheduled_at'],
            'status' => $data['form_status'],
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];

        if ($this->editingId) {
            Appointment::query()->whereKey($this->editingId)->update($payload);
            session()->flash('success', 'تم تحديث الموعد.');
        } else {
            Appointment::create($payload + ['created_by' => auth()->id()]);
            session()->flash('success', 'تم إضافة الموعد.');
        }

        $this->showForm = false;
        $this->reset(['editingId', 'patient_id', 'scheduled_at', 'reason', 'notes']);
    }

    public function markStatus(int $id, string $status): void
    {
        if (! in_array($status, ['scheduled', 'done', 'cancelled', 'no_show'], true)) {
            return;
        }
        Appointment::query()->whereKey($id)->update(['status' => $status]);
    }

    public function delete(int $id): void
    {
        if (! auth()->user()->isDoctor()) {
            session()->flash('error', 'لا تملك صلاحية الحذف.');
            return;
        }
        Appointment::query()->whereKey($id)->delete();
        session()->flash('success', 'تم حذف الموعد.');
    }

    public function with(): array
    {
        $appts = Appointment::query()
            ->with('patient')
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when($this->when === 'today', fn ($q) => $q->whereDate('scheduled_at', today()))
            ->when($this->when === 'upcoming', fn ($q) => $q->where('scheduled_at', '>=', now())->where('status', 'scheduled'))
            ->when($this->when === 'past', fn ($q) => $q->where('scheduled_at', '<', now()))
            ->orderBy('scheduled_at')
            ->paginate(20);

        return [
            'appointments' => $appts,
            'patients' => Patient::query()->orderBy('full_name')->get(['id', 'full_name']),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900">المواعيد</h1>
            <p class="text-sm text-zinc-500 mt-1">جدول المواعيد وحالة كل موعد.</p>
        </div>
        <button wire:click="openCreate" class="btn-primary">+ موعد جديد</button>
    </div>

    {{-- Filters --}}
    <div class="clinic-card p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="flex items-center gap-2 text-sm">
                <span class="text-zinc-500 ml-2">عرض:</span>
                @foreach ([
                    'upcoming' => 'القادمة',
                    'today' => 'اليوم',
                    'past' => 'سابقة',
                    'all' => 'الكل',
                ] as $k => $v)
                    <button wire:click="$set('when', '{{ $k }}')" class="px-3 py-1.5 rounded-lg {{ $when === $k ? 'bg-indigo-600 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">{{ $v }}</button>
                @endforeach
            </div>
            <select wire:model.live="status" class="input-base">
                <option value="all">كل الحالات</option>
                <option value="scheduled">قادم</option>
                <option value="done">تم</option>
                <option value="cancelled">ملغي</option>
                <option value="no_show">لم يحضر</option>
            </select>
        </div>
    </div>

    {{-- Form modal --}}
    @if ($showForm)
        <div class="fixed inset-0 z-40 bg-black/40 flex items-center justify-center px-4" wire:click.self="$set('showForm', false)">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6" wire:click.stop>
                <h2 class="text-lg font-bold mb-4 text-zinc-900">{{ $editingId ? 'تعديل موعد' : 'موعد جديد' }}</h2>
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-zinc-700 mb-1.5">المريض</label>
                        <select wire:model="patient_id" class="input-base">
                            <option value="">اختر مريض...</option>
                            @foreach ($patients as $p)
                                <option value="{{ $p->id }}">{{ $p->full_name }}</option>
                            @endforeach
                        </select>
                        @error('patient_id') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-700 mb-1.5">التاريخ والوقت</label>
                        <input type="datetime-local" wire:model="scheduled_at" class="input-base" />
                        @error('scheduled_at') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-700 mb-1.5">السبب</label>
                        <input type="text" wire:model="reason" class="input-base" placeholder="مثال: متابعة" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-700 mb-1.5">الحالة</label>
                        <select wire:model="form_status" class="input-base">
                            <option value="scheduled">قادم</option>
                            <option value="done">تم</option>
                            <option value="cancelled">ملغي</option>
                            <option value="no_show">لم يحضر</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-700 mb-1.5">ملاحظات</label>
                        <textarea wire:model="notes" rows="3" class="input-base"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-zinc-100">
                        <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">إلغاء</button>
                        <button type="submit" class="btn-primary">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Table --}}
    <div class="clinic-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="clinic-table">
                <thead>
                    <tr>
                        <th>التاريخ والوقت</th>
                        <th>المريض</th>
                        <th>السبب</th>
                        <th>الحالة</th>
                        <th class="text-left">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appt)
                        <tr>
                            <td class="font-medium text-zinc-900">{{ $appt->scheduled_at->format('Y-m-d') }} <span class="text-zinc-400">·</span> {{ $appt->scheduled_at->format('h:i A') }}</td>
                            <td>
                                <a href="{{ route('patients.show', $appt->patient) }}" wire:navigate class="hover:text-indigo-600 flex items-center gap-2">
                                    <span class="avatar-circle size-7 text-xs">{{ $appt->patient?->initials() }}</span>
                                    <span>{{ $appt->patient?->full_name }}</span>
                                </a>
                            </td>
                            <td class="text-zinc-600">{{ $appt->reason ?? '—' }}</td>
                            <td><span class="badge {{ $appt->statusColorClass() }}">{{ $appt->statusLabel() }}</span></td>
                            <td>
                                <div class="flex items-center gap-1 justify-start">
                                    @if ($appt->status === 'scheduled')
                                        <button wire:click="markStatus({{ $appt->id }}, 'done')" class="btn-ghost text-emerald-600" title="تم">✓</button>
                                        <button wire:click="markStatus({{ $appt->id }}, 'cancelled')" class="btn-ghost text-rose-600" title="إلغاء">✕</button>
                                    @endif
                                    <button wire:click="edit({{ $appt->id }})" class="btn-ghost" title="تعديل">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" /></svg>
                                    </button>
                                    @if (auth()->user()->isDoctor())
                                        <button wire:click="delete({{ $appt->id }})" wire:confirm="حذف الموعد؟" class="btn-ghost text-rose-600" title="حذف">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-zinc-400 py-12">لا توجد مواعيد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($appointments->hasPages())
            <div class="px-4 py-3 border-t border-zinc-100">{{ $appointments->links() }}</div>
        @endif
    </div>
</div>
