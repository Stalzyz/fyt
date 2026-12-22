<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LoggedHistory;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        if (!file_exists(setup())) {
            header('location:install');
            die;
        }

        $user=\App\Models\User::find(1);
        \App::setLocale($user->lang ?? 'en');

        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @param  \App\Http\Requests\Auth\LoginRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        $google_recaptcha = getSettingsValByName('google_recaptcha');
        if($google_recaptcha == 'on')
        {
            $validation['g-recaptcha-response'] = 'required|captcha';
        }else{
            $validation = [];
        }
        $this->validate($request, $validation);

        $request->authenticate();
        $request->session()->regenerate();
        $loginUser = Auth::user();
        if($loginUser->is_active == 0)
        {
            auth()->logout();
            return redirect()->route('login')->with('error', __('Your account is temporarily inactive. Please contact your administrator to reactivate your account.'));
        }
        if ($loginUser->type === 'trainee' && ! $loginUser->hasPackageFeature('enabled_member_portal')) {
            auth()->logout();
            return redirect()->route('login')->with('error', __('Member self-service portal is not enabled on this gym’s current package. Please contact your gym desk.'));
        }
        if ($loginUser->type === 'owner'
            && getSettingsValByIdName(1, 'owner_email_verification') === 'on'
            && empty($loginUser->email_verified_at)
        ) {
            auth()->logout();
            return redirect()->route('login')->with('error', __('Verification required: Please check your email to verify your account before continuing.'));
        }
        userLoggedHistory();
        if ($loginUser->type == 'owner') {
            $subStatus = $loginUser->subscriptionStatus();
            if ($subStatus['is_expired']) {
                return redirect()->intended(RouteServiceProvider::HOME)->with('error', __('Your trial or subscription plan has ended. Please renew or upgrade your plan to continue adding members and outlets.'));
            }
        }
        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
