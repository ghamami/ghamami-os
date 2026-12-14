<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateRequest;
use App\Http\Responses\ApiResponse;
use App\Models\MessageTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MessageTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.templates.index', [
            'templates' => MessageTemplate::query()->orderBy('id')->get(),
        ]);
    }

    public function store(TemplateRequest $request): JsonResponse
    {
        $template = DB::transaction(fn () => $this->save(new MessageTemplate, $request));

        return ApiResponse::ok(['id' => $template->id], __('messaging.templates.created'), 201);
    }

    public function update(TemplateRequest $request, MessageTemplate $template): JsonResponse
    {
        // قالب «لینک سایت» باید همیشه یکی باشد؛ برداشتنش فقط با انتخاب قالب دیگر ممکن است
        if ($template->purpose === MessageTemplate::PURPOSE_SITE_LINK && ! $request->boolean('is_site_link')) {
            return ApiResponse::fail(__('messaging.templates.errors.need_site_link'), 422);
        }

        DB::transaction(fn () => $this->save($template, $request));

        return ApiResponse::ok(['id' => $template->id], __('messaging.templates.updated'));
    }

    private function save(MessageTemplate $template, TemplateRequest $request): MessageTemplate
    {
        $template->fill([
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'provider_pattern_id' => $request->validated('provider_pattern_id'),
            'provider_pattern_args' => $request->validated('provider_pattern_args'),
        ]);

        if ($request->boolean('is_site_link')) {
            // purpose یکتاست: ابتدا از قالب قبلی برداشته می‌شود
            MessageTemplate::query()
                ->where('purpose', MessageTemplate::PURPOSE_SITE_LINK)
                ->when($template->exists, fn ($q) => $q->where('id', '!=', $template->id))
                ->update(['purpose' => null]);

            $template->purpose = MessageTemplate::PURPOSE_SITE_LINK;
        }

        $template->save();

        return $template;
    }
}
