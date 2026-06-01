<?php

use App\Models\Appointment;
use App\Models\MedicalCase;
use App\Models\Patient;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new
#[Layout('components.layouts.clinic')]
#[Title('لوحة التحكم')]
class extends Component {
    #[Computed]
    public function totalPatients(): int
    {
        return Patient::query()->count();
    }

    #[Computed]
    public function activeCases(): int
    {
        return MedicalCase::query()->where('status', 'active')->count();
    }

    #[Computed]
    public function todayAppointments(): int
    {
        return Appointment::query()->whereDate('scheduled_at', today())->count();
    }

    #[Computed]
    public function upcomingAppointmentsCount(): int
    {
        return Appointment::query()
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>', now())
            ->count();
    }

    #[Computed]
    public function todayAppointmentsList()
    {
        return Appointment::query()
            ->with('patient')
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function recentCases()
    {
        return MedicalCase::query()
            ->with('patient')
            ->latest('visit_date')
            ->limit(5)
            ->get();
    }

    /**
     * Last 7 days new cases counts (for chart).
     *
     * @return array<int, array{label: string, value: int}>
     */
    #[Computed]
    public function casesLast7Days(): array
    {
        $days = collect(range(6, 0))->map(fn (int $i) => Carbon::today()->subDays($i));

        $rows = MedicalCase::query()
            ->whereBetween('created_at', [Carbon::today()->subDays(6)->startOfDay(), now()])
            ->get()
            ->groupBy(fn ($row) => $row->created_at->toDateString());

        return $days->map(function (Carbon $date) use ($rows) {
            $weekday = match ($date->dayOfWeek) {
                Carbon::SATURDAY => 'السبت',
                Carbon::SUNDAY => 'الأحد',
                Carbon::MONDAY => 'الإثنين',
                Carbon::TUESDAY => 'الثلاثاء',
                Carbon::WEDNESDAY => 'الأربعاء',
                Carbon::THURSDAY => 'الخميس',
                Carbon::FRIDAY => 'الجمعة',
            };

            return [
                'label' => $weekday,
                'value' => isset($rows[$date->toDateString()]) ? $rows[$date->toDateString()]->count() : 0,
            ];
        })->all();
    }

    #[Computed]
    public function newCasesLast7Days(): int
    {
        return MedicalCase::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->count();
    }

    #[Computed]
    public function followupCasesLast7Days(): int
    {
        return MedicalCase::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->where('status', 'active')
            ->count();
    }
}; ?>

<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900">لوحة التحكم</h1>
            <p class="text-sm text-zinc-500 mt-1">مرحباً د. {{ auth()->user()->name }}، إليك ملخص العيادة اليوم.</p>
        </div>
    </div>

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $stats = [
                ['label' => 'إجمالي المرضى', 'value' => $this->totalPatients, 'icon' => 'users', 'tint' => 'from-indigo-50 to-indigo-100', 'fg' => 'text-indigo-600', 'sub' => 'مريض مسجلين'],
                ['label' => 'الحالات النشطة', 'value' => $this->activeCases, 'icon' => 'clipboard', 'tint' => 'from-violet-50 to-violet-100', 'fg' => 'text-violet-600', 'sub' => 'حالة نشطة'],
                ['label' => 'مواعيد اليوم', 'value' => $this->todayAppointments, 'icon' => 'calendar', 'tint' => 'from-amber-50 to-amber-100', 'fg' => 'text-amber-600', 'sub' => 'موعد اليوم'],
                ['label' => 'المواعيد القادمة', 'value' => $this->upcomingAppointmentsCount, 'icon' => 'clock', 'tint' => 'from-rose-50 to-rose-100', 'fg' => 'text-rose-600', 'sub' => 'خلال الأيام القادمة'],
            ];
        @endphp

