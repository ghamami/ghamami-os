<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualBulkCustomerRequest;
use App\Http\Requests\Admin\ManualSingleCustomerRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Status;
use App\Services\PhoneNormalizer;
use App\Support\Fa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** ثبت دستی مشتری: تک‌شماره یا ورود متنی چند شماره بدون فایل اکسل. */
class ManualCustomerController extends Controller
{
    private const MAX_BULK_LINES = 2000;

    public function storeSingle(ManualSingleCustomerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $phone = $request->normalizedPhone();
        $agentId = isset($data['agent_id']) ? (int) $data['agent_id'] : null;

        try {
            $customer = DB::transaction(function () use ($data, $phone, $agentId, $request) {
                $now = now();

                $customer = Customer::create([
                    'first_name' => $data['first_name'] ?? null,
                    'last_name' => $data['last_name'] ?? null,
                    'phone' => $phone,
                    'accounting_ref' => $data['accounting_ref'] ?? null,
                    'grade_id' => isset($data['grade_id']) ? (int) $data['grade_id'] : null,
                    'source' => Customer::SOURCE_MANUAL,
                    'status_id' => Status::defaultId(),
                    'assigned_to' => $agentId,
                    'claimed_at' => $agentId ? $now : null,
                ]);

                if ($agentId !== null) {
                    ActivityLog::create([
                        'user_id' => $request->user()->id,
                        'customer_id' => $customer->id,
                        'action' => 'assigned',
                        'old_value' => null,
                        'new_value' => (string) $agentId,
                    ]);
                }

                return $customer;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! Customer::query()->where('phone', $phone)->exists()) {
                throw $exception;
            }

            $message = __('crm.manual.errors.exists', ['name' => '']);

            return ApiResponse::fail($message, 422, [
                'errors' => ['phone' => [$message]],
            ]);
        }

        return ApiResponse::ok([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->full_name,
                'phone' => $customer->phone,
            ],
        ], __('crm.manual.single_created'), 201);
    }

    public function storeBulk(ManualBulkCustomerRequest $request): JsonResponse
    {
        $rawLines = preg_split('/\r\n|\r|\n/', (string) $request->validated('lines')) ?: [];
        $nonEmpty = [];

        foreach ($rawLines as $idx => $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $nonEmpty[] = ['row' => $idx + 1, 'raw' => $trimmed];
            }
        }

        if ($nonEmpty === []) {
            return ApiResponse::fail(__('crm.manual.errors.empty_lines'), 422);
        }

        if (count($nonEmpty) > self::MAX_BULK_LINES) {
            return ApiResponse::fail(__('crm.manual.errors.too_many_lines', ['max' => fa(self::MAX_BULK_LINES)]), 422);
        }

        $entries = [];
        foreach ($nonEmpty as $item) {
            foreach ($this->parseLine($item['raw']) as $parsed) {
                $entries[] = $parsed + ['row' => $item['row']];
            }
        }

        // تشخیص تکراری داخل متن و نامعتبرها
        $seen = [];
        $validCandidates = [];
        $skipped = [];
        $invalidCount = 0;
        $duplicateCount = 0;

        foreach ($entries as $entry) {
            if ($entry['phone'] === null) {
                $invalidCount++;
                $skipped[] = [
                    'row' => $entry['row'],
                    'raw' => mb_substr($entry['raw'], 0, 80),
                    'reason' => __('crm.import.reasons.invalid_phone'),
                ];

                continue;
            }

            if (isset($seen[$entry['phone']])) {
                $duplicateCount++;
                $skipped[] = [
                    'row' => $entry['row'],
                    'raw' => $entry['phone'],
                    'reason' => __('crm.import.reasons.duplicate_in_file'),
                ];

                continue;
            }

            $seen[$entry['phone']] = true;
            $validCandidates[] = $entry;
        }

        // تشخیص تکراری نسبت به دیتابیس
        $existing = [];
        foreach (array_chunk(array_keys($seen), 500) as $chunk) {
            foreach (Customer::query()->whereIn('phone', $chunk)->pluck('phone') as $p) {
                $existing[$p] = true;
            }
        }

        $toInsert = [];
        foreach ($validCandidates as $entry) {
            if (isset($existing[$entry['phone']])) {
                $duplicateCount++;
                $skipped[] = [
                    'row' => $entry['row'],
                    'raw' => $entry['phone'],
                    'reason' => __('crm.import.reasons.already_exists'),
                ];

                continue;
            }

            $toInsert[] = $entry;
        }

        $gradeId = $request->validated('grade_id') ? (int) $request->validated('grade_id') : null;
        $agentId = $request->validated('agent_id') ? (int) $request->validated('agent_id') : null;
        $statusId = Status::defaultId();
        $created = 0;

