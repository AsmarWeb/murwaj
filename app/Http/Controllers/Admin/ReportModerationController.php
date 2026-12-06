<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Report;
use App\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportModerationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Report::STATUSES)],
        ]);

        $reports = Report::query()
            ->with(['reporter', 'reviewer', 'reportable'])
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports.index', compact('reports'));
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewing', 'resolved', 'dismissed'])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'take_action' => ['nullable', 'boolean'],
        ]);

        $takeAction = $request->boolean('take_action');

        if ($takeAction && $data['status'] !== 'resolved') {
            throw ValidationException::withMessages([
                'take_action' => 'Content action is only available when resolving a report.',
            ]);
        }

        DB::transaction(function () use ($report, $data, $takeAction, $request) {
            $report = Report::query()
                ->with('reportable')
                ->whereKey($report->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($takeAction) {
                if ($report->reportable instanceof Listing) {
                    $report->reportable->forceFill(['active' => false])->save();
                } elseif ($report->reportable instanceof Shop) {
                    $report->reportable->forceFill(['is_active' => false])->save();
                } else {
                    throw ValidationException::withMessages([
                        'take_action' => 'The reported content no longer exists.',
                    ]);
                }
            }

            $report->update([
                'status' => $data['status'],
                'admin_notes' => $data['admin_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', 'Report moderation decision saved.');
    }
}
