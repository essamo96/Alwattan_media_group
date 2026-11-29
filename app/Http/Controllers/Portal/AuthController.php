<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('portal.auth.register');
    }

    public function register(Request $request, MembershipService $service)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:members,email',
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $member = $service->submitRequest($validator->validated());

        return redirect()->route('portal.register')
            ->with('membership_submitted', [
                'name' => $member->name,
                'email' => $member->email,
            ]);
    }

    public function showLogin()
    {
        return view('portal.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::guard('member')->attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'membership_status' => 'approved',
        ], $remember)) {
            $request->session()->regenerate();
            return redirect()->intended(route('portal.dashboard'));
        }

        return back()->withInput($request->only('username', 'remember'))
            ->with('danger', trans('portal.login.failed'));
    }

    public function logout(Request $request)
    {
        $locale = $request->session()->get('locale');
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($locale) {
            $request->session()->put('locale', $locale);
        }
        return redirect()->route('portal.login')
            ->with('success', trans('portal.login.logged_out'));
    }

    public function showChangePassword()
    {
        return view('portal.auth.change-password');
    }

    public function changePassword(Request $request)
    {
        // Explicit redirect (not back()): while must_change_password is set, "back" can be another
        // portal page that bounces here again, and that extra hop would swallow the error messages.
        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'أدخل كلمة المرور الجديدة.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق، أعد كتابتها في الحقلين.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('portal.password.change')->withErrors($validator);
        }

        $member = auth('member')->user();
        $member->password = Hash::make($request->password);
        $member->must_change_password = false;
        $member->save();

        return redirect()->route('portal.dashboard')
            ->with('success', 'تم تغيير كلمة المرور بنجاح.');
    }
}
