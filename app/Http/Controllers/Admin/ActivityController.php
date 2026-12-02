<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    public function index(Request $request, ?string $roleFilter = null)
    {
        $query = DB::table('activity_logs')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
            ->select('activity_logs.*', 'users.name as user_name', 'users.email as user_email');

        $activeRole = $roleFilter ?: $request->input('role');
        if ($activeRole) {
            $query->whereRaw('LOWER(activity_logs.role) = ?', [strtolower($activeRole)]);
        }

        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('activity_logs.action', 'like', "%{$kw}%")
                  ->orWhere('activity_logs.description', 'like', "%{$kw}%")
                  ->orWhere('users.name', 'like', "%{$kw}%")
                  ->orWhere('activity_logs.ip_address', 'like', "%{$kw}%");
            });
        }

        $logs = $query->orderBy('activity_logs.id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.system.activity', [
            'title' => $roleFilter === 'GTK' ? 'Aktivitas GTK' : 'Riwayat Aktivitas Sistem',
            'logs' => $logs,
            'roleFilter' => $roleFilter,
            'selectedRole' => $activeRole,
            'keyword' => $request->keyword,
        ]);
    }

    public function gtk(Request $request)
    {
        return $this->index($request, 'GTK');
    }

    public function clearLogs(Request $request)
    {
        $days = (int) $request->input('days', 30);
        if ($days <= 0) {
            DB::table('activity_logs')->delete();
            return redirect()->back()->with('success', 'Seluruh riwayat aktivitas berhasil dibersihkan.');
        }

        $deleted = DB::table('activity_logs')->where('created_at', '<', now()->subDays($days))->delete();
        return redirect()->back()->with('success', "{$deleted} log aktivitas lebih lama dari {$days} hari berhasil dihapus.");
    }
}
