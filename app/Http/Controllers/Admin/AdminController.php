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
        self::$data['contact_count'] = 0;
        self::$data['registrations_count'] = 0;
        self::$data['latest_registrations'] = collect();
        self::$data['membership_pending_count'] = 0;
        self::$data['media_purchase_open_count'] = 0;
        self::$data['media_activity_counts'] = ['total' => 0, 'comments' => 0, 'favorites' => 0, 'saves' => 0, 'likes' => 0];
        self::$data['latest_media_activities'] = [];

        // Chunk uploads hit this constructor once per piece. Sidebar counts are only
        // needed when a full admin page is rendered, so the upload controller skips them.
        if ($this->loadsAdminChrome()) {
            $this->loadAdminChrome();
        }
    }

    protected function loadsAdminChrome(): bool
    {
        return true;
    }

    private function loadAdminChrome(): void
    {
        try {
            $today = now()->format('Y-m-d');
            self::$data['contact_count'] = Contact::whereDate('created_at', $today)
                ->whereNull('deleted_at')
                ->count();
            self::$data['registrations_count'] = CourseRegistration::whereDate('created_at', $today)
                ->whereNull('deleted_at')
                ->count();
            self::$data['latest_registrations'] = CourseRegistration::whereNull('deleted_at')
                ->orderBy('id', 'desc')
                ->take(5)
                ->get();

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
