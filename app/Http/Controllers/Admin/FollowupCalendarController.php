<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Followup;
use App\Models\User;
use App\Support\CustomerRow;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Morilog\Jalali\Jalalian;

/** تقویم مدیریتی پیگیری‌ها: نمایش پیگیری‌های تیم بر اساس روز شمسی و کارشناس. */
class FollowupCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $now = now();
        $jNow = Jalalian::fromCarbon($now);

        $jYear = (int) $request->input('jy', $jNow->getYear());
        $jMonth = (int) $request->input('jm', $jNow->getMonth());
        if ($jMonth < 1 || $jMonth > 12) {
            $jMonth = $jNow->getMonth();
        }
        if ($jYear < 1390 || $jYear > 1450) {
            $jYear = $jNow->getYear();
        }

        $agentFilter = (string) $request->input('agent', '');
        $stateFilter = (string) $request->input('state', '');
        $selectedDateStr = (string) $request->input('date', '');

        $firstDay = new Jalalian($jYear, $jMonth, 1, 0, 0, 0);
        $daysInMonth = $firstDay->getMonthDays();
        $monthStart = $firstDay->toCarbon()->startOfDay();
        $monthEnd = (new Jalalian($jYear, $jMonth, $daysInMonth, 23, 59, 59))->toCarbon()->endOfDay();

        // در تقویم شمسی ایران شنبه = 0 ... جمعه = 6
        $startWeekday = ($firstDay->getDayOfWeek() + 1) % 7;

        $baseQuery = Followup::query()
            ->with(['customer:id,first_name,last_name,phone', 'user:id,name'])
            ->whereNull('done_at')
            ->when(ctype_digit($agentFilter), fn (Builder $q) => $q->where('user_id', (int) $agentFilter));

        $monthFollowups = (clone $baseQuery)
            ->whereBetween('due_at', [$monthStart, $monthEnd])
            ->orderBy('due_at')
            ->get();

        $byDate = [];
        foreach ($monthFollowups as $f) {
            $dKey = $f->due_at->toDateString();
            $st = CustomerRow::state($f->due_at) ?? 'upcoming';
            if (! isset($byDate[$dKey])) {
                $byDate[$dKey] = ['total' => 0, 'overdue' => 0, 'today' => 0, 'upcoming' => 0, 'items' => []];
            }
            $byDate[$dKey]['total']++;
            $byDate[$dKey][$st]++;
            $byDate[$dKey]['items'][] = $f;
        }

        $calendarDays = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $jDate = new Jalalian($jYear, $jMonth, $day, 0, 0, 0);
            $gDate = $jDate->toCarbon()->toDateString();
            $dayStats = $byDate[$gDate] ?? ['total' => 0, 'overdue' => 0, 'today' => 0, 'upcoming' => 0];

            $calendarDays[] = [
                'day' => $day,
                'fa_day' => fa($day),
                'date' => $gDate,
                'fa_full' => jdate_fa($gDate, 'l j F Y'),
                'is_today' => $gDate === $now->toDateString(),
                'total' => $dayStats['total'],
                'overdue' => $dayStats['overdue'],
                'today' => $dayStats['today'],
                'upcoming' => $dayStats['upcoming'],
            ];
        }

        // لیست جزئیات پیگیری‌های روز انتخاب‌شده (یا همه‌ی پیگیری‌های باز ماه اگر روزی انتخاب نشده)
        $detailQuery = (clone $baseQuery);
        if ($selectedDateStr !== '') {
            try {
                $selCarbon = Carbon::parse($selectedDateStr);
                $detailQuery->whereBetween('due_at', [$selCarbon->copy()->startOfDay(), $selCarbon->copy()->endOfDay()]);
            } catch (\Throwable) {
                $selectedDateStr = '';
            }
        } else {
            $detailQuery->whereBetween('due_at', [$monthStart, $monthEnd]);
        }

        $detailItems = $detailQuery->orderBy('due_at')->limit(150)->get()->filter(function (Followup $f) use ($stateFilter) {
            if ($stateFilter === '') {
                return true;
            }

            return (CustomerRow::state($f->due_at) ?? 'upcoming') === $stateFilter;
        })->values();

        // محاسبه‌ی ماه قبل و ماه بعد
        $prevJ = $jMonth === 1 ? [$jYear - 1, 12] : [$jYear, $jMonth - 1];
        $nextJ = $jMonth === 12 ? [$jYear + 1, 1] : [$jYear, $jMonth + 1];

        return view('admin.followups.calendar', [
            'jYear' => $jYear,
            'jMonth' => $jMonth,
            'monthTitle' => $firstDay->format('F Y'),
            'startWeekday' => $startWeekday,
            'calendarDays' => $calendarDays,
            'detailItems' => $detailItems,
            'selectedDate' => $selectedDateStr,
            'selectedDateLabel' => $selectedDateStr !== '' ? jdate_fa($selectedDateStr, 'l j F Y') : $firstDay->format('F Y'),
            'agents' => User::query()->agents()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'agent' => $agentFilter,
                'state' => $stateFilter,
            ],
            'prevUrl' => route('admin.followups', array_filter([
                'jy' => $prevJ[0], 'jm' => $prevJ[1], 'agent' => $agentFilter ?: null, 'state' => $stateFilter ?: null,
            ])),
            'nextUrl' => route('admin.followups', array_filter([
                'jy' => $nextJ[0], 'jm' => $nextJ[1], 'agent' => $agentFilter ?: null, 'state' => $stateFilter ?: null,
            ])),
            'todayUrl' => route('admin.followups', array_filter([
                'agent' => $agentFilter ?: null, 'state' => $stateFilter ?: null,
            ])),
            'summary' => [
                'month_open' => $monthFollowups->count(),
                'overdue' => (clone $baseQuery)->where('due_at', '<', now())->count(),
                'today' => (clone $baseQuery)->whereBetween('due_at', [now()->copy()->startOfDay(), now()->copy()->endOfDay()])->count(),
            ],
        ]);
    }
}
