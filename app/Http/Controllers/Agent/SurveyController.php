<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SurveyController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $surveys = Survey::query()
            ->active()
            ->with('questions')
            ->withCount('responses')
            ->orderByDesc('id')
            ->get();

        $myCustomers = Customer::query()
            ->where('assigned_to', $user->id)
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'first_name', 'last_name', 'phone', 'accounting_ref']);

        $recentResponses = SurveyResponse::query()
            ->with(['survey:id,title', 'customer:id,first_name,last_name'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('agent.surveys.index', [
            'surveys' => $surveys,
            'customers' => $myCustomers,
            'recentResponses' => $recentResponses,
            'storeUrl' => route('agent.surveys.respond'),
        ]);
    }

    public function respond(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'survey_id' => ['required', 'integer', 'exists:surveys,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'answers' => ['required', 'array', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $survey = Survey::query()->active()->with('questions')->findOrFail((int) $validated['survey_id']);
        $customer = Customer::query()->findOrFail((int) $validated['customer_id']);

        $cleanAnswers = [];
        foreach ($survey->questions as $q) {
            $val = $validated['answers'][$q->id] ?? $validated['answers'][(string) $q->id] ?? null;
            if ($val !== null && trim((string) $val) !== '') {
                $cleanAnswers[(string) $q->id] = trim((string) $val);
            }
        }

        if ($cleanAnswers === []) {
            return ApiResponse::fail('حداقل به یک سوال نظرسنجی پاسخ دهید.', 422);
        }

        $response = SurveyResponse::create([
            'survey_id' => $survey->id,
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'answers' => $cleanAnswers,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
        ]);

        return ApiResponse::ok([
            'id' => $response->id,
        ], 'پاسخ نظرسنجی با موفقیت ثبت شد.', 201);
    }
}
