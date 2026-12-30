<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GroupExportController extends Controller
{
    public function __invoke(Request $request, Group $group, ReportExportService $exporter)
    {
        Gate::authorize('exportReport', $group);

        $validated = $request->validate([
            'format' => ['required', 'in:pdf,xlsx'],
            'period_type' => ['required', 'in:daily,weekly,monthly,custom'],
            'date' => ['nullable', 'date'],
            'week_start' => ['nullable', 'date'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $params = [
            'date' => $validated['date'] ?? null,
            'week_start' => $validated['week_start'] ?? null,
            'month' => $validated['month'] ?? null,
            'year' => $validated['year'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ];

        $user = $request->user();

        if ($validated['format'] === 'pdf') {
            return $exporter->downloadPdf($group, $user, $validated['period_type'], $params);
        }

        return $exporter->downloadXlsx($group, $user, $validated['period_type'], $params);
    }
}
