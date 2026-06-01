<?php

use App\Models\Attachment;
use App\Models\MedicalCase;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new
#[Layout('components.layouts.clinic')]
#[Title('تفاصيل الحالة')]
class extends Component {
    use WithFileUploads;

    public MedicalCase $case;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    #[Validate(['files.*' => 'file|max:10240'])]
    public array $files = [];

    public string $upload_category = 'image';
    public ?string $upload_description = null;

    public function mount(MedicalCase $case): void
    {
        $this->case = $case->load(['patient', 'attachments.uploader']);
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
            $path = $file->store('attachments/cases/'.$this->case->id, 'public');

            $this->case->attachments()->create([
                'patient_id' => $this->case->patient_id,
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
        $this->case->load('attachments.uploader');

        session()->flash('success', 'تم رفع المرفقات بنجاح.');
    }

    public function deleteAttachment(int $attachmentId): void
    {
        if (! auth()->user()->isDoctor()) {
            session()->flash('error', 'لا تملك صلاحية حذف المرفقات.');
            return;
        }

        $attachment = Attachment::query()->findOrFail($attachmentId);

        if ($attachment->medical_case_id !== $this->case->id) {
            return;
        }

        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();

        $this->case->load('attachments.uploader');
        session()->flash('success', 'تم حذف المرفق.');
    }

    public function deleteCase(): void
    {
        if (! auth()->user()->isDoctor()) {
            session()->flash('error', 'لا تملك صلاحية الحذف.');
            return;
        }

        $patient = $this->case->patient;
        $this->case->delete();

        $this->redirectRoute('patients.show', ['patient' => $patient->id], navigate: true);
    }
}; ?>

<div class="space-y-6">
    {{-- Header --}}
    <div class="clinic-card p-5 flex flex-wrap items-start gap-4">
        <div class="flex-1 min-w-[200px]">
            <div class="flex items-center gap-2 flex-wrap text-sm text-zinc-500">
                <a href="{{ route('patients.show', $case->patient) }}" wire:navigate class="hover:text-indigo-600">{{ $case->patient->full_name }}</a>
                <span>›</span>
                <span>تاريخ {{ optional($case->visit_date)->format('Y-m-d') }}</span>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 mt-1">{{ $case->title ?? $case->diagnosis ?? 'حالة طبية' }}</h1>
            <span class="badge {{ $case->statusColorClass() }} mt-2">{{ $case->statusLabel() }}</span>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('cases.edit', $case) }}" wire:navigate class="btn-secondary">تعديل</a>
            @if (auth()->user()->isDoctor())
                <button wire:click="deleteCase" wire:confirm="حذف الحالة وكل مرفقاتها؟" class="btn-danger">حذف</button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-3">تفاصيل الحالة</h2>
                <dl class="space-y-3 text-sm">
                    <div><dt class="text-zinc-500 mb-1">الأعراض</dt><dd class="text-zinc-800 leading-relaxed whitespace-pre-line">{{ $case->symptoms ?: '—' }}</dd></div>
                    <div><dt class="text-zinc-500 mb-1">التشخيص</dt><dd class="text-zinc-800 leading-relaxed whitespace-pre-line">{{ $case->diagnosis ?: '—' }}</dd></div>
                    <div><dt class="text-zinc-500 mb-1">الخطة العلاجية</dt><dd class="text-zinc-800 leading-relaxed whitespace-pre-line">{{ $case->treatment_plan ?: '—' }}</dd></div>
                    <div><dt class="text-zinc-500 mb-1">الوصفة</dt><dd class="text-zinc-800 leading-relaxed whitespace-pre-line">{{ $case->prescription ?: '—' }}</dd></div>
                    <div><dt class="text-zinc-500 mb-1">ملاحظات الطبيب</dt><dd class="text-zinc-800 leading-relaxed whitespace-pre-line">{{ $case->doctor_notes ?: '—' }}</dd></div>
                </dl>
            </div>

            <div class="clinic-card p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-zinc-900">المرفقات ({{ $case->attachments->count() }})</h2>
                </div>

                {{-- Upload form --}}
                <form wire:submit="uploadFiles" class="rounded-xl border border-dashed border-zinc-300 bg-zinc-50 p-4 space-y-3 mb-5">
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
                            <input type="text" wire:model="upload_description" class="input-base" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-600 mb-1">الملفات (حتى 10 ميجابايت لكل ملف)</label>
                        <input type="file" wire:model="files" multiple class="input-base file:ml-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-indigo-700 file:font-semibold cursor-pointer" />
                        @error('files.*') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror

                        <div wire:loading wire:target="files" class="text-xs text-indigo-600 mt-1">جاري الرفع...</div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">رفع المرفقات</button>
                    </div>
                </form>

                <x-attachment-gallery :attachments="$case->attachments" />

                @if (auth()->user()->isDoctor() && $case->attachments->isNotEmpty())
                    <div class="mt-4 pt-4 border-t border-zinc-100">
                        <details>
                            <summary class="text-xs text-zinc-500 cursor-pointer hover:text-rose-600">إدارة المرفقات (حذف)</summary>
                            <div class="mt-2 space-y-1 max-h-60 overflow-y-auto">
                                @foreach ($case->attachments as $att)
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
        </div>

        <div class="space-y-4">
            <div class="clinic-card p-5">
                <h2 class="font-bold text-zinc-900 mb-3">معلومات سريعة</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-zinc-500">المريض</dt><dd class="font-semibold">{{ $case->patient->full_name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">تاريخ الزيارة</dt><dd>{{ optional($case->visit_date)->format('Y-m-d') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">الحالة</dt><dd><span class="badge {{ $case->statusColorClass() }}">{{ $case->statusLabel() }}</span></dd></div>
                    @if ($case->cost)
                        <div class="flex justify-between"><dt class="text-zinc-500">التكلفة</dt><dd class="font-semibold">{{ number_format((float) $case->cost, 2) }}</dd></div>
                    @endif
                    @if ($case->creator)
                        <div class="flex justify-between"><dt class="text-zinc-500">أضيفت بواسطة</dt><dd>{{ $case->creator->name }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-zinc-500">آخر تحديث</dt><dd>{{ $case->updated_at->format('Y-m-d H:i') }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</div>