        @foreach ($stats as $s)
            <div class="rounded-2xl p-5 bg-gradient-to-br {{ $s['tint'] }} border border-white shadow-sm">
                <div class="flex items-start justify-between">
                    <span class="text-xs font-medium text-zinc-600">{{ $s['label'] }}</span>
                    <span class="size-9 rounded-xl bg-white flex items-center justify-center {{ $s['fg'] }}">
                        @switch($s['icon'])
                            @case('users')
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                                @break
                            @case('clipboard')
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" /></svg>
                                @break
                            @case('calendar')
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                @break
                            @case('clock')
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                @break
                        @endswitch
                    </span>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-zinc-900">{{ number_format($s['value']) }}</div>
                <div class="text-xs text-zinc-500 mt-1">{{ $s['sub'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Mid grid: today's appointments + 7-day chart + cases distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Today's appointments --}}
        <div class="clinic-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-zinc-900">المواعيد القادمة</h2>
                <a href="{{ route('appointments.index') }}" wire:navigate class="text-xs text-indigo-600 hover:underline">عرض جميع المواعيد ←</a>
            </div>
            <div class="space-y-3">
                @forelse ($this->todayAppointmentsList as $appt)
                    <div class="flex items-center gap-3">
                        <span class="avatar-circle size-10 text-xs">{{ \Illuminate\Support\Str::of($appt->patient->full_name ?? '?')->limit(2, '') }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-semibold text-zinc-900 truncate">{{ $appt->patient->full_name ?? '—' }}</div>
                            <div class="text-xs text-zinc-500 truncate">{{ $appt->reason ?? 'متابعة عامة' }}</div>
                        </div>
                        <span class="badge bg-zinc-100 text-zinc-600">{{ $appt->scheduled_at->format('h:i A') }}</span>
                    </div>
                @empty
                    <div class="text-sm text-zinc-400 text-center py-6">لا توجد مواعيد اليوم.</div>
                @endforelse
            </div>
        </div>

        {{-- Cases last 7 days --}}
        <div class="clinic-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-zinc-900">الحالات خلال آخر 7 أيام</h2>
                <span class="text-xs text-zinc-400">آخر 7 أيام</span>
            </div>

            @php
                $chart = $this->casesLast7Days;
                $maxV = max(1, max(array_column($chart, 'value')));
                $w = 320; $h = 160; $pad = 20; $n = max(1, count($chart) - 1);
                $points = collect($chart)->map(function ($d, $i) use ($w, $h, $pad, $maxV, $n) {
                    $x = $pad + ($i * ($w - 2 * $pad) / $n);
                    $y = $h - $pad - (($d['value'] / $maxV) * ($h - 2 * $pad));
                    return ['x' => $x, 'y' => $y, 'label' => $d['label'], 'value' => $d['value']];
                });
                $linePath = $points->map(fn ($p, $i) => ($i === 0 ? 'M' : 'L').' '.round($p['x'], 1).' '.round($p['y'], 1))->implode(' ');
                $areaPath = $linePath.' L '.round($points->last()['x'], 1).' '.($h - $pad).' L '.round($points->first()['x'], 1).' '.($h - $pad).' Z';
            @endphp

            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="w-full h-40" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="caseAreaGrad" x1="0" x2="0" y1="0" y2="1">
                        <stop offset="0%" stop-color="#6366f1" stop-opacity="0.25" />
                        <stop offset="100%" stop-color="#6366f1" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <path d="{{ $areaPath }}" fill="url(#caseAreaGrad)" />
                <path d="{{ $linePath }}" fill="none" stroke="#4f46e5" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
                @foreach ($points as $p)
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="3.5" fill="#fff" stroke="#4f46e5" stroke-width="2" />
                @endforeach
            </svg>
            <div class="flex justify-between text-xs text-zinc-500 mt-2 px-2">
                @foreach ($chart as $c)
                    <span>{{ $c['label'] }}</span>
                @endforeach
            </div>
            <div class="grid grid-cols-3 gap-3 mt-4 pt-4 border-t border-zinc-100">
                <div class="text-center">
                    <div class="text-lg font-bold text-zinc-900">{{ $this->activeCases }}</div>
                    <div class="text-xs text-zinc-500 flex items-center gap-1 justify-center">إجمالي الحالات</div>
                </div>
                <div class="text-center">
                    <div class="text-lg font-bold text-zinc-900">{{ $this->newCasesLast7Days }}</div>
                    <div class="text-xs text-zinc-500">حالات جديدة</div>
                </div>
                <div class="text-center">
                    <div class="text-lg font-bold text-zinc-900">{{ $this->followupCasesLast7Days }}</div>
                    <div class="text-xs text-zinc-500">حالات متابعة</div>
                </div>
            </div>
        </div>

        {{-- Distribution donut --}}
        <div class="clinic-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-zinc-900">توزيع الحالات</h2>
            </div>

            @php
                $counts = MedicalCase::query()
                    ->selectRaw('status, count(*) as c')
                    ->groupBy('status')
                    ->pluck('c', 'status');
                $totalC = max(1, (int) $counts->sum());
                $segments = [
                    ['label' => 'حالات نشطة', 'value' => (int) ($counts['active'] ?? 0), 'color' => '#4f46e5'],
                    ['label' => 'حالات منتهية', 'value' => (int) ($counts['closed'] ?? 0), 'color' => '#10b981'],
                ];
                $stroke = 18; $r = 60; $cx = 80; $cy = 80; $C = 2 * M_PI * $r;
                $offset = 0;
            @endphp

            <div class="flex items-center gap-4">
                <svg viewBox="0 0 160 160" class="size-40">
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $r }}" fill="none" stroke="#f1f5f9" stroke-width="{{ $stroke }}" />
                    @foreach ($segments as $seg)
                        @php
                            $portion = $seg['value'] / $totalC;
                            $dash = $portion * $C;
                        @endphp
                        @if ($dash > 0)
                            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $r }}" fill="none"
                                    stroke="{{ $seg['color'] }}" stroke-width="{{ $stroke }}" stroke-linecap="butt"
                                    stroke-dasharray="{{ round($dash, 2) }} {{ round($C, 2) }}"
                                    stroke-dashoffset="{{ round(-$offset, 2) }}"
                                    transform="rotate(-90 {{ $cx }} {{ $cy }})" />
                            @php $offset += $dash; @endphp
                        @endif
                    @endforeach
                    <text x="{{ $cx }}" y="{{ $cy - 4 }}" text-anchor="middle" fill="#0f172a" style="font-size: 24px; font-weight: 800;">{{ $totalC }}</text>
                    <text x="{{ $cx }}" y="{{ $cy + 16 }}" text-anchor="middle" fill="#64748b" style="font-size: 11px;">إجمالي</text>
                </svg>

                <div class="flex-1 space-y-2 text-sm">
                    @foreach ($segments as $seg)
                        @php $pct = round(($seg['value'] / $totalC) * 100); @endphp
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span class="size-2.5 rounded-full" style="background-color: {{ $seg['color'] }}"></span>
                                <span class="text-zinc-700">{{ $seg['label'] }}</span>
                            </div>
                            <span class="font-semibold text-zinc-900">{{ $pct }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom: recent cases + quick notes --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="clinic-card p-0 overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between p-5 border-b border-zinc-100">
                <h2 class="text-base font-bold text-zinc-900">آخر الحالات المضافة</h2>
                <a href="{{ route('cases.index') }}" wire:navigate class="text-xs text-indigo-600 hover:underline">عرض جميع الحالات ←</a>
            </div>
            <div class="overflow-x-auto">
                <table class="clinic-table">
                    <thead>
                        <tr>
                            <th>المريض</th>
                            <th>التشخيص</th>
                            <th>تاريخ الزيارة</th>
                            <th>الحالة</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->recentCases as $case)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="avatar-circle size-8 text-xs">{{ \Illuminate\Support\Str::of($case->patient->full_name ?? '?')->limit(2, '') }}</span>
                                        <span class="font-medium text-zinc-900">{{ $case->patient->full_name ?? '—' }}</span>
                                    </div>
                                </td>
                                <td class="text-zinc-600">{{ $case->diagnosis ?? $case->title ?? '—' }}</td>
                                <td class="text-zinc-600">{{ optional($case->visit_date)->format('Y-m-d') }}</td>
                                <td><span class="badge {{ $case->statusColorClass() }}">{{ $case->statusLabel() }}</span></td>
                                <td>
                                    <a href="{{ route('cases.show', $case) }}" wire:navigate class="text-zinc-400 hover:text-indigo-600">⋯</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-zinc-400 py-10">لا توجد حالات بعد. أضف أول مريض لتبدأ.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="clinic-card p-5">
            <h2 class="text-base font-bold text-zinc-900 mb-4">ملاحظات سريعة</h2>
            <div class="rounded-xl bg-amber-50 border border-amber-100 p-4 text-sm text-amber-900 leading-relaxed">
                لا تنسَ مراجعة نتائج تحاليل المرضى المتابعين بانتظام، وتأكد من تذكير المرضى بمواعيدهم القادمة.
            </div>
            <a href="{{ route('cases.index') }}" wire:navigate class="block mt-4 text-center text-sm text-indigo-600 hover:underline">+ عرض كل الحالات</a>
        </div>
    </div>
</div>
