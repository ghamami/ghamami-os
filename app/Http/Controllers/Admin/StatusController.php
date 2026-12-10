<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StatusRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Status;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatusController extends Controller
{
    public function index(): View
    {
        $statuses = Status::query()->ordered()->withCount('customers')->get();

        return view('admin.statuses.index', ['statuses' => $statuses]);
    }

    public function store(StatusRequest $request): JsonResponse
    {
        $data = $request->validated();

        $status = DB::transaction(function () use ($data) {
            $data['sort_order'] = $data['sort_order'] ?? ((int) Status::max('sort_order') + 1);
            $status = Status::create($data);

            $this->enforceSingleDefault($status);

            return $status;
        });

        return ApiResponse::ok(['id' => $status->id], __('pool.statuses.created'), 201);
    }

    public function update(StatusRequest $request, Status $status): JsonResponse
    {
        $data = $request->validated();

        // همیشه باید یک وضعیت پیش‌فرض بماند (مشتری تازه با آن ساخته می‌شود)
        if ($status->is_default && ! $data['is_default']) {
            return ApiResponse::fail(__('pool.statuses.errors.need_default'), 422);
        }

        DB::transaction(function () use ($status, $data) {
            $data['sort_order'] = $data['sort_order'] ?? $status->sort_order;
            $status->update($data);

            $this->enforceSingleDefault($status);
        });

        return ApiResponse::ok(['id' => $status->id], __('pool.statuses.updated'));
    }

    /** اگر این وضعیت پیش‌فرض شد، بقیه پیش‌فرض نباشند */
    private function enforceSingleDefault(Status $status): void
    {
        if ($status->is_default) {
            Status::query()->where('id', '!=', $status->id)->update(['is_default' => false]);
        }
    }
}
