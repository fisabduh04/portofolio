<?php

namespace App\Http\Middleware;

use App\Models\Dokumen;
use App\Models\Pegawai;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class RestrictTreasurerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->is_active && $user->role->isPayrollOnly() && $user->pegawai_id !== null) {
            $employee = $request->route('pegawai');
            $employeeId = $employee instanceof Pegawai ? $employee->id : $employee;
            $document = $request->route('dokumen');
            $ownProfile = $request->routeIs('pegawai.edit', 'pegawai.update', 'pegawai.dokumen.*')
                && (int) $employeeId === (int) $user->pegawai_id;
            $ownDocument = $request->routeIs('dokumen.preview', 'dokumen.download')
                && $document instanceof Dokumen && (int) $document->pegawai_id === (int) $user->pegawai_id;
            // Pengecualian hanya untuk layanan diri; policy dan scoped binding tetap diperiksa sesudahnya.
            if ($ownProfile || $ownDocument) {
                return $next($request);
            }
        }

        if (Gate::allows('access-school-modules')) {
            return $next($request);
        }

        if ($request->routeIs('dashboard.index')) {
            return redirect()->route('attendance.payroll.index');
        }

        abort_unless($request->routeIs('attendance.payroll.index', 'attendance.payroll.slip'), 403);

        return $next($request);
    }
}
