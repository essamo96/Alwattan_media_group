<?php

namespace App\Http\Controllers\Admin;

use App\Models\Member;
use App\Services\MembershipService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class MembershipRequestsController extends AdminController
{
    const NOT_FOUND = 'عذراً، لا يمكن العثور على العضو';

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
        $rows = (new Member())->getSearch($request->get('q'), $request->get('status'));
        $datatable = DataTables::of($rows);
        $datatable->editColumn('name', fn ($r) => e($r->name));
        $datatable->editColumn('email', fn ($r) => e($r->email));
        $datatable->editColumn('phone', fn ($r) => e($r->phone ?: '—'));
        $datatable->editColumn('username', fn ($r) => e($r->username ?: '—'));
        $datatable->editColumn('status', function ($r) {
            return view('admin.membership_requests.parts.status', ['status' => $r->membership_status])->render();
        });
        $datatable->addColumn('actions', function ($r) {
            return view('admin.membership_requests.parts.actions', [
                'id' => $r->id,
                'status' => $r->membership_status,
            ])->render();
        });
        $datatable->rawColumns(['status', 'actions']);

        return $datatable->make(true);
    }

    public function getEdit(Request $request, $id)
    {
        $member = $this->findMember($id);
        if (!$member) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('membership_requests.view'));
        }

        parent::$data['info'] = $member;
        return view('admin.membership_requests.edit', parent::$data);
    }

    public function postEdit(Request $request, $id, MembershipService $service)
    {
        $member = $this->findMember($id);
        if (!$member) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('membership_requests.view'));
        }

        $input = [
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'phone' => trim((string) $request->input('phone')) ?: null,
            'username' => trim((string) $request->input('username')) ?: null,
            'notes' => trim((string) $request->input('notes')) ?: null,
            'membership_status' => (string) $request->input('membership_status'),
            'rejection_reason' => trim((string) $request->input('rejection_reason')) ?: null,
        ];

        $validator = Validator::make($input, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:members,email,' . $member->id,
            'phone' => 'nullable|string|max:50',
            'username' => 'nullable|string|max:100|regex:/^[A-Za-z0-9._-]+$/|unique:members,username,' . $member->id,
            'notes' => 'nullable|string|max:2000',
            'membership_status' => 'required|in:pending,approved,rejected',
            'rejection_reason' => 'nullable|string|max:1000',
        ], [
            'username.regex' => 'اسم المستخدم يجب أن يكون بالأحرف الإنجليزية والأرقام فقط.',
            'username.unique' => 'اسم المستخدم مستخدم لعضو آخر.',
            'email.unique' => 'البريد مستخدم لعضو آخر.',
        ]);
        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('membership_requests.edit', ['id' => $id]))->withInput();
        }

        $hadPassword = trim((string) $member->getRawOriginal('password')) !== '';
        $member->fill($input);
        if ($input['membership_status'] === 'approved' && !$hadPassword) {
            $access = $service->grantPermanentAccess(
                $member,
                (int) auth('admin')->id(),
                null,
                $member->username
            );
            $request->session()->flash('member_access', $access);
            $request->session()->flash('success', $access['mailed']
                ? 'تم حفظ بيانات العضو وإرسال اسم المستخدم وكلمة المرور الدائمة.'
                : 'تم حفظ بيانات العضو وإنشاء كلمة مرور دائمة. تعذّر إرسال البريد، انسخ البيانات أدناه.');
            return redirect(route('membership_requests.view'));
        }

        if ($input['membership_status'] === 'approved') {
            if (!$member->username) {
                $member->username = Member::generateUniqueUsername($member->name);
            }
            $member->rejection_reason = null;
            $member->approved_by = auth('admin')->id();
            $member->approved_at = $member->approved_at ?: now();
        }
        $member->save();
        $request->session()->flash('success', 'تم حفظ بيانات العضو');

        return redirect(route('membership_requests.view'));
    }

    public function getPassword(Request $request, $id)
    {
        $member = $this->findMember($id);
        if (!$member) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('membership_requests.view'));
        }

        parent::$data['info'] = $member;
        return view('admin.membership_requests.password', parent::$data);
    }

    public function postPassword(Request $request, $id, MembershipService $service)
    {
        $member = $this->findMember($id);
        if (!$member) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('membership_requests.view'));
        }

        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:8|max:64|confirmed',
        ], [
            'password.required' => 'أدخل كلمة المرور الجديدة.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);
        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('membership_requests.password', ['id' => $id]))->withInput();
        }

        $plain = (string) $request->input('password');
        if (!$member->username) {
            $member->username = Member::generateUniqueUsername($member->name);
        }
        $member->password = Hash::make($plain);
        $member->must_change_password = false;
        if ($member->membership_status !== 'approved') {
            $member->membership_status = 'approved';
            $member->rejection_reason = null;
            $member->approved_by = auth('admin')->id();
            $member->approved_at = $member->approved_at ?: now();
        }
        $member->save();

        $message = 'تم حفظ كلمة المرور الدائمة. يمكن للعضو الدخول بها دون إجباره على تغييرها.';
        if ($request->boolean('send_email')) {
            $mail = $service->sendApprovedMail($member, $plain);
            $message = $mail['ok']
                ? 'تم حفظ كلمة المرور الدائمة وإرسال اسم المستخدم وكلمة المرور إلى بريد العضو.'
                : 'تم حفظ كلمة المرور الدائمة، وتعذّر إرسال البريد: ' . ($mail['error'] ?: '');
            $request->session()->flash($mail['ok'] ? 'success' : 'warning', $message);
        } else {
            $request->session()->flash('success', $message);
        }

        return redirect(route('membership_requests.view'));
    }

    public function postDelete(Request $request)
    {
        $member = $this->findMember((string) $request->get('id'));
        if (!$member) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        $member->email = 'deleted.' . $member->id . '.' . substr(md5((string) $member->email), 0, 10) . '@members.invalid';
        $member->username = 'del' . $member->id . bin2hex(random_bytes(3));
        $member->save();
        $member->delete();

        return response()->json(['status' => 'success', 'message' => 'تم حذف العضو']);
    }

    public function postApprove(Request $request, MembershipService $service)
    {
        $member = $this->findMember((string) $request->get('id'));
        if (!$member) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        if ($member->membership_status === 'approved' && $member->username && $member->getRawOriginal('password')) {
            return response()->json([
                'status' => 'success',
                'message' => 'العضوية مقبولة مسبقاً ولديها بيانات دخول. استخدم «إرسال كلمة مرور دائمة» لإنشاء كلمة جديدة.',
                'username' => $member->username,
                'password' => null,
                'mailed' => false,
            ]);
        }

        $access = $service->grantPermanentAccess($member, (int) auth('admin')->id());

        return response()->json([
            'status' => 'success',
            'message' => $access['mailed']
                ? 'تمت الموافقة وأُرسلت بيانات الدخول الدائمة إلى بريد العضو.'
                : 'تمت الموافقة وأُنشئت بيانات دخول دائمة. تعذّر إرسال البريد، انسخها من النافذة.',
            'username' => $access['username'],
            'password' => $access['password'],
            'mailed' => $access['mailed'],
            'mail_error' => $access['mail_error'],
        ]);
    }

    public function postReject(Request $request, MembershipService $service)
    {
        $member = $this->findMember((string) $request->get('id'));
        if (!$member) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'nullable|string|max:1000',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()]);
        }

        $service->reject($member, (int) auth('admin')->id(), $request->get('reason'));

        return response()->json(['status' => 'success', 'message' => 'تم رفض طلب العضوية']);
    }

    public function postCredentials(Request $request, MembershipService $service)
    {
        $member = $this->findMember((string) $request->get('id'));
        if (!$member) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        $access = $service->grantPermanentAccess($member, (int) auth('admin')->id(), null, $member->username);

        return response()->json([
            'status' => 'success',
            'message' => $access['mailed']
                ? 'أُرسل اسم المستخدم وكلمة المرور الدائمة إلى بريد العضو. كلمة المرور السابقة لم تعد تعمل.'
                : 'حُفظت كلمة المرور الدائمة وتعذّر إرسال البريد. انسخ البيانات من النافذة. كلمة المرور السابقة لم تعد تعمل.',
            'username' => $access['username'],
            'password' => $access['password'],
            'mailed' => $access['mailed'],
            'mail_error' => $access['mail_error'],
        ]);
    }

    private function findMember(string $encrypted): ?Member
    {
        try {
            $id = Crypt::decrypt($encrypted);
        } catch (DecryptException $e) {
            return null;
        }

        return Member::find($id);
    }
}
