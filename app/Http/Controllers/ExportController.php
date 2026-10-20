<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\WorkbookExporter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportController extends Controller
{
    public function index(Request $r)
    {
        return view('kontenpro.export', ['branches' => Branch::visibleTo($r->user())->get()]);
    }

    public function download(Request $r, WorkbookExporter $exporter)
    {
        $r->validate(['sheets' => 'required|array|min:1|max:7', 'sheets.*' => ['required', 'distinct', Rule::in(['summary', 'branches', 'posts', 'ideas', 'boosters', 'lives', 'performance'])], 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($r->filled('from') ? '|after_or_equal:from' : ''), 'branch_id' => ['nullable', Rule::in(Branch::visibleTo($r->user())->pluck('id')->all())]]);
        $book = $exporter->build($r);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'KONTENPRO-'.now()->format('Ymd-His').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
