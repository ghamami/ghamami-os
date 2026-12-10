<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ثبت یک تماس: وضعیت، یادداشت، پیگیری بعدی و تیک‌ها، همه در یک تراکنش.
 */
final class CallRecorder
{
    /**
     * @param  array{status_id: int, note?: ?string, customer_note?: ?string, agent_note?: ?string, followup_at?: ?string, wants_visit?: bool, wants_link?: bool, do_not_contact?: bool}  $data
     */
    public function record(Customer $customer, User $agent, array $data): CallLog
    {
        return DB::transaction(function () use ($customer, $agent, $data) {
            // Serialize follow-up booking by agent so two simultaneous requests
            // cannot reserve the same exact time for different customers.
            User::query()->lockForUpdate()->findOrFail($agent->id);
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $status = Status::query()->findOrFail($data['status_id']);
            $now = now();

            $customerNote = trim((string) ($data['customer_note'] ?? ''));
            $customerNote = $customerNote === '' ? null : $customerNote;

            $agentNote = trim((string) ($data['agent_note'] ?? ''));
            $agentNote = $agentNote === '' ? null : $agentNote;

            // سازگاری با درخواست‌های قدیمی/کش‌شده که فقط note می‌فرستند
            $legacyNote = trim((string) ($data['note'] ?? ''));
            $legacyNote = $legacyNote === '' ? null : $legacyNote;

            // خلاصه‌ی یکپارچه برای ستون قدیمی note و یادداشت پیگیری
            $noteParts = [];
            if ($customerNote !== null) {
                $noteParts[] = 'مشتری: '.$customerNote;
            }
            if ($agentNote !== null) {
                $noteParts[] = 'کارشناس: '.$agentNote;
            }
            $note = $noteParts !== [] ? implode("\n", $noteParts) : $legacyNote;

            // وضعیت نهایی (مثل «خرید کرد») پیگیری ندارد
            $followupAt = (! $status->is_final && ! empty($data['followup_at']))
                ? Carbon::parse($data['followup_at'])
                : null;

            if ($followupAt && Followup::query()
                ->where('user_id', $agent->id)
                ->where('customer_id', '!=', $customer->id)
                ->whereNull('done_at')
                ->where('due_at', $followupAt)
                ->exists()) {
                throw ValidationException::withMessages([
                    'followup_at' => 'برای این ساعت، قبلاً پیگیری مشتری دیگری ثبت کرده‌اید. لطفاً زمان دیگری انتخاب کنید.',
                ]);
            }

            // این تماس پیگیری‌های باز قبلی مشتری را می‌بندد و در صورت نیاز یکی تازه می‌سازد
            Followup::query()->where('customer_id', $customer->id)->whereNull('done_at')->update(['done_at' => $now]);

            if ($followupAt) {
                Followup::create([
                    'customer_id' => $customer->id,
                    'user_id' => $agent->id,
                    'due_at' => $followupAt,
                    'note' => $note ? Str::limit($note, 250, '') : null,
                ]);
            }

            $oldStatusId = $customer->status_id;

            $customer->forceFill([
                'status_id' => $status->id,
                'last_contacted_at' => $now,
                'next_followup_at' => $followupAt,
                'wants_visit' => (bool) ($data['wants_visit'] ?? $customer->wants_visit),
                'wants_link' => (bool) ($data['wants_link'] ?? $customer->wants_link),
                'do_not_contact' => (bool) ($data['do_not_contact'] ?? $customer->do_not_contact),
            ])->save();

            $log = CallLog::create([
                'customer_id' => $customer->id,
                'user_id' => $agent->id,
                'status_id' => $status->id,
                'note' => $note,
                'customer_note' => $customerNote,
                'agent_note' => $agentNote,
                'followup_at' => $followupAt,
            ]);

            ActivityLog::create([
                'user_id' => $agent->id,
                'customer_id' => $customer->id,
                'action' => 'call',
                'old_value' => $oldStatusId ? (string) $oldStatusId : null,
                'new_value' => (string) $status->id,
            ]);

            return $log;
        });
    }
}
