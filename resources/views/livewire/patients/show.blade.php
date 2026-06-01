<?php

use App\Models\Attachment;
use App\Models\Patient;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new
#[Layout('components.layouts.clinic')]
#[Title('ملف المريض')]
class extends Component {
    use WithFileUploads;

    public Patient $patient;
    public string $tab = 'overview';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    #[Validate(['files.*' => 'file|max:10240'])]
    public array $files = [];

    public string $upload_category = 'image';
    public ?string $upload_description = null;

    public function mount(Patient $patient): void
    {
        $this->patient = $patient->load([
            'cases' => fn ($q) => $q->latest('visit_date'),
            'cases.attachments',
            'appointments' => fn ($q) => $q->latest('scheduled_at'),
            'attachments' => fn ($q) => $q->latest(),
        ]);
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function uploadFiles(): void
    {
        $this->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'max:10240'],
            'upload_category' => ['required', 'in:image,xray,lab,prescription,pdf,other'],
            'upload_description' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($this->files as $file) {
            $path = $file->store('attachments/patients/'.$this->patient->id, 'public');

            $this->patient->attachments()->create([
                'category' => $this->upload_category,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'description' => $this->upload_description,
                'uploaded_by' => auth()->id(),
            ]);
        }

        $this->reset(['files', 'upload_description']);
        $this->patient->load('attachments');

        session()->flash('success', 'تم رفع المرفقات بنجاح.');
    }

    public function deleteAttachment(int $attachmentId): void
    {
        if (! auth()->user()->isDoctor()) {
            session()->flash('error', 'لا تملك صلاحية حذف المرفقات.');
            return;
        }

        $attachment = Attachment::query()->findOrFail($attachmentId);

        if ($attachment->patient_id !== $this->patient->id) {
            return;
        }

        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();

        $this->patient->load('attachments');
        session()->flash('success', 'تم حذف المرفق.');
    }
}; ?>