        if ($toInsert !== []) {
            DB::transaction(function () use ($toInsert, $gradeId, $agentId, $statusId, $request, &$created) {
                $now = now();
                $insertedPhones = [];

                foreach ($toInsert as $e) {
                    $row = [
                        'first_name' => $e['first_name'],
                        'last_name' => $e['last_name'],
                        'phone' => $e['phone'],
                        'grade_id' => $gradeId,
                        'source' => Customer::SOURCE_MANUAL,
                        'status_id' => $statusId,
                        'assigned_to' => $agentId,
                        'claimed_at' => $agentId ? $now : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $inserted = Customer::query()->insertOrIgnore([$row]);
                    $created += $inserted;

                    if ($inserted === 1) {
                        $insertedPhones[] = $e['phone'];
                    }
                }

                if ($agentId !== null && $insertedPhones !== []) {
                    $ids = Customer::query()
                        ->whereIn('phone', $insertedPhones)
                        ->where('assigned_to', $agentId)
                        ->pluck('id');

                    $logs = $ids->map(fn ($id) => [
                        'user_id' => $request->user()->id,
                        'customer_id' => $id,
                        'action' => 'assigned',
                        'old_value' => null,
                        'new_value' => (string) $agentId,
                        'created_at' => $now,
                    ])->all();

                    foreach (array_chunk($logs, 500) as $chunk) {
                        ActivityLog::query()->insert($chunk);
                    }
                }
            });
        }

        if ($created === 0) {
            return ApiResponse::fail(__('crm.manual.bulk.none_added'), 422, [
                'created' => 0,
                'duplicates' => $duplicateCount,
                'invalid' => $invalidCount,
                'skipped' => array_slice($skipped, 0, 50),
            ]);
        }

        return ApiResponse::ok([
            'created' => $created,
            'duplicates' => $duplicateCount,
            'invalid' => $invalidCount,
            'skipped' => array_slice($skipped, 0, 50),
        ], __('crm.manual.bulk.done', ['count' => fa($created)]), 201);
    }

    /**
     * پشتیبانی از قالب‌های رایج:
     *   09121234567
     *   09121234567, علی احمدی
     *   علی, احمدی, 09121234567
     *   علی احمدی - 09121234567
     *   09121111111, 09122222222
     *
     * @return array<int, array{phone: ?string, first_name: ?string, last_name: ?string, raw: string}>
     */
    private function parseLine(string $line): array
    {
        $direct = PhoneNormalizer::normalize($line);
        $phoneOnlyInput = preg_match('/^[\\s()+\\-.\\d]+$/u', Fa::toEnglish($line)) === 1;

        if ($phoneOnlyInput && $direct !== null) {
            return [['phone' => $direct, 'first_name' => null, 'last_name' => null, 'raw' => $line]];
        }

        // اگر جداکننده‌ی ستونی دارد (ویرگول فارسی/انگلیسی، سمی‌کالن، تب، |)
        if (preg_match('/[,;،\t|]/u', $line) === 1) {
            $parts = array_values(array_filter(
                array_map('trim', preg_split('/[,;،\t|]+/u', $line) ?: []),
                fn (string $p) => $p !== ''
            ));

            $phones = [];
            $textParts = [];

            foreach ($parts as $part) {
                $p = PhoneNormalizer::normalize($part);
                if ($p !== null) {
                    $phones[] = $p;
                } else {
                    $textParts[] = $part;
                }
            }

            // خطی که چند شماره با کاما جدا شده دارد
            if (count($phones) > 1 && $textParts === []) {
                return array_map(fn (string $p) => [
                    'phone' => $p,
                    'first_name' => null,
                    'last_name' => null,
                    'raw' => $p,
                ], $phones);
            }

            if (count($phones) === 1) {
                [$first, $last] = $this->splitNameParts($textParts);

                return [['phone' => $phones[0], 'first_name' => $first, 'last_name' => $last, 'raw' => $line]];
            }
        }

        // خطی بدون جداکننده‌ی ستونی (مثلاً «علی احمدی 09121234567» یا «09121234567 - علی احمدی»)
        $en = Fa::toEnglish($line);
        if (preg_match('/(?:\+98|0098|0)?[\s\-]?9\d{2}[\s\-]?\d{3}[\s\-]?\d{4}/', $en, $m) === 1) {
            $phone = PhoneNormalizer::normalize($m[0]);
            if ($phone !== null) {
                $rest = trim(preg_replace('/(?:\+98|0098|0)?[\s\-]?9\d{2}[\s\-]?\d{3}[\s\-]?\d{4}/', '', $en, 1) ?? '');
                $rest = preg_replace('/^[\\s\\-:–—|،,;]+|[\\s\\-:–—|،,;]+$/u', '', $rest) ?? '';
                [$first, $last] = $this->splitNameParts($rest === '' ? [] : [$rest]);

                return [['phone' => $phone, 'first_name' => $first, 'last_name' => $last, 'raw' => $line]];
            }
        }

        return [['phone' => null, 'first_name' => null, 'last_name' => null, 'raw' => $line]];
    }

    /**
     * @param  array<int, string>  $parts
     * @return array{0: ?string, 1: ?string}
     */
    private function splitNameParts(array $parts): array
    {
        $clean = fn (string $v): ?string => ($c = trim(Fa::normalize($v))) === '' ? null : mb_substr($c, 0, 100);

        if ($parts === []) {
            return [null, null];
        }

        if (count($parts) >= 2) {
            return [$clean($parts[0]), $clean(implode(' ', array_slice($parts, 1)))];
        }

        $words = preg_split('/\s+/u', trim($parts[0])) ?: [];
        if (count($words) > 1) {
            $last = array_pop($words);

            return [$clean(implode(' ', $words)), $clean($last)];
        }

        return [$clean($parts[0]), null];
    }
}
