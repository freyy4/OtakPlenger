<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Post;
use App\Services\ContentExcelImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ContentImportController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('create', Post::class);

        return view('kontenpro.import', ['branches' => Branch::visibleTo($request->user())->get()]);
    }

    public function store(Request $request, ContentExcelImporter $importer)
    {
        Gate::authorize('create', Post::class);
        $data = $request->validate([
            'sheet' => ['nullable', 'string', 'max:100'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
            'branch_id' => ['required', Rule::in(array_merge(['all'], Branch::visibleTo($request->user())->pluck('id')->all()))],
        ]);
        $report = $importer->import($request->file('file')->getRealPath(), $data['branch_id'] === 'all' ? null : (int) $data['branch_id'], $data['sheet'] ?? null);

        return redirect()->route('content-import.index')->with('import_report', $report);
    }

    public function template(ContentExcelImporter $importer)
    {
        Gate::authorize('create', Post::class);

        return response()->streamDownload(function () use ($importer) {
            $book = new Spreadsheet;
            try {
                $book->getActiveSheet()->fromArray(array_values($importer->headers()), null, 'A1');
                $book->getActiveSheet()->freezePane('A2');
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'template-konten.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
