<?php

namespace App\Http\Controllers\Admin;

use App\Mail\PurchaseRequestUpdatedMail;
use App\Models\MediaPurchaseRequest;
use App\Services\MemberNotifier;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class MediaPurchaseRequestsController extends AdminController
{
    const NOT_FOUND = 'عذراً، لا يمكن العثور على البيانات';

    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'media_purchase_requests';
    }

    public function getIndex()
    {
        return view('admin.media_purchase_requests.view', parent::$data);
    }

    public function getList(Request $request)
    {
        $rows = (new MediaPurchaseRequest())->getSearch($request->get('status'));

        $datatable = DataTables::of($rows);
        $datatable->editColumn('member', fn ($r) => e(optional($r->member)->name ?: '—'));
        $datatable->addColumn('email', fn ($r) => e(optional($r->member)->email ?: '—'));
        $datatable->editColumn('media', fn ($r) => e(optional($r->mediaItem)->title_ar ?: '—'));
        $datatable->editColumn('member_note', function ($r) {
            $note = trim((string) $r->member_note);
            return $note === '' ? '—' : e(Str::limit($note, 80));
        });
        $datatable->editColumn('created_at', fn ($r) => optional($r->created_at)->format('Y-m-d H:i'));
        $datatable->editColumn('status', function ($r) {
            return view('admin.media_purchase_requests.parts.status', ['status' => $r->status])->render();
        });
        $datatable->addColumn('actions', function ($r) {
            return view('admin.media_purchase_requests.parts.actions', ['id' => $r->id, 'status' => $r->status])->render();
        });
        $datatable->rawColumns(['status', 'actions']);
        return $datatable->make(true);
    }

    public function postStatus(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:new,in_review,approved,rejected',
            'admin_note' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()]);
        }

        $row = MediaPurchaseRequest::with(['member', 'mediaItem'])->find($id);
        if (!$row) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        $previousStatus = $row->status;
        $previousNote = (string) $row->admin_note;

        $update = [
            'status' => $request->get('status'),
            'reviewed_by' => auth('admin')->id(),
            'reviewed_at' => now(),
        ];
        if ($request->exists('admin_note')) {
            $update['admin_note'] = $request->get('admin_note');
        }
        $row->update($update);

        $changed = $previousStatus !== $row->status || $previousNote !== (string) $row->admin_note;

        if ($row->member) {
            $labels = [
                'approved' => ['ar' => 'تمت الموافقة على طلب الشراء', 'en' => 'Purchase request approved'],
                'rejected' => ['ar' => 'تم رفض طلب الشراء', 'en' => 'Purchase request rejected'],
                'in_review' => ['ar' => 'طلب الشراء قيد المراجعة', 'en' => 'Purchase request in review'],
                'new' => ['ar' => 'تم تحديث طلب الشراء', 'en' => 'Purchase request updated'],
            ];
            $label = $labels[$row->status];
            $url = route('portal.purchases');

            MemberNotifier::send(
                $row->member,
                'purchase_' . $row->status,
                $label['ar'],
                $label['en'],
                $row->admin_note ?: $label['ar'],
                $row->admin_note ?: $label['en'],
                $url
            );

            if ($changed && $row->member->email) {
                try {
                    Mail::to($row->member->email)->send(new PurchaseRequestUpdatedMail($row, $url));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'تم تحديث حالة الطلب',
            'open_count' => MediaPurchaseRequest::openCount(),
        ]);
    }
}
