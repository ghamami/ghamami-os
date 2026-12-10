<?php

namespace App\Services\Import;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\ImportBatch;
use App\Models\Status;
use App\Services\PhoneNormalizer;
use App\Support\Fa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * ایمپورت بانک مشتری: آپلود → نگاشت ستون‌ها → پیش‌نمایش → تأیید.
 * شماره‌ی تکراری هرگز رکورد موجود را عوض نمی‌کند؛ فقط در گزارش می‌آید.
 */
final class CustomerImportService
{
    public const NEW = 'new';

    public const INVALID = 'invalid_phone';

    public const DUP_FILE = 'duplicate_in_file';

    public const DUP_DB = 'already_exists';

    public function __construct(private readonly CustomerFileReader $reader) {}

    /** @return array<int, array<int, string>> */
    public function readRows(string $absolutePath, string $extension): array
    {
        return $this->reader->rows($absolutePath, $extension, (int) config('pigir.import_max_rows'));
    }

    /**
     * حدس اولیه‌ی نگاشت ستون‌ها از روی عنوان‌ها.
     *
     * @param  array<int, string>  $headers
     * @return array{phone: ?int, first_name: ?int, last_name: ?int, full_name: ?int, grade: ?int}
     */
    public function guessMapping(array $headers): array
    {
        $guess = ['phone' => null, 'first_name' => null, 'last_name' => null, 'full_name' => null, 'grade' => null];

        foreach ($headers as $i => $header) {
            $t = mb_strtolower(Fa::normalize((string) $header));

            if ($guess['phone'] === null && Str::contains($t, ['موبایل', 'همراه', 'تلفن', 'شماره', 'phone', 'mobile', 'cell', 'tel'])) {
                $guess['phone'] = $i;
            } elseif ($guess['full_name'] === null && Str::contains($t, ['نام و نام خانوادگی', 'نام ونام', 'full name', 'fullname'])) {
                $guess['full_name'] = $i;
            } elseif ($guess['last_name'] === null && Str::contains($t, ['خانوادگی', 'فامیل', 'last', 'family', 'surname'])) {
                $guess['last_name'] = $i;
            } elseif ($guess['first_name'] === null && Str::contains($t, ['نام', 'first', 'name'])) {
                $guess['first_name'] = $i;
            } elseif ($guess['grade'] === null && Str::contains($t, ['گرید', 'سطح', 'grade', 'level'])) {
                $guess['grade'] = $i;
            }
        }

        return $guess;
    }

    /**
     * هر ردیف را برچسب می‌زند: new | invalid_phone | duplicate_in_file | already_exists
     *
     * @param  array{phone: int, first_name?: ?int, last_name?: ?int, full_name?: ?int, grade?: ?int}  $mapping
     * @return array{counts: array<string, int>, items: array<int, array<string, mixed>>}
     */
    public function analyze(ImportBatch $batch, array $mapping): array
    {
        $rows = $this->readRows(Storage::disk('local')->path((string) $batch->path), $batch->extension);
        array_shift($rows); // سطر عنوان

        $gradeLookup = $this->gradeLookup();
        $items = [];

        foreach ($rows as $index => $cells) {
            $rawPhone = $this->at($cells, $mapping['phone']);
            [$first, $last] = $this->names($cells, $mapping);

            $items[] = [
                'row' => $index + 2, // شماره‌ی ردیف در فایل (با احتساب عنوان)
                'raw_phone' => $rawPhone,
                'phone' => PhoneNormalizer::normalize($rawPhone),
                'first_name' => $first,
                'last_name' => $last,
                'grade_id' => $this->grade($this->at($cells, $mapping['grade'] ?? null), $gradeLookup),
                'verdict' => self::NEW,
            ];
        }

        // تکراری داخل فایل
        $seen = [];
        foreach ($items as &$item) {
            if ($item['phone'] === null) {
                $item['verdict'] = self::INVALID;
            } elseif (isset($seen[$item['phone']])) {
                $item['verdict'] = self::DUP_FILE;
            } else {
                $seen[$item['phone']] = true;
            }
        }
        unset($item);

        // تکراری نسبت به دیتابیس
        $existing = [];
        foreach (array_chunk(array_keys($seen), 500) as $chunk) {
            foreach (Customer::whereIn('phone', $chunk)->pluck('phone') as $phone) {
                $existing[$phone] = true;
            }
        }
        foreach ($items as &$item) {
            if ($item['verdict'] === self::NEW && isset($existing[$item['phone']])) {
                $item['verdict'] = self::DUP_DB;
            }
        }
        unset($item);

        $counts = [
            'total' => count($items),
            'new' => 0,
            'duplicates' => 0,
            'invalid' => 0,
        ];

        foreach ($items as $item) {
            match ($item['verdict']) {
                self::NEW => $counts['new']++,
                self::INVALID => $counts['invalid']++,
                default => $counts['duplicates']++,
            };
        }

        return ['counts' => $counts, 'items' => $items];
    }

