{{-- ملخص العضو: تقييم + خبرة + معارض + التزام. المتغير: $m (User مع avg_rating وغيرها) --}}
@php $stars = $m->avg_rating !== null ? str_repeat('★', (int) round($m->avg_rating)) . str_repeat('☆', 5 - (int) round($m->avg_rating)) : null; @endphp
<div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
    @if($stars)
        <span class="font-bold text-amber-600" title="متوسط تقييم المشرفين لفعالياتنا">{{ $stars }} {{ number_format($m->avg_rating, 1) }}<span class="text-slate-500 font-normal"> ({{ $m->ratings_count }} فعالية)</span></span>
    @else
        <span class="text-slate-400">بدون تقييم بعد</span>
    @endif
    <span>{{ $m->experience_years }} سنة خبرة</span>
    <span>{{ $m->total_exhibitions }} معرض</span>
    @if($m->attendance_rate !== null)
        <span class="{{ $m->attendance_rate >= 90 ? 'text-green-700' : ($m->attendance_rate >= 70 ? 'text-yellow-700' : 'text-red-700') }}">الالتزام {{ $m->attendance_rate }}%</span>
    @endif
</div>
