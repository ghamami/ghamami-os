<?php

namespace App\Services\Import;

use DateTimeInterface;
use RuntimeException;

/**
 * خواندن فایل CSV یا XLSX به‌صورت آرایه‌ی ردیف‌ها (سطر اول عنوان ستون‌هاست).
 * CSV با خود PHP خوانده می‌شود؛ XLSX به پکیج openspout/openspout نیاز دارد.
 */
final class CustomerFileReader
{
    /**
     * @return array<int, array<int, string>> ردیف‌های غیرخالی، سطر عنوان اول
     */
    public function rows(string $absolutePath, string $extension, int $maxRows): array
    {
        return strtolower($extension) === 'xlsx'
            ? $this->xlsx($absolutePath, $maxRows)
            : $this->csv($absolutePath, $maxRows);
    }

    private function csv(string $path, int $maxRows): array
    {
        $content = @file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException('فایل خوانده نشد.');
        }

        // BOM یونیکد
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        // CSV فارسی در اکسل گاهی با کدگذاری ویندوز (Windows-1256) ذخیره می‌شود
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1256');
        }

        $firstLine = strtok($content, "\n") ?: '';
        $delimiter = collect([',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")])
            ->sortDesc()->keys()->first() ?? ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];

        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $cells = array_map(fn ($c) => trim((string) $c), $cells);

            if ($this->isEmptyRow($cells)) {
                continue;
            }

            $rows[] = $cells;
            $this->guardLimit($rows, $maxRows);
        }

        fclose($stream);

        return $rows;
    }

    private function xlsx(string $path, int $maxRows): array
    {
        if (! class_exists(\OpenSpout\Reader\XLSX\Reader::class)) {
            throw new RuntimeException('برای فایل اکسل باید پکیج openspout/openspout نصب شود (composer require openspout/openspout). فعلاً فایل را به‌صورت CSV ذخیره کنید.');
        }

        $reader = new \OpenSpout\Reader\XLSX\Reader();
        $reader->open($path);
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(fn ($c) => $this->cell($c), $row->toArray());

                    if ($this->isEmptyRow($cells)) {
                        continue;
                    }

                    $rows[] = $cells;
                    $this->guardLimit($rows, $maxRows);
                }

                break; // فقط برگه‌ی اول
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    private function cell(mixed $value): string
    {
        if ($value === null || is_bool($value) || $value instanceof DateTimeInterface) {
            return '';
        }

        if (is_float($value) && floor($value) === $value) {
            return sprintf('%.0f', $value); // شماره‌ی تلفن که اکسل عدد کرده
        }

        return trim((string) $value);
    }

    /** @param array<int, string> $cells */
    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, mixed> $rows */
    private function guardLimit(array $rows, int $maxRows): void
    {
        if (count($rows) > $maxRows + 1) {
            throw new RuntimeException("تعداد ردیف‌ها از سقف مجاز ({$maxRows}) بیشتر است. فایل را به چند بخش تقسیم کنید.");
        }
    }
}
