<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HideItemReportRequest;
use App\Models\ItemReport;
use App\Services\ItemReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ItemReportModerationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('moderateAny', ItemReport::class);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $reports = ItemReport::query()
            ->with(['reporter:id,name,email', 'moderator:id,name'])
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhereHas('reporter', fn ($query) => $query->where('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ItemReport $itemReport): array => [
                'id' => $itemReport->id,
                'type' => $itemReport->type->value,
                'title' => $itemReport->title,
                'description' => $itemReport->description,
                'location' => $itemReport->location,
                'status' => $itemReport->status->value,
                'reporter' => $itemReport->reporter->only(['name', 'email']),
                'moderated_at' => $itemReport->moderated_at?->toIso8601String(),
                'moderation_reason' => $itemReport->moderation_reason,
                'moderator_name' => $itemReport->moderator?->name,
            ]);

        return Inertia::render('admin/ItemReports', [
            'reports' => $reports,
            'filters' => ['q' => $filters['q'] ?? ''],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function hide(
        HideItemReportRequest $request,
        ItemReport $itemReport,
        ItemReportService $service,
    ): RedirectResponse {
        $this->authorize('moderate', $itemReport);
        $service->hideForModeration($request->user(), $itemReport, $request->validated('reason'));

        return to_route('admin.lost-found.index')->with('status', 'Report hidden from public listings.');
    }

    public function restore(Request $request, ItemReport $itemReport, ItemReportService $service): RedirectResponse
    {
        $this->authorize('moderate', $itemReport);
        $service->restoreAfterModeration($request->user(), $itemReport);

        return to_route('admin.lost-found.index')->with('status', 'Report restored to public listings.');
    }
}
