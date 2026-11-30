<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $accounts = DB::table('users')->orderBy('id')->lockForUpdate()->get(['id', 'pegawai_id', 'email']);
            $employees = DB::table('pegawais')->lockForUpdate()->pluck('email', 'id');
            $desired = [];
            $occupied = [];
            $employeeAccounts = [];
            $normalizedEmployees = [];
            foreach ($accounts as $account) {
                $email = $account->email;
                if ($account->pegawai_id !== null) {
                    $email = $employees->get($account->pegawai_id);
                    $email = is_string($email) ? strtolower(trim($email)) : null;
                    if (! is_string($email) || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new LogicException('Sinkronisasi dibatalkan: email pegawai untuk akun '.$account->id.' belum valid.');
                    }
                    if (isset($employeeAccounts[$account->pegawai_id])) {
                        throw new LogicException('Sinkronisasi dibatalkan: satu pegawai terhubung ke beberapa akun.');
                    }
                    $employeeAccounts[$account->pegawai_id] = $account->id;
                    if ($email !== $employees->get($account->pegawai_id)) {
                        $normalizedEmployees[$account->pegawai_id] = $email;
                    }
                }
                if ($email !== null) {
                    $key = strtolower(trim($email));
                    if (isset($occupied[$key])) {
                        throw new LogicException('Sinkronisasi dibatalkan: email akun '.$account->id.' berbenturan dengan akun '.$occupied[$key].'.');
                    }
                    $occupied[$key] = $account->id;
                }
                if ($account->pegawai_id !== null && $email !== $account->email) {
                    $desired[$account->id] = $email;
                }
            }

            foreach ($normalizedEmployees as $id => $email) {
                DB::table('pegawais')->where('id', $id)->update(['email' => $email]);
            }

            // Kosongkan hanya akun yang berubah agar pertukaran email tidak berbenturan sementara.
            if ($desired !== []) {
                DB::table('users')->whereIn('id', array_keys($desired))->update(['email' => null]);
                foreach ($desired as $id => $email) {
                    DB::table('users')->where('id', $id)->update(['email' => $email]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Email lama yang tidak sinkron tidak dapat dipulihkan melalui rollback.');
    }
};
