<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics): View
    {
        $preset = (string) $request->input('period', 'this_month');
        if (! in_array($preset, ['week', 'this_month', 'last_month'], true)) {
            $preset = 'this_month';
        }

        $period = $analytics->period($preset);
        $board = $analytics->leaderboard($period['start'], $period['end']);

        $me = $request->user();
        $myRow = $board->firstWhere('agent_id', $me->id);
        $above = ($myRow && $myRow['rank'] > 1)
            ? $board->firstWhere('rank', $myRow['rank'] - 1)
            : null;

        return view('agent.leaderboard.index', [
            'period' => $period,
            'board' => $board,
            'podium' => $board->take(3),
            'me' => $me,
            'myRow' => $myRow,
            'salesToNext' => $above ? max(0, $above['sales'] - $myRow['sales'] + 1) : 0,
        ]);
    }
}
