<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountEmailChangeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AccountEmailChangeController extends Controller
{
    public function show(string $change, #[\SensitiveParameter] string $token, AccountEmailChangeService $service): Response
    {
        $pending = $service->pending($change, $token);

        return $this->page(['pending' => $pending, 'confirmed' => false, 'confirmationUrl' => rtrim(config('app.url'), '/').route('account-email.confirm', compact('change', 'token'), false)]);
    }

    public function store(Request $request, string $change, #[\SensitiveParameter] string $token, AccountEmailChangeService $service): Response
    {
        $account = $service->confirm($change, $token);
        if ($request->user()?->id === $account->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->page(['pending' => null, 'confirmed' => true, 'confirmationUrl' => null]);
    }

    /** @param array<string, mixed> $data */
    private function page(array $data): Response
    {
        return response()->view('login.confirm-email-change', $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    }
}
