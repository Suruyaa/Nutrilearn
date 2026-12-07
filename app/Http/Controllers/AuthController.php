<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NutritionNewsService;
use App\Services\UymAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLanding(NutritionNewsService $newsService)
    {
        $newsCategories = $newsService->categories();
        $newsItems = $newsService->getLatestNews('gizi');

        return view('landing', compact('newsCategories', 'newsItems'));
    }

    public function showLogin(NutritionNewsService $newsService)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        $allowedDomains = config('nutrilearn.auth.allowed_email_domains', ['uym.ac.id']);
        $googleConfigured = trim((string) config('nutrilearn.auth.google.client_id')) !== ''
            && trim((string) config('nutrilearn.auth.google.client_secret')) !== '';
        $newsCategories = $newsService->categories();
        $newsItems = $newsService->getLatestNews('gizi');

        return view('auth.login', compact('allowedDomains', 'googleConfigured', 'newsCategories', 'newsItems'));
    }

    public function news(Request $request, NutritionNewsService $newsService)
    {
        $category = (string) $request->query('category', 'gizi');

        return response()->json([
            'category' => array_key_exists($category, NutritionNewsService::CATEGORIES) ? $category : 'gizi',
            'items' => $newsService->getLatestNews($category),
        ]);
    }

    /**
     * Redirect user to Google OAuth 2.0 consent screen with CSRF state protection.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $clientId = trim((string) config('nutrilearn.auth.google.client_id'));
        if ($clientId === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Login Google belum dikonfigurasi (GOOGLE_CLIENT_ID belum diisi di .env).',
            ]);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $redirectUri = trim((string) config('nutrilearn.auth.google.redirect_uri'))
            ?: route('auth.google.callback');

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ];

        $domains = config('nutrilearn.auth.allowed_email_domains', []);
        if (!empty($domains)) {
            $params['hd'] = $domains[0];
        }

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    }

    /**
     * Handle Google OAuth 2.0 callback, verify state + email_verified + campus domain, then JIT login.
     */
    public function handleGoogleCallback(Request $request, UymAuthService $uymAuth): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $actualState = (string) $request->query('state', '');

        if ($expectedState === '' || !hash_equals($expectedState, $actualState)) {
            return redirect()->route('login')->withErrors([
                'google' => 'Sesi login Google tidak valid atau kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('login')->withErrors([
                'google' => 'Autentikasi Google dibatalkan.',
            ]);
        }

        $clientId = trim((string) config('nutrilearn.auth.google.client_id'));
        $clientSecret = trim((string) config('nutrilearn.auth.google.client_secret'));
        $redirectUri = trim((string) config('nutrilearn.auth.google.redirect_uri'))
            ?: route('auth.google.callback');

        $tokenResp = Http::timeout(15)->asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (!$tokenResp->successful() || !$tokenResp->json('access_token')) {
            return redirect()->route('login')->withErrors([
                'google' => 'Gagal memverifikasi token Google. Pastikan GOOGLE_CLIENT_SECRET dan Redirect URI sesuai.',
            ]);
        }

        $userInfoResp = Http::timeout(15)
            ->withToken($tokenResp->json('access_token'))
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (!$userInfoResp->successful()) {
            return redirect()->route('login')->withErrors([
                'google' => 'Gagal mengambil profil akun Google.',
            ]);
        }

        $info = $userInfoResp->json();
        $email = strtolower(trim((string) ($info['email'] ?? '')));
        $emailVerified = (bool) ($info['email_verified'] ?? false);
        $name = trim((string) ($info['name'] ?? ''));
        $sub = trim((string) ($info['sub'] ?? ''));

        if ($email === '' || !$emailVerified) {
            return redirect()->route('login')->withErrors([
                'google' => 'Email Google Anda belum terverifikasi.',
            ]);
        }

        if (!$uymAuth->isAllowedCampusEmail($email)) {
            $domains = implode(', @', config('nutrilearn.auth.allowed_email_domains', ['uym.ac.id']));
            return redirect()->route('login')->withErrors([
                'google' => "Akses ditolak. Gunakan email resmi kampus (@{$domains}), bukan email pribadi.",
            ]);
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->update([
                'name' => $name ?: $user->name,
                'uym_external_id' => $sub ?: $user->uym_external_id,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
        } else {
            $localPart = explode('@', $email)[0];
            $user = User::create([
                'username' => $localPart,
                'name' => $name ?: $localPart,
                'email' => $email,
                'role' => 'mahasiswa',
                'prodi' => 'Ilmu Gizi',
                'auth_provider' => 'google',
                'uym_external_id' => $sub ?: null,
                'email_verified_at' => now(),
                'password' => Str::random(32),
            ]);
        }

        $this->startSingleSession($request, $user);

        return redirect()->intended(route('home'));
    }

    /**
     * Local fallback login (for seeded Admin/Dosen/Dev accounts).
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identity' => 'required|string|max:150',
            'password' => 'required|string',
        ]);

        $identity = trim($validated['identity']);
        $user = filter_var($identity, FILTER_VALIDATE_EMAIL)
            ? User::where('email', strtolower($identity))->first()
            : User::where('username', $identity)->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return back()
                ->withErrors(['identity' => 'Email/NIM atau kata sandi tidak sesuai.'])
                ->onlyInput('identity');
        }

        $this->startSingleSession($request, $user);

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user && $user->active_session_id === $request->session()->getId()) {
            $user->forceFill(['active_session_id' => null])->save();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Enforce single active device per account and 24-hour idle expiry (no permanent remember cookie).
     */
    private function startSingleSession(Request $request, User $user): void
    {
        Auth::login($user, false);
        $request->session()->regenerate();
        $newSessionId = $request->session()->getId();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $newSessionId)
                ->delete();
        }

        $user->forceFill([
            'active_session_id' => $newSessionId,
            'remember_token' => null,
        ])->save();
    }
}
