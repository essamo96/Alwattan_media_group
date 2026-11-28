<?php

namespace App\Http\Controllers\Admin;

use App\Models\MediaActivity;
use Illuminate\Http\Request;

/**
 * «تفاعلات الأعضاء» — live feed of comments / replies / favorites / saves / likes
 * on digital media, with per-type tabs and team-wide read state.
 */
class MediaActivitiesController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'media_activities';
    }

    public function getIndex(Request $request)
    {
        $group = $request->get('group');
        if ($group && !isset(MediaActivity::GROUPS[$group])) {
            $group = null;
        }
        $onlyUnread = $request->get('filter') === 'unread';

        $activities = MediaActivity::with(['member', 'mediaItem'])
            ->ofGroup($group)
            ->when($onlyUnread, fn ($q) => $q->unread())
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $totals = MediaActivity::selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');
        $groupTotals = ['all' => (int) $totals->sum()];
        foreach (MediaActivity::GROUPS as $key => $types) {
            $groupTotals[$key] = (int) collect($types)->sum(fn ($t) => $totals[$t] ?? 0);
        }

        return view('admin.media_activities.view', array_merge(parent::$data, [
            'activities' => $activities,
            'current_group' => $group,
            'only_unread' => $onlyUnread,
            'group_totals' => $groupTotals,
            'unread_counts' => MediaActivity::unreadCounts(),
        ]));
    }

    /**
     * Mark one activity (id), one tab (group) or everything as read.
     */
    public function postRead(Request $request)
    {
        $query = MediaActivity::unread();

        if ($request->filled('id')) {
            $query->whereKey((int) $request->get('id'));
        } elseif ($request->filled('group') && isset(MediaActivity::GROUPS[$request->get('group')])) {
            $query->ofGroup($request->get('group'));
        }

        $query->update(['read_at' => now()]);

        return response()->json([
            'status' => 'success',
            'message' => 'تم التعليم كمقروء',
            'counts' => MediaActivity::unreadCounts(),
        ]);
    }
}
