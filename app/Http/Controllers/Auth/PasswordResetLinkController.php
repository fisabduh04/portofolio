<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePasswordRecoveryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public function store(StorePasswordRecoveryRequest $request): JsonResponse|RedirectResponse
    {
        try {
            Password::broker(config('fortify.passwords'))->sendResetLink($request->safe()->only('email'));
        } catch (Throwable $exception) {
            Log::warning('Pengiriman petunjuk pemulihan akun gagal', ['exception_type' => $exception::class]);
        }

        // Respons tidak mengungkap apakah akun ada, aktif, atau sedang terkena jeda pengiriman.
        $message = 'Jika akun memenuhi syarat, petunjuk pemulihan akan dikirim ke email tersebut.';

        return $request->wantsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }
}
