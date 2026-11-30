<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => array_merge($this->passwordRules(), ['confirmed']),
        ])->validate();

        $user->getConnection()->transaction(function () use ($user, $input): void {
            $user->forceFill([
                'password' => Hash::make($input['password']),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('account_email_changes')->whereNull('confirmed_at')->whereNull('cancelled_at')
                ->where(fn ($query) => $query->where('user_id', $user->id)->orWhere('requested_by', $user->id))
                ->update(['cancelled_at' => now(), 'updated_at' => now()]);

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)->delete();
            }
        });

        Log::info('Password akun dipulihkan dan sesi lama dicabut', ['user_id' => $user->id]);
    }
}
