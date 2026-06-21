<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DatasetController extends Controller
{
    private function can(string $permission): bool
    {
        $user = auth()->user();

        return $user->isSuperAdmin() || $user->hasPermissionTo($permission, 'web');
    }

    public function index()
    {
        abort_unless($this->can('datasets.view'), 403);

        $datasets = Dataset::where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('pages.datasets.index', [
            'title' => 'Dataset Management',
            'datasets' => $datasets,
        ]);
    }

    public function upload(Request $request)
    {
        abort_unless($this->can('datasets.import.file'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:51200'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $type = $ext === 'csv' ? 'csv' : 'excel';
        $name = $request->input('name') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $path = $file->store('datasets/'.auth()->id(), 'local');

        [$columns, $rows, $count] = $this->parseFile(
            Storage::disk('local')->path($path), $ext
        );

        Dataset::create([
            'user_id' => auth()->id(),
            'name' => $name,
            'type' => $type,
            'records' => $count,
            'status' => 'active',
            'access' => 'full',
            'file_path' => $path,
            'preview_columns' => $columns,
            'preview_rows' => $rows,
        ]);

        return back()->with('success', "\"{$name}\" uploaded — {$count} records imported.");
    }

    public function destroy(int $id)
    {
        abort_unless($this->can('datasets.delete'), 403);

        $dataset = Dataset::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($dataset->file_path) {
            Storage::disk('local')->delete($dataset->file_path);
        }

        $name = $dataset->name;
        $dataset->delete();

        return back()->with('success', "\"{$name}\" deleted successfully.");
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function parseFile(string $path, string $ext): array
    {
        return in_array($ext, ['xlsx', 'xls'])
            ? $this->parseExcel($path)
            : $this->parseCsv($path);
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $headers = null;
        $rows = [];
        $count = 0;
        while (($line = fgetcsv($handle)) !== false) {
            if ($headers === null) {
                $headers = $line;

                continue;
            }
            if (count($line) === count($headers)) {
                if (count($rows) < 100) {
                    $rows[] = $line;
                }
                $count++;
            }
        }
        fclose($handle);

        return [$headers ?? [], $rows, $count];
    }

    private function parseExcel(string $path): array
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            return [[], [], 0];
        }
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);
        $headers = array_shift($data) ?? [];
        $rows = array_slice($data, 0, 100);

        return [$headers, $rows, count($data)];
    }
}
