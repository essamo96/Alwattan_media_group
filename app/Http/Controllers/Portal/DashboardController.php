<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\MediaComment;
use App\Models\MediaFavorite;
use App\Models\MediaPurchaseRequest;
use App\Models\MediaSave;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $member = auth('member')->user();

        return view('portal.dashboard', [
            'active_menu' => 'dashboard',
            'member' => $member,
            'favorites_count' => MediaFavorite::where('member_id', $member->id)->count(),
            'saves_count' => MediaSave::where('member_id', $member->id)->count(),
            'comments_count' => MediaComment::where('member_id', $member->id)->count(),
            'purchases_count' => MediaPurchaseRequest::where('member_id', $member->id)->count(),
            'unread_notifications' => $member->unreadNotifications()->count(),
            'latest_notifications' => $member->notifications()->take(5)->get(),
            'recent_purchases' => MediaPurchaseRequest::with('mediaItem')
                ->where('member_id', $member->id)
                ->orderByDesc('id')
                ->take(4)
                ->get(),
        ]);
    }

    public function notifications(Request $request)
    {
        $member = auth('member')->user();

        if ($request->boolean('mark_all')) {
            $member->unreadNotifications->markAsRead();
            return redirect()->route('portal.notifications');
        }

        $onlyUnread = $request->get('filter') === 'unread';
        $notifications = ($onlyUnread ? $member->unreadNotifications() : $member->notifications())
            ->paginate(20)
            ->withQueryString();

        return view('portal.notifications', [
            'active_menu' => 'notifications',
            'notifications' => $notifications,
            'only_unread' => $onlyUnread,
            'unread_count' => $member->unreadNotifications()->count(),
            'member' => $member,
        ]);
    }

    /** Mark one notification as read, then follow its link. */
    public function openNotification($id)
    {
        $member = auth('member')->user();
        $notification = $member->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;
        $sameSite = $url && parse_url($url, PHP_URL_HOST) === request()->getHost();

        return redirect($sameSite ? $url : route('portal.notifications'));
    }

    public function readAllNotifications(Request $request)
    {
        $member = auth('member')->user();
        $member->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'unread_count' => 0]);
        }
        return redirect()->back();
    }

    public function saves()
    {
        $member = auth('member')->user();
        $saves = MediaSave::with('mediaItem.category')
            ->where('member_id', $member->id)
            ->whereHas('mediaItem')
            ->orderByDesc('id')
            ->paginate(12);

        return view('portal.saves', [
            'active_menu' => 'saves',
            'saves' => $saves,
            'member' => $member,
        ]);
    }

    public function favorites()
    {
        $member = auth('member')->user();
        $favorites = MediaFavorite::with('mediaItem.category')
            ->where('member_id', $member->id)
            ->whereHas('mediaItem')
            ->orderByDesc('id')
            ->paginate(12);

        return view('portal.favorites', [
            'active_menu' => 'favorites',
            'favorites' => $favorites,
            'member' => $member,
        ]);
    }

    public function comments()
    {
        $member = auth('member')->user();
        $comments = MediaComment::with(['mediaItem', 'parent'])
            ->where('member_id', $member->id)
            ->orderByDesc('id')
            ->paginate(20);

        return view('portal.comments', [
            'active_menu' => 'comments',
            'comments' => $comments,
            'member' => $member,
        ]);
    }

    public function purchases()
    {
        $member = auth('member')->user();
        $purchases = MediaPurchaseRequest::with('mediaItem')
            ->where('member_id', $member->id)
            ->orderByDesc('id')
            ->paginate(20);

        return view('portal.purchases', [
            'active_menu' => 'purchases',
            'purchases' => $purchases,
            'member' => $member,
        ]);
    }
}
