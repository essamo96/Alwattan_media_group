<?php

namespace App\Http\Controllers\Admin;

use App\Models\MailSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class MailSettingsController extends AdminController
{
    const UPDATE_SUCCESS = 'نجاح، تم حفظ إعدادات البريد';
    const EXECUTION_ERROR = 'عذراً، حدث خطأ أثناء تنفيذ العملية';

    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'mail_settings';
    }

    public function getIndex()
    {
        parent::$data['info'] = MailSetting::orderBy('id')->first() ?: new MailSetting([
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
            'is_active' => true,
        ]);
        return view('admin.mail_settings.view', parent::$data);
    }

    public function postIndex(Request $request)
    {
        $data = $request->only([
            'host', 'port', 'username', 'encryption', 'from_address', 'from_name',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['port'] = (int) ($data['port'] ?? 587);

        $validator = Validator::make($data, [
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'required|email',
            'encryption' => 'required|in:tls,ssl,null',
            'from_address' => 'required|email',
            'from_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('mail_settings.view'))->withInput();
        }

        if ($data['encryption'] === 'null') {
            $data['encryption'] = null;
        }

        $info = MailSetting::orderBy('id')->first() ?: new MailSetting();
        $info->fill($data);

        if ($request->filled('password')) {
            $info->password = $request->get('password');
        }

        if ($info->save()) {
            Cache::forget('mail_settings.active');
            $request->session()->flash('success', self::UPDATE_SUCCESS);
            return redirect(route('mail_settings.view'));
        }

        $request->session()->flash('danger', self::EXECUTION_ERROR);
        return redirect(route('mail_settings.view'))->withInput();
    }

    public function postTest(Request $request)
    {
        $to = $request->get('test_email') ?: auth('admin')->user()->email;
        if (!$to) {
            return response()->json(['status' => 'error', 'message' => 'أدخل بريداً للاختبار']);
        }

        try {
            Mail::raw('Alwattan SMTP test / اختبار إعدادات البريد — ' . now(), function ($message) use ($to) {
                $message->to($to)->subject('SMTP Test — Alwattan');
            });
            return response()->json(['status' => 'success', 'message' => 'تم إرسال رسالة الاختبار إلى ' . $to]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
