<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberFilterRequest;
use App\Models\Shift;
use App\Models\User;
use App\Services\MemberDirectory;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public const FILTER_KEYS = ['q', 'min_rating', 'min_years', 'min_exhibitions', 'exhibition', 'skill', 'city', 'role', 'sort', 'show'];

    public function index(MemberFilterRequest $request, MemberDirectory $directory)
    {
        $filters = $request->only(self::FILTER_KEYS);
        $filters['show'] = 'all'; // الدليل العام يعرض الجميع

        return view('members.index', [
            'members' => $directory->search($filters),
            'filters' => $request->only(self::FILTER_KEYS),
        ]);
    }

    public function show(Request $request, User $user)
    {
        $user->load(['experiences', 'ratingsReceived.event', 'ratingsReceived.rater',
            'memberships' => fn ($q) => $q->where('status', 'accepted')->with('event')]);

        $stats = [
            'attended' => $user->shifts()->whereIn('attendance_status', ['present', 'late'])->count(),
            'late'     => $user->shifts()->where('attendance_status', 'late')->count(),
            'absent'   => $user->shifts()->where(fn ($query) => $query->where('attendance_status', 'absent')
                ->orWhere(fn ($pending) => $pending->where('attendance_status', 'scheduled')->whereNull('check_in_at')->where('ends_at', '<=', now())))
                ->count(),
            'excused'  => $user->shifts()->where('attendance_status', 'excused')->count(),
        ];
        $total = $stats['attended'] + $stats['absent'];
        $stats['rate'] = $total > 0 ? (int) round($stats['attended'] / $total * 100) : null;

        return view('members.show', [
            'member'       => $user,
            'stats'        => $stats,
            'avg'          => $user->ratingsReceived->count() ? round($user->ratingsReceived->avg('score'), 1) : null,
            'canSeeFullId' => $request->user()->hasRole('admin'),
        ]);
    }
}
