<?php

namespace App\Support;

use App\Models\Dataset;
use Illuminate\Support\Facades\Storage;

/**
 * Uniform, re-iterable row access for any dataset, regardless of where the data
 * lives. File-backed datasets (CSV streamed, Excel via PhpSpreadsheet) expose
 * the *whole* file; remote datasets (Firebase / API / Sheets / MySQL) expose the
 * stored sample rows. [$complete] tells callers whether figures cover the full
 * dataset or only a sample, so the UI/AI can be honest about it.
 */
class DatasetSource
{
    /** @var list<float|int|string|null>[]|null cached Excel rows */
    private ?array $excelRows = null;

    /**
     * @param  list<string>  $columns
     * @param  list<array<int, mixed>>  $sampleRows  used only when there is no file
     */
    private function __construct(
        public readonly array $columns,
        public readonly bool $complete,
        private readonly ?string $path,
        private readonly ?string $ext,
        private readonly array $sampleRows,
    ) {}

    public static function for(Dataset $dataset): self
    {
        if ($dataset->file_path) {
            $path = Storage::disk('local')->path($dataset->file_path);
            if (is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $columns = self::readHeader($path, $ext);

                return new self($columns, true, $path, $ext, []);
            }
        }

        $columns = array_map('strval', $dataset->preview_columns ?? []);
        $rows = array_map(
            fn ($r) => array_values((array) $r),
            $dataset->preview_rows ?? []
        );

        return new self($columns, false, null, null, $rows);
    }

    /** A file-backed source from a raw path (full coverage). */
    public static function file(string $path): self
    {
        if (! is_file($path)) {
            return new self([], true, null, null, []);
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return new self(self::readHeader($path, $ext), true, $path, $ext, []);
    }

    /** True when this source can be read (has columns). */
    public function isUsable(): bool
    {
        return ! empty($this->columns);
    }

    /** 0-based index of a column by (case-insensitive) name, or null. */
    public function indexOf(string $name): ?int
    {
        $needle = mb_strtolower(trim($name));
        foreach ($this->columns as $i => $col) {
            if (mb_strtolower(trim((string) $col)) === $needle) {
                return $i;
            }
        }

        return null;
    }

    /**
     * A *fresh* iterator over the data rows (header excluded). Safe to call
     * multiple times — each call re-opens the file / re-walks the array.
     *
     * @return iterable<int, array<int, mixed>>
     */
    public function rows(): iterable
    {
        if ($this->path === null) {
            yield from $this->sampleRows;

            return;
        }

        if (in_array($this->ext, ['xlsx', 'xls'], true)) {
            yield from $this->loadExcelRows();

            return;
        }

        $handle = fopen($this->path, 'r');
        if ($handle === false) {
            return;
        }
        fgetcsv($handle); // discard header
        while (($row = fgetcsv($handle)) !== false) {
            yield $row;
        }
        fclose($handle);
    }

    private static function readHeader(string $path, string $ext): array
    {
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
                return [];
            }
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
            $first = $sheet->rangeToArray('A1:'.$sheet->getHighestColumn().'1', null, true, false)[0] ?? [];

            return array_map('strval', $first);
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }
        $header = fgetcsv($handle) ?: [];
        fclose($handle);

        return array_map('strval', $header);
    }

    /** @return list<array<int, mixed>> */
    private function loadExcelRows(): array
    {
        if ($this->excelRows !== null) {
            return $this->excelRows;
        }
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return $this->excelRows = [];
        }
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($this->path)->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);
        array_shift($data); // header

        return $this->excelRows = $data;
    }
}
