<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignCustomersRequest;
use App\Http\Requests\Admin\ReleaseCustomersRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\CustomerAssigner;
use Illuminate\Http\JsonResponse;

class CustomerAssignmentController extends Controller
{
    public function assign(AssignCustomersRequest $request, CustomerAssigner $assigner): JsonResponse
    {
        $agent = User::query()->findOrFail($request->integer('agent_id'));
        $count = $assigner->assign($request->validated('ids'), $agent, $request->user());

        return ApiResponse::ok(
            ['changed' => $count],
            __('work.assign.done', ['count' => fa($count), 'agent' => $agent->name])
        );
    }

    public function release(ReleaseCustomersRequest $request, CustomerAssigner $assigner): JsonResponse
    {
        $count = $assigner->release($request->validated('ids'), $request->user());

        return ApiResponse::ok(['changed' => $count], __('work.assign.released', ['count' => fa($count)]));
    }
}
