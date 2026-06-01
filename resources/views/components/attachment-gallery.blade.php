@props(['attachments'])

@php
    $items = collect($attachments)->map(function ($att) {
        return [
            'id' => $att->id,
            'name' => $att->original_name,
            'category' => $att->category,
            'category_label' => $att->categoryLabel(),
            'mime' => $att->mime_type,
            'is_image' => $att->isImage(),
            'is_pdf' => $att->isPdf(),
            'size' => $att->humanSize(),
            'preview_url' => route('attachments.preview', $att),
            'download_url' => route('attachments.download', $att),
            'description' => $att->description,
            'uploaded_at' => optional($att->created_at)->format('Y-m-d'),
        ];
    })->values();
@endphp

<div x-data="{
    items: @js($items),
    open: false,
    index: 0,
    rotate: 0,
    zoom: 1,
    show(i) { this.index = i; this.open = true; this.rotate = 0; this.zoom = 1; document.body.style.overflow='hidden'; },
    close() { this.open = false; document.body.style.overflow=''; },
    next() { if (this.items.length === 0) return; this.index = (this.index + 1) % this.items.length; this.rotate = 0; this.zoom = 1; },
    prev() { if (this.items.length === 0) return; this.index = (this.index - 1 + this.items.length) % this.items.length; this.rotate = 0; this.zoom = 1; },
    get current() { return this.items[this.index] || {}; },
}" @keydown.escape.window="open && close()" @keydown.arrow-left.window="open && next()" @keydown.arrow-right.window="open && prev()">

    @if (count($items) === 0)
        <div class="text-center text-zinc-400 py-10">لا توجد مرفقات.</div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach ($items as $i => $item)
                <button type="button" @click="show({{ $i }})" class="text-right group">
                    <div class="aspect-square rounded-xl border border-zinc-100 bg-zinc-50 overflow-hidden flex items-center justify-center relative">
                        @if ($item['is_image'])
                            <img src="{{ $item['preview_url'] }}" alt="{{ $item['name'] }}" class="object-cover size-full group-hover:scale-105 transition-transform" loading="lazy" />
                        @elseif ($item['is_pdf'])
                            <div class="flex flex-col items-center text-rose-600">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-12"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                <span class="text-xs font-bold mt-1">PDF</span>
                            </div>
                        @else
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-12 text-zinc-400"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                        @endif
                        <span class="absolute top-2 right-2 badge bg-white/90 text-zinc-700 shadow-sm">{{ $item['category_label'] }}</span>
                    </div>
                    <div class="mt-2 text-sm font-semibold text-zinc-900 truncate">{{ $item['name'] }}</div>
                    <div class="text-xs text-zinc-400">{{ $item['size'] }} · {{ $item['uploaded_at'] }}</div>
                </button>
            @endforeach
        </div>
    @endif

    {{-- Lightbox / viewer --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-black/85 flex flex-col" @click.self="close()">

        {{-- Toolbar --}}
        <div class="flex items-center justify-between px-4 py-3 bg-black/30 text-white">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="close()" class="size-9 rounded-lg hover:bg-white/10 flex items-center justify-center" title="إغلاق">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
                <div class="min-w-0">
                    <div class="text-sm font-semibold truncate" x-text="current.name"></div>
                    <div class="text-xs text-white/60" x-text="current.category_label + ' · ' + current.size"></div>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <template x-if="current.is_image">
                    <div class="flex items-center gap-1">
                        <button @click="zoom = Math.max(0.25, zoom - 0.25)" class="size-9 rounded-lg hover:bg-white/10 flex items-center justify-center" title="تصغير">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197M16.5 10.5h-9M4.5 10.5a6 6 0 1 0 12 0 6 6 0 0 0-12 0Z" /></svg>
                        </button>
                        <span class="text-xs px-2" x-text="Math.round(zoom*100)+'%'"></span>
                        <button @click="zoom = Math.min(4, zoom + 0.25)" class="size-9 rounded-lg hover:bg-white/10 flex items-center justify-center" title="تكبير">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197M10.5 7.5v6m3-3h-6m9 0a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" /></svg>
                        </button>
                        <button @click="rotate = (rotate + 90) % 360" class="size-9 rounded-lg hover:bg-white/10 flex items-center justify-center" title="تدوير">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12 22 9.75M19.5 12l-2.5-2.25M4.5 12c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12 2 14.25M4.5 12l2.5 2.25" /></svg>
                        </button>
                    </div>
                </template>
                <a :href="current.download_url" target="_blank" class="size-9 rounded-lg hover:bg-white/10 flex items-center justify-center" title="تحميل">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                </a>
                <a :href="current.preview_url" target="_blank" class="size-9 rounded-lg hover:bg-white/10 flex items-center justify-center" title="فتح في تبويب جديد">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                </a>
            </div>
        </div>

        {{-- Body --}}
        <div class="flex-1 relative flex items-center justify-center overflow-auto">
            <button @click.stop="prev()" class="absolute right-4 top-1/2 -translate-y-1/2 size-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur z-10" title="السابق">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
            </button>
            <button @click.stop="next()" class="absolute left-4 top-1/2 -translate-y-1/2 size-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur z-10" title="التالي">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
            </button>

            <template x-if="current.is_image">
                <img :src="current.preview_url" :alt="current.name" class="max-w-full max-h-[80vh] transition-transform" :style="`transform: rotate(${rotate}deg) scale(${zoom});`" />
            </template>

            <template x-if="current.is_pdf">
                <iframe :src="current.preview_url + '#toolbar=1&navpanes=0&view=FitH'" class="w-full h-[85vh] bg-white rounded-lg shadow-xl mx-4"></iframe>
            </template>

            <template x-if="!current.is_image && !current.is_pdf">
                <div class="text-center text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-20 mx-auto"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    <p class="mt-3" x-text="current.name"></p>
                    <p class="text-sm text-white/60">المعاينة غير متاحة لهذا النوع من الملفات</p>
                    <a :href="current.download_url" class="btn-primary inline-flex mt-4">تحميل الملف</a>
                </div>
            </template>
        </div>

        {{-- Description --}}
        <div class="px-4 py-3 bg-black/30 text-white text-xs text-center">
            <span x-text="(index + 1) + ' / ' + items.length"></span>
            <template x-if="current.description">
                <span class="block mt-1 text-white/70" x-text="current.description"></span>
            </template>
        </div>
    </div>
</div>