<div class="space-y-6">
    {{-- Header card --}}
    <div class="clinic-card p-5 flex flex-wrap items-start gap-5">
        <span class="avatar-circle size-20 text-2xl">{{ $patient->initials() }}</span>
        <div class="flex-1 min-w-[200px] space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-2xl font-bold text-zinc-900">{{ $patient->full_name }}</h1>
                <span class="badge bg-indigo-50 text-indigo-700">{{ $patient->genderLabel() }}</span>
                @if ($patient->blood_type)
                    <span class="badge bg-rose-50 text-rose-700">فصيلة الدم: {{ $patient->blood_type }}</span>
                @endif
            </div>
            <div class="text-sm text-zinc-500 flex flex-wrap gap-4 pt-1">
                @if ($patient->phone)
                    <span class="flex items-center gap-1.5"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>{{ $patient->phone }}</span>
                @endif
                @if ($patient->age !== null)
                    <span>{{ $patient->ageLabel() }}</span>
                @endif
                @if ($patient->address)
                    <span>{{ $patient->address }}</span>
                @endif
            </div>
        </div>
        <div class="flex gap-2 self-start">
            <a href="{{ route('cases.create', $patient) }}" wire:navigate class="btn-primary">+ حالة جديدة</a>
            <a href="{{ route('patients.edit', $patient) }}" wire:navigate class="btn-secondary">تعديل</a>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex items-center gap-1 border-b border-zinc-200 overflow-x-auto no-scrollbar">
        @php
            $tabs = [
                'overview' => 'نظرة عامة',
                'cases' => 'الحالات ('.$patient->cases->count().')',
                'appointments' => 'المواعيد ('.$patient->appointments->count().')',
                'attachments' => 'المرفقات ('.($patient->attachments->count() + $patient->cases->sum(fn ($c) => $c->attachments->count())).')',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <button wire:click="setTab('{{ $key }}')" class="px-4 py-2.5 text-sm font-semibold transition-colors {{ $tab === $key ? 'text-indigo-600 border-b-2 border-indigo-600' : 'text-zinc-500 hover:text-zinc-700' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Tab content --}}
    @if ($tab === 'overview')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-3">المعلومات الشخصية</h2>
                <dl class="grid grid-cols-2 gap-y-3 gap-x-4 text-sm">
                    <dt class="text-zinc-500">الاسم</dt><dd class="font-medium text-zinc-900">{{ $patient->full_name }}</dd>
                    <dt class="text-zinc-500">الهاتف</dt><dd class="font-medium text-zinc-900" dir="ltr">{{ $patient->phone ?? '—' }}</dd>
                    <dt class="text-zinc-500">العمر</dt><dd class="font-medium text-zinc-900">{{ $patient->ageLabel() }}</dd>
                    <dt class="text-zinc-500">النوع</dt><dd class="font-medium text-zinc-900">{{ $patient->genderLabel() }}</dd>
                    <dt class="text-zinc-500">الرقم القومي</dt><dd class="font-medium text-zinc-900" dir="ltr">{{ $patient->national_id ?? '—' }}</dd>
                    <dt class="text-zinc-500">العنوان</dt><dd class="font-medium text-zinc-900">{{ $patient->address ?? '—' }}</dd>
                    <dt class="text-zinc-500">فصيلة الدم</dt><dd class="font-medium text-zinc-900">{{ $patient->blood_type ?? '—' }}</dd>
                </dl>
            </div>

            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-3">السجل الصحي</h2>
                <div class="space-y-3 text-sm">
                    <div>
                        <div class="text-zinc-500 mb-1">الحساسيات</div>
                        <div class="text-zinc-800 leading-relaxed">{{ $patient->allergies ?: 'لا يوجد' }}</div>
                    </div>
                    <div>
                        <div class="text-zinc-500 mb-1">الأمراض المزمنة</div>
                        <div class="text-zinc-800 leading-relaxed">{{ $patient->chronic_diseases ?: 'لا يوجد' }}</div>
                    </div>
                    <div>
                        <div class="text-zinc-500 mb-1">ملاحظات عامة</div>
                        <div class="text-zinc-800 leading-relaxed">{{ $patient->notes ?: '—' }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($tab === 'cases')
        <div class="clinic-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-zinc-900">سجل الحالات (Timeline)</h2>
                <a href="{{ route('cases.create', $patient) }}" wire:navigate class="btn-primary">+ حالة جديدة</a>
            </div>

            @if ($patient->cases->isEmpty())
                <div class="text-center text-zinc-400 py-12">لا توجد حالات بعد لهذا المريض.</div>
            @else
                <ol class="relative border-r-2 border-zinc-100 mr-3 space-y-5 pr-6">
                    @foreach ($patient->cases as $case)
                        <li class="relative">
                            <span class="absolute -right-[34px] top-2 size-4 rounded-full bg-white ring-4 ring-indigo-100 border-2 border-indigo-600"></span>
                            <div class="rounded-xl border border-zinc-100 hover:border-indigo-200 p-4 transition-colors">
                                <div class="flex items-center justify-between gap-3 flex-wrap">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs text-zinc-500">{{ optional($case->visit_date)->format('Y-m-d') }}</span>
                                        <span class="badge {{ $case->statusColorClass() }}">{{ $case->statusLabel() }}</span>
                                    </div>
                                    <a href="{{ route('cases.show', $case) }}" wire:navigate class="text-xs text-indigo-600 hover:underline">عرض الحالة ←</a>
                                </div>
                                <div class="font-semibold text-zinc-900 mt-2">{{ $case->title ?? $case->diagnosis ?? 'حالة طبية' }}</div>
                                @if ($case->symptoms)
                                    <div class="text-sm text-zinc-600 mt-1 line-clamp-2">{{ $case->symptoms }}</div>
                                @endif
                                @if ($case->attachments->count())
                                    <div class="text-xs text-zinc-500 mt-2">📎 {{ $case->attachments->count() }} مرفق</div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endif

    @if ($tab === 'appointments')
        <div class="clinic-card overflow-hidden">
            <table class="clinic-table">
                <thead><tr><th>التاريخ</th><th>السبب</th><th>الحالة</th></tr></thead>
                <tbody>
                @forelse ($patient->appointments as $appt)
                    <tr>
                        <td>{{ $appt->scheduled_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $appt->reason ?? '—' }}</td>
                        <td><span class="badge {{ $appt->statusColorClass() }}">{{ $appt->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-zinc-400 py-10">لا توجد مواعيد.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'attachments')
        <div class="space-y-5">
            @if (session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">{{ session('error') }}</div>
            @endif

            {{-- Upload form --}}
            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-4">رفع مرفق جديد</h2>
                <form wire:submit="uploadFiles" class="rounded-xl border border-dashed border-zinc-300 bg-zinc-50 p-4 space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-zinc-600 mb-1">نوع الملف</label>
                            <select wire:model="upload_category" class="input-base">
                                <option value="image">صورة</option>
                                <option value="xray">أشعة</option>
                                <option value="lab">تحاليل</option>
                                <option value="prescription">وصفة طبية</option>
                                <option value="pdf">PDF</option>
                                <option value="other">أخرى</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-zinc-600 mb-1">وصف (اختياري)</label>
                            <input type="text" wire:model="upload_description" class="input-base" placeholder="وصف المرفق..." />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-600 mb-1">الملفات (حتى 10 ميجابايت لكل ملف)</label>
                        <input type="file" wire:model="files" multiple class="input-base file:ml-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-indigo-700 file:font-semibold cursor-pointer" />
                        @error('files.*') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        <div wire:loading wire:target="files" class="text-xs text-indigo-600 mt-1">جاري الرفع...</div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="uploadFiles">رفع المرفقات</button>
                    </div>
                </form>
            </div>

            {{-- Patient direct attachments --}}
            @if ($patient->attachments->isNotEmpty())
                <div class="clinic-card p-5">
                    <h2 class="font-bold text-zinc-900 mb-4">مرفقات المريض المباشرة ({{ $patient->attachments->count() }})</h2>
                    <x-attachment-gallery :attachments="$patient->attachments" />

                    @if (auth()->user()->isDoctor())
                        <div class="mt-4 pt-4 border-t border-zinc-100">
                            <details>
                                <summary class="text-xs text-zinc-500 cursor-pointer hover:text-rose-600">إدارة المرفقات (حذف)</summary>
                                <div class="mt-2 space-y-1 max-h-60 overflow-y-auto">
                                    @foreach ($patient->attachments as $att)
                                        <div class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-zinc-50 text-sm">
                                            <span class="truncate">{{ $att->original_name }}</span>
                                            <button wire:click="deleteAttachment({{ $att->id }})" wire:confirm="حذف الملف؟" class="text-rose-600 hover:underline text-xs">حذف</button>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Case attachments --}}
            @php $caseAttachments = $patient->cases->flatMap->attachments; @endphp
            @if ($caseAttachments->isNotEmpty())
                <div class="clinic-card p-5">
                    <h2 class="font-bold text-zinc-900 mb-4">مرفقات الحالات الطبية ({{ $caseAttachments->count() }})</h2>
                    <x-attachment-gallery :attachments="$caseAttachments" />
                </div>
            @endif

            @if ($patient->attachments->isEmpty() && $caseAttachments->isEmpty())
                <div class="clinic-card p-5 text-center text-zinc-400 py-10">لا توجد مرفقات بعد لهذا المريض.</div>
            @endif
        </div>
    @endif
</div>
