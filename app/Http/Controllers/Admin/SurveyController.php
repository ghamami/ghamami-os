<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveyResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SurveyController extends Controller
{
    public function index(Request $request): View
    {
        $selectedSurveyId = $request->integer('survey_id');

        $surveys = Survey::query()
            ->with(['questions', 'creator:id,name'])
            ->withCount('responses')
            ->orderByDesc('id')
            ->get();

        $activeSurvey = $selectedSurveyId
            ? $surveys->firstWhere('id', $selectedSurveyId)
            : $surveys->first();

        $responses = $activeSurvey
            ? SurveyResponse::query()
                ->with(['customer:id,first_name,last_name,phone', 'user:id,name'])
                ->where('survey_id', $activeSurvey->id)
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
            : null;

        // محاسبه‌ی میانگین امتیاز یا توزیع پاسخ‌ها برای هر سوال
        $questionStats = [];
        if ($activeSurvey) {
            $allResponses = SurveyResponse::query()->where('survey_id', $activeSurvey->id)->get(['answers']);
            foreach ($activeSurvey->questions as $q) {
                $scores = [];
                $counts = [];
                foreach ($allResponses as $r) {
                    $ans = ($r->answers ?? [])[(string) $q->id] ?? null;
                    if ($ans === null || $ans === '') {
                        continue;
                    }
                    $counts[(string) $ans] = ($counts[(string) $ans] ?? 0) + 1;
                    if (is_numeric($ans)) {
                        $scores[] = (float) $ans;
                    }
                }
                $questionStats[$q->id] = [
                    'total_answers' => array_sum($counts),
                    'avg_score' => $scores !== [] ? round(array_sum($scores) / count($scores), 1) : null,
                    'breakdown' => $counts,
                ];
            }
        }

        return view('admin.surveys.index', [
            'surveys' => $surveys,
            'activeSurvey' => $activeSurvey,
            'responses' => $responses,
            'questionStats' => $questionStats,
            'storeUrl' => route('admin.surveys.store'),
            'toggleUrlTemplate' => route('admin.surveys.toggle', '__ID__'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'questions' => ['required', 'array', 'min:1', 'max:20'],
            'questions.*.question' => ['required', 'string', 'max:500'],
            'questions.*.type' => ['required', 'in:score,choice,text'],
            'questions.*.options' => ['nullable', 'string', 'max:1000'],
        ]);

        $survey = DB::transaction(function () use ($data, $request) {
            $survey = Survey::create([
                'title' => trim($data['title']),
                'description' => isset($data['description']) && trim($data['description']) !== ''
                    ? trim($data['description'])
                    : null,
                'is_active' => $request->boolean('is_active', true),
                'created_by' => $request->user()->id,
            ]);

            foreach (array_values($data['questions']) as $idx => $qData) {
                $opts = null;
                if ($qData['type'] === SurveyQuestion::TYPE_CHOICE && ! empty($qData['options'])) {
                    $split = preg_split('/[,،\n]+/u', (string) $qData['options']) ?: [];
                    $opts = array_values(array_filter(array_map('trim', $split), fn ($x) => $x !== ''));
                }

                SurveyQuestion::create([
                    'survey_id' => $survey->id,
                    'question' => trim($qData['question']),
                    'type' => $qData['type'],
                    'options' => $opts,
                    'sort_order' => $idx + 1,
                ]);
            }

            return $survey;
        });

        return ApiResponse::ok(['id' => $survey->id], 'نظرسنجی جدید با موفقیت ساخته شد.', 201);
    }

    public function toggle(Survey $survey): JsonResponse
    {
        $survey->update(['is_active' => ! $survey->is_active]);

        return ApiResponse::ok([
            'id' => $survey->id,
            'is_active' => $survey->is_active,
        ], 'وضعیت نظرسنجی تغییر کرد.');
    }
}
