<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InboxFilterRequest;
use App\Models\Inquiry;
use App\Services\DashboardStats;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const INBOX_PAGE_SIZE = 10;

    public function index(InboxFilterRequest $request, DashboardStats $stats): View
    {
        $filters = $request->filters();

        // Unanswered = pending or in progress. "Overdue" counts business days, so it is worked out once here
        // and the page reuses the list instead of recalculating it for every message.
        $open = Inquiry::query()->open()->get(['id', 'status', 'created_at']);
        $overdueIds = $open->filter(fn (Inquiry $inquiry) => $inquiry->isOverdue())->pluck('id')->all();

        $query = Inquiry::query()->with('replies.user');

        if ($filters['q'] !== '') {
            // "!" is the LIKE escape character, so a "%" or "_" typed in the search box is searched for literally.
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';

            $query->where(function ($where) use ($term) {
                foreach (['name', 'email', 'message'] as $i => $column) {
                    $where->{$i === 0 ? 'whereRaw' : 'orWhereRaw'}($column." LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }

        match ($filters['status']) {
            'open' => $query->open(),
            'overdue' => $query->whereIn('id', $overdueIds),
            Inquiry::STATUS_PENDING, Inquiry::STATUS_IN_PROGRESS, Inquiry::STATUS_RESOLVED => $query->where('status', $filters['status']),
            default => null,
        };

        if ($filters['subject'] !== '') {
            $query->where('subject', $filters['subject']);
        }

        return view('admin.dashboard', [
            'activeTab' => $request->activeTab(),
            'inquiries' => $query->latest()->latest('id')->paginate(self::INBOX_PAGE_SIZE)->withQueryString(),
            'inquiryTotal' => Inquiry::query()->count(),
            'openCount' => $open->count(),
            'overdueCount' => count($overdueIds),
            'overdueIds' => $overdueIds,
            'subjects' => Inquiry::query()->whereNotNull('subject')->distinct()->orderBy('subject')->pluck('subject'),
            'filters' => $filters,
            'summary' => $stats->summary(),
            'monthly' => $stats->monthlyBookings(),
            'topItineraries' => $stats->topItineraries(),
        ]);
    }
}
