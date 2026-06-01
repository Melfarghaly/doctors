<?php

use App\Models\Attachment;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new
#[Layout('components.layouts.clinic')]
#[Title('المرفقات')]
class extends Component {
    #[Url(except: 'all')]
    public string $category = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function with(): array
    {
        $attachments = Attachment::query()
            ->with(['case.patient', 'patient'])
            ->when($this->category !== 'all', fn ($q) => $q->where('category', $this->category))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($qq) use ($term) {
                    $qq->where('original_name', 'like', $term)
                       ->orWhere('description', 'like', $term);
                });
            })
            ->latest()
            ->limit(60)
            ->get();

        return ['attachments' => $attachments];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900">المرفقات</h1>
            <p class="text-sm text-zinc-500 mt-1">جميع الصور، الأشعة، والتحاليل والملفات.</p>
        </div>
    </div>

    <div class="clinic-card p-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <input wire:model.live.debounce.300ms="search" placeholder="بحث في اسم الملف أو الوصف..." class="input-base" />
            <div class="flex items-center gap-2 flex-wrap">
                @foreach ([
                    'all' => 'الكل',
                    'image' => 'صور',
                    'xray' => 'أشعة',
                    'lab' => 'تحاليل',
                    'pdf' => 'PDF',
                    'prescription' => 'وصفات',
                    'other' => 'أخرى',
                ] as $k => $v)
                    <button wire:click="$set('category', '{{ $k }}')" class="px-3 py-1.5 rounded-lg text-sm {{ $category === $k ? 'bg-indigo-600 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">{{ $v }}</button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="clinic-card p-5">
        <x-attachment-gallery :attachments="$attachments" />
    </div>
</div>
