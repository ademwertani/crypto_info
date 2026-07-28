<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Renders the themed/translated view side of the member-facing auth pages.
 * Fortify (guard: 'member') owns every POST/PUT action route — see
 * config/fortify.php ('views' => false) and routes/web.php.
 */
class AuthViewController extends Controller
{
    public function login(): View
    {
        return view('auth.login', ['seo' => $this->seo(__('auth.login_title'))]);
    }

    public function register(): View
    {
        return view('auth.register', ['seo' => $this->seo(__('auth.register_title'))]);
    }

    public function forgotPassword(): View
    {
        return view('auth.forgot-password', ['seo' => $this->seo(__('auth.forgot_password_title'))]);
    }

    public function resetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'seo' => $this->seo(__('auth.reset_password_title')),
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function verifyEmailNotice(): View
    {
        return view('auth.verify-email', ['seo' => $this->seo(__('auth.verify_email_title'))]);
    }

    private function seo(string $title): SeoService
    {
        $seo = new SeoService;
        $seo->title = $title.' | CryptoInfo';
        $seo->robots = 'noindex,nofollow';

        return $seo;
    }
}
