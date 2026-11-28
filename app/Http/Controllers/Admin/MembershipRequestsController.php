<?php

namespace App\Http\Controllers\Admin;

use App\Models\Member;
use App\Services\MembershipService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class MembershipRequestsController extends AdminController
{
    const UPDATE_SUCCESS = 'نجاح، تم التحديث بنجاح';
    const EXECUTION_ERROR = 'عذراً، حدث خطأ أثناء تنفيذ العملية';
    const NOT_FOUND = 'عذراً، لا يمكن العثور على البيانات';

    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'membership_requests';
    }

    public function getIndex()
    {
        return view('admin.membership_requests.view', parent::$data);
    }

    public function getList(Request $request)
    {
        $rows = (new Member())->getSearch($request->get('name'), $request->get('status'));

        $datatable = DataTables::of($rows);
        $datatable->editColumn('name', fn ($r) => e($r->name));
        $datatable->editColumn('email', fn ($r) => e($r->email));
        $datatable->editColumn('phone', fn ($r) => e($r->phone ?: '—'));
        $datatable->editColumn('membership_status', function ($r) {
            return view('admin.membership_requests.parts.status', ['status' => $r->membership_status])->render();
        });
        $datatable->addColumn('actions', function ($r) {
            return view('admin.membership_requests.parts.actions', [
                'id' => $r->id,
                'status' => $r->membership_status,
                'name' => $r->name,
            ])->render();
        });
        $datatable->rawColumns(['membership_status', 'actions']);
        return $datatable->make(true);
    }

    public function postApprove(Request $request, MembershipService $service)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $member = Member::find($id);
        if (!$member) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        if ($member->membership_status === 'approved') {
            return response()->json(['status' => 'success', 'message' => 'العضو موافق عليه مسبقاً']);
        }

        $service->approve($member, auth('admin')->user());
        return response()->json([
            'status' => 'success',
            'message' => 'تم قبول العضوية وإرسال بيانات الدخول بالبريد',
            'pending_count' => Member::pendingCount(),
        ]);
    }

    public function postReject(Request $request, MembershipService $service)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|min:3|max:1000',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()]);
        }

        $member = Member::find($id);
        if (!$member) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        if ($member->membership_status === 'rejected') {
            return response()->json([
                'status' => 'success',
                'message' => 'الطلب مرفوض مسبقاً (السجل ما زال موجوداً)',
                'pending_count' => Member::pendingCount(),
            ]);
        }

        // رفض فقط — لا حذف Soft/Hard. السجل يبقى بحالة rejected
        $service->reject($member, auth('admin')->user(), $request->get('rejection_reason'));

        $stillThere = Member::whereKey($id)->where('membership_status', 'rejected')->exists();
        if (!$stillThere) {
            return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'تم رفض الطلب وإشعار المتقدم — السجل محفوظ ضمن المرفوضين',
            'pending_count' => Member::pendingCount(),
        ]);
    }
}