    /**
     * نمونه‌ی چند ردیف از هر دسته برای پیش‌نمایش.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{new: array<int, array<string, mixed>>, duplicates: array<int, array<string, mixed>>, invalid: array<int, array<string, mixed>>}
     */
    public function samples(array $items, int $limit = 6): array
    {
        $out = ['new' => [], 'duplicates' => [], 'invalid' => []];

        foreach ($items as $item) {
            $bucket = match ($item['verdict']) {
                self::NEW => 'new',
                self::INVALID => 'invalid',
                default => 'duplicates',
            };

            if (count($out[$bucket]) >= $limit) {
                continue;
            }

            $out[$bucket][] = [
                'row' => $item['row'],
                'name' => trim(($item['first_name'] ?? '').' '.($item['last_name'] ?? '')),
                'phone' => $item['phone'] ?? $item['raw_phone'],
                'reason' => $item['verdict'] === self::NEW ? '' : __('crm.import.reasons.'.$item['verdict']),
            ];
        }

        return $out;
    }

    /**
     * ردیف‌های جدید را ذخیره می‌کند و گزارش ردشده‌ها را می‌سازد.
     *
     * @param  array{phone: int, first_name?: ?int, last_name?: ?int, full_name?: ?int, grade?: ?int}  $mapping
     * @return array{created: int, duplicates: int, invalid: int, has_report: bool}
     */
    public function commit(ImportBatch $batch, array $mapping): array
    {
        $analysis = $this->analyze($batch, $mapping);
        $statusId = Status::defaultId();
        $now = now();
        $created = 0;

        $newRows = array_filter($analysis['items'], fn ($i) => $i['verdict'] === self::NEW);

        DB::transaction(function () use ($newRows, $statusId, $now, &$created) {
            foreach (array_chunk($newRows, 500) as $chunk) {
                // insertOrIgnore: اگر همزمان سینک همان شماره را ساخته باشد، خطا نمی‌دهد
                $created += Customer::query()->insertOrIgnore(array_map(fn ($i) => [
                    'first_name' => $i['first_name'],
                    'last_name' => $i['last_name'],
                    'phone' => $i['phone'],
                    'grade_id' => $i['grade_id'],
                    'source' => Customer::SOURCE_IMPORT,
                    'status_id' => $statusId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk));
            }
        });

        $skipped = array_values(array_filter($analysis['items'], fn ($i) => $i['verdict'] !== self::NEW));
        $reportPath = $skipped === [] ? null : $this->writeReport($batch, $skipped);

        // نسخه‌ی خام فایل مشتری‌ها بعد از ایمپورت نگه داشته نمی‌شود
        if ($batch->path) {
            Storage::disk('local')->delete($batch->path);
        }

        $batch->update([
            'status' => ImportBatch::STATUS_COMPLETED,
            'mapping' => $mapping,
            'total_rows' => $analysis['counts']['total'],
            'created_count' => $created,
            'duplicate_count' => $analysis['counts']['duplicates'],
            'invalid_count' => $analysis['counts']['invalid'],
            'report_path' => $reportPath,
            'path' => null,
            'completed_at' => $now,
        ]);

        return [
            'created' => $created,
            'duplicates' => $analysis['counts']['duplicates'],
            'invalid' => $analysis['counts']['invalid'],
            'has_report' => $reportPath !== null,
        ];
    }

    /** @param array<int, array<string, mixed>> $skipped */
    private function writeReport(ImportBatch $batch, array $skipped): string
    {
        $path = "imports/reports/import-{$batch->id}.csv";
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // تا اکسل فارسی را درست نشان دهد
        fputcsv($handle, ['ردیف', 'نام', 'شماره', 'دلیل'], ',', '"', '\\');

        foreach ($skipped as $item) {
            fputcsv($handle, [
                $item['row'],
                trim(($item['first_name'] ?? '').' '.($item['last_name'] ?? '')),
                $item['raw_phone'],
                __('crm.import.reasons.'.$item['verdict']),
            ], ',', '"', '\\');
        }

        rewind($handle);
        Storage::disk('local')->put($path, stream_get_contents($handle));
        fclose($handle);

        return $path;
    }

    /** @param array<int, string> $cells */
    private function at(array $cells, ?int $index): string
    {
        return $index === null ? '' : trim((string) ($cells[$index] ?? ''));
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<string, mixed>  $mapping
     * @return array{0: ?string, 1: ?string}
     */
    private function names(array $cells, array $mapping): array
    {
        $first = $this->at($cells, $mapping['first_name'] ?? null);
        $last = $this->at($cells, $mapping['last_name'] ?? null);
        $full = $this->at($cells, $mapping['full_name'] ?? null);

        if ($full !== '' && $first === '' && $last === '') {
            $parts = preg_split('/\s+/u', $full) ?: [];
            if (count($parts) > 1) {
                $last = array_pop($parts);
                $first = implode(' ', $parts);
            } else {
                $first = $full;
            }
        }

        $clean = fn (string $v) => $v === '' ? null : mb_substr(Fa::normalize($v), 0, 100);

        return [$clean($first), $clean($last)];
    }

    /** @return array<string, int> عنوان (کوچک‌شده) → شناسه، و شناسه‌ها */
    private function gradeLookup(): array
    {
        $lookup = [];

        foreach (Grade::all() as $grade) {
            $lookup[mb_strtolower($grade->title)] = $grade->id;
            $lookup[(string) $grade->id] = $grade->id;
        }

        return $lookup;
    }

    /** @param array<string, int> $lookup */
    private function grade(string $value, array $lookup): ?int
    {
        return $value === '' ? null : ($lookup[mb_strtolower(Fa::normalize($value))] ?? null);
    }
}
