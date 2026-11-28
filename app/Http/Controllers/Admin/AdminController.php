<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Models\Contact;
use App\Models\CourseRegistration;
use App\Models\MediaActivity;
use App\Models\MediaPurchaseRequest;
use App\Models\Member;
use Illuminate\Support\Facades\Schema;

class AdminController extends BaseController
{
    public static $data = [];

    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function __construct()
    {
        self::$data['component_style'] = 1;
        self::$data['color'] = "grey";
        self::$data['btn_class'] = "dark";
        self::$data['fixed_sidebar'] = 0;
        self::$data['form_class'] = "dark";
        self::$data['per_page'] = 20;
        $today = now()->format('Y-m-d');
        $notifications = Contact::whereDate('created_at', $today)
        ->whereNull('deleted_at')
        ->count();
        // dd($notifications);

        self::$data['contact_count'] = $notifications;

        $registrations_today = CourseRegistration::whereDate('created_at', $today)
        ->whereNull('deleted_at')
        ->count();

        self::$data['registrations_count'] = $registrations_today;

        self::$data['latest_registrations'] = CourseRegistration::whereNull('deleted_at')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        self::$data['membership_pending_count'] = 0;
        self::$data['media_purchase_open_count'] = 0;
        self::$data['media_activity_counts'] = ['total' => 0, 'comments' => 0, 'favorites' => 0, 'saves' => 0, 'likes' => 0];
        self::$data['latest_media_activities'] = [];
        try {
            if (Schema::hasTable('media_activities')) {
                self::$data['media_activity_counts'] = MediaActivity::unreadCounts();
                self::$data['latest_media_activities'] = MediaActivity::with(['member', 'mediaItem'])
                    ->orderByDesc('id')
                    ->take(12)
                    ->get()
                    ->map(fn ($a) => $a->toFeedArray())
                    ->all();
            }
            if (Schema::hasTable('members')) {
                self::$data['membership_pending_count'] = Member::pendingCount();
            }
            if (Schema::hasTable('media_purchase_requests')) {
                self::$data['media_purchase_open_count'] = MediaPurchaseRequest::openCount();
            }
        } catch (\Throwable $e) {
            // tables may not exist yet during migrate
        }
    }
}
