<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UtilityController extends Controller
{
    private function forgetPublicCache(): void
    {
        $keys = [
            'global_school_data',
            'global_ppdb_setting',
            'app_chat_enabled',
            'app_maintenance_settings',
            'public_sitemap_xml_v1',
        ];
        foreach ($keys as $key) {
            try {
                Cache::forget($key);
            } catch (\Throwable) {
            }
        }
    }

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'general');
        if ($tab === 'menus') {
            $tab = 'menu';
        }

        $settings = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('value', 'setting_key')->toArray()
            : [];

        $allMenus = Schema::hasTable('menus')
            ? DB::table('menus')
                ->orderBy('order_index', 'asc')
                ->orderBy('id', 'asc')
                ->get()
            : collect();

        // Build clean 2-level hierarchy (Parent -> Submenus) matching smanben1
        $byId = $allMenus->keyBy('id');
        $menuTree = [];
        $usedIds = [];

        foreach ($allMenus as $m) {
            $pid = (int) ($m->parent_id ?? 0);
            if ($pid === 0 || ! $byId->has($pid)) {
                $subs = $allMenus
                    ->filter(fn ($sub) => (int) ($sub->parent_id ?? 0) === (int) $m->id)
                    ->sortBy([['order_index', 'asc'], ['id', 'asc']])
                    ->values()
                    ->map(function ($sub) use (&$usedIds) {
                        $usedIds[] = (int) $sub->id;

                        return [
                            'id' => (int) $sub->id,
                            'parent_id' => (int) $sub->parent_id,
                            'name' => (string) $sub->name,
                            'url' => (string) $sub->url,
                            'order_index' => (int) ($sub->order_index ?? 0),
                            'target' => (string) ($sub->target ?: '_self'),
                            'status' => (string) ($sub->status ?: 'Active'),
                        ];
                    })
                    ->all();

                $usedIds[] = (int) $m->id;
                $menuTree[] = [
                    'id' => (int) $m->id,
                    'parent_id' => 0,
                    'name' => (string) $m->name,
                    'url' => (string) $m->url,
                    'order_index' => (int) ($m->order_index ?? 0),
                    'target' => (string) ($m->target ?: '_self'),
                    'status' => (string) ($m->status ?: 'Active'),
                    'submenus' => $subs,
                ];
            }
        }

        // Fallback safety: include any deeper-nested item as root so nothing is ever hidden
        foreach ($allMenus as $m) {
            if (! in_array((int) $m->id, $usedIds, true)) {
                $menuTree[] = [
                    'id' => (int) $m->id,
                    'parent_id' => 0,
                    'name' => (string) $m->name,
                    'url' => (string) $m->url,
                    'order_index' => (int) ($m->order_index ?? 0),
                    'target' => (string) ($m->target ?: '_self'),
                    'status' => (string) ($m->status ?: 'Active'),
                    'submenus' => [],
                ];
            }
        }

        $parentMenus = $allMenus->filter(fn ($m) => (int) ($m->parent_id ?? 0) === 0)->values();

        $staticPages = Schema::hasTable('posts')
            ? DB::table('posts')
                ->whereIn('type', ['halaman', 'page'])
                ->where('status', 'Publish')
                ->select('id', 'title', 'slug')
                ->orderBy('title')
                ->get()
            : collect();

        $plainPasswordCount = (Schema::hasTable('users') && Schema::hasColumn('users', 'password_plain'))
            ? DB::table('users')->whereNotNull('password_plain')->where('password_plain', '!=', '')->count()
            : 0;

        $sklUploadedCount = 0;
        if (Schema::hasTable('kelulusan_siswa') && Schema::hasColumn('kelulusan_siswa', 'skl_file')) {
            $activeYearId = active_school_year()?->id;
            $sklUploadedCount = DB::table('kelulusan_siswa')
                ->whereNotNull('skl_file')
                ->where('skl_file', '!=', '')
                ->when($activeYearId, fn ($q) => $q->where(function ($w) use ($activeYearId) {
                    $w->where('school_year_id', $activeYearId)->orWhereNull('school_year_id');
                }))
                ->count();
        }

        return view('pages.admin.system.utility', [
            'title' => 'Utility & Pengaturan Aplikasi',
            'tab' => $tab,
            'settings' => $settings,
            'menus' => $allMenus,
            'menuTree' => $menuTree,
            'parentMenus' => $parentMenus,
            'staticPages' => $staticPages,
            'mobileApk' => app(\App\Services\MobileAppService::class)->getReleaseInfo(),
            'plainPasswordCount' => $plainPasswordCount,
            'sklUploadedCount' => $sklUploadedCount,
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->except(['_token', 'tab']);
        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['setting_key' => $key],
                ['value' => is_array($value) ? json_encode($value) : (string) $value]
            );
        }

        $this->forgetPublicCache();

        return redirect()->back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function toggleMaintenance(Request $request)
    {
        $status = $request->boolean('maintenance_mode') ? '1' : '0';
        $message = $request->input('maintenance_message', 'Website sedang dalam pemeliharaan sistem. Mohon kembali beberapa saat lagi.');

        DB::table('settings')->updateOrInsert(['setting_key' => 'maintenance_mode'], ['value' => $status]);
        DB::table('settings')->updateOrInsert(['setting_key' => 'maintenance_message'], ['value' => $message]);

        Cache::forget('app_maintenance_settings');
        $this->forgetPublicCache();

        return redirect()->route('admin.utility.index', ['tab' => 'maintenance'])
            ->with('success', $status === '1' ? 'Mode Maintenance diaktifkan.' : 'Mode Maintenance dinonaktifkan.');
    }

    public function storeMenu(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:120',
            'url' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|min:0',
            'order_index' => 'nullable|integer',
            'target' => 'nullable|in:_self,_blank',
        ]);

        $parentId = (int) ($v['parent_id'] ?? 0);
        $orderIndex = $request->filled('order_index')
            ? (int) $v['order_index']
            : ((int) DB::table('menus')->where('parent_id', $parentId)->max('order_index') + 1);

        $payload = [
            'parent_id' => $parentId,
            'name' => trim($v['name']),
            'url' => trim($v['url']),
            'order_index' => $orderIndex,
            'target' => $v['target'] ?? '_self',
            'status' => 'Active',
        ];
        if (Schema::hasColumn('menus', 'created_at')) {
            $payload['created_at'] = now();
        }
        if (Schema::hasColumn('menus', 'updated_at')) {
            $payload['updated_at'] = now();
        }

        DB::table('menus')->insert($payload);
        $this->forgetPublicCache();

        return redirect()->route('admin.utility.index', ['tab' => 'menu'])->with('success', 'Menu navigasi berhasil ditambahkan.');
    }

    public function updateMenu(Request $request, int $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:120',
            'url' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|min:0',
            'order_index' => 'nullable|integer',
            'target' => 'nullable|in:_self,_blank',
            'status' => 'required|in:Active,Inactive',
        ]);

        $parentId = (int) ($v['parent_id'] ?? 0);
        if ($parentId === $id) {
            $parentId = 0;
        }

        $payload = [
            'name' => trim($v['name']),
            'url' => trim($v['url']),
            'parent_id' => $parentId,
            'order_index' => (int) ($v['order_index'] ?? 0),
            'target' => $v['target'] ?? '_self',
            'status' => $v['status'],
        ];
        if (Schema::hasColumn('menus', 'updated_at')) {
            $payload['updated_at'] = now();
        }

        DB::table('menus')->where('id', $id)->update($payload);
        $this->forgetPublicCache();

        return redirect()->route('admin.utility.index', ['tab' => 'menu'])->with('success', 'Menu "' . $v['name'] . '" berhasil diperbarui.');
    }

    public function reorderMenus(Request $request)
    {
        $items = $request->input('items');
        if (! is_array($items)) {
            return response()->json(['ok' => false, 'message' => 'Format data urutan tidak valid.'], 422);
        }

        $hasUpdatedAt = Schema::hasColumn('menus', 'updated_at');

        DB::transaction(function () use ($items, $hasUpdatedAt) {
            foreach ($items as $entry) {
                $id = (int) ($entry['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $parentId = max(0, (int) ($entry['parent_id'] ?? 0));
                if ($parentId === $id) {
                    $parentId = 0;
                }
                $orderIndex = (int) ($entry['order_index'] ?? 0);

                $update = [
                    'parent_id' => $parentId,
                    'order_index' => $orderIndex,
                ];
                if ($hasUpdatedAt) {
                    $update['updated_at'] = now();
                }

                DB::table('menus')->where('id', $id)->update($update);
            }
        });

        $this->forgetPublicCache();

        return response()->json([
            'ok' => true,
            'message' => 'Urutan & hirarki menu publik berhasil disimpan.',
        ]);
    }

    public function toggleMenu($id)
    {
        $m = DB::table('menus')->where('id', $id)->first();
        if ($m) {
            $next = strtolower((string) ($m->status ?? '')) === 'active' ? 'Inactive' : 'Active';
            DB::table('menus')->where('id', $id)->update(['status' => $next]);
            $this->forgetPublicCache();
        }

        return redirect()->route('admin.utility.index', ['tab' => 'menu'])->with('success', 'Status menu berhasil diperbarui.');
    }

    public function deleteMenu($id)
    {
        DB::table('menus')->where('parent_id', $id)->update(['parent_id' => 0]);
        DB::table('menus')->where('id', $id)->delete();
        $this->forgetPublicCache();

        return redirect()->route('admin.utility.index', ['tab' => 'menu'])->with('success', 'Menu navigasi berhasil dihapus.');
    }

    public function clearCache(Request $request)
    {
        $tab = (string) $request->input('tab', 'general');
        if (!in_array($tab, ['general', 'maintenance', 'menu', 'mobile'], true)) {
            $tab = 'general';
        }

        $cleared = [];
        $failed = [];

        // 1. Explicit public & maintenance keys + application cache store
        $this->forgetPublicCache();
        try {
            Cache::flush();
            $cleared[] = 'Cache Aplikasi';
        } catch (\Throwable $e) {
            $failed[] = 'Cache Aplikasi (' . $e->getMessage() . ')';
        }

        // 2. Compiled Blade views (manual per-file cleanup so 1 root-owned file never blocks the rest)
        $viewsDeleted = 0;
        $viewsLocked = 0;
        $viewsDir = storage_path('framework/views');
        if (is_dir($viewsDir)) {
            foreach (glob($viewsDir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
                if (@unlink($file)) {
                    $viewsDeleted++;
                } else {
                    $viewsLocked++;
                }
            }
        }
        try {
            Artisan::call('view:clear');
        } catch (\Throwable) {
        }
        $cleared[] = $viewsDeleted > 0 ? "View Cache ({$viewsDeleted} file)" : 'View Cache';
        if ($viewsLocked > 0) {
            $failed[] = "{$viewsLocked} file view terkunci izin server (chown www:www)";
        }

        // 3. Config, route, event, and file cache commands (isolated so one failure cannot skip others)
        foreach (['config:clear' => 'Config', 'route:clear' => 'Route', 'event:clear' => 'Event', 'cache:clear' => 'Data Cache'] as $cmd => $label) {
            try {
                Artisan::call($cmd);
                $cleared[] = $label;
            } catch (\Throwable $e) {
                $failed[] = $label;
            }
        }

        // 4. Reset PHP OPcache if enabled on server (e.g. aaPanel PHP-FPM)
        if (function_exists('opcache_reset')) {
            try {
                if (@opcache_reset()) {
                    $cleared[] = 'OPcache';
                }
            } catch (\Throwable) {
            }
        }

        $summary = 'Berhasil membersihkan: ' . implode(', ', array_unique($cleared)) . '.';
        $redirect = redirect()->to('/admin/utility?tab=' . urlencode($tab));

        if (!empty($failed)) {
            return $redirect
                ->with('success', $summary)
                ->with('warning', 'Sebagian cache tidak dapat dihapus otomatis karena izin file: ' . implode(', ', array_unique($failed)) . '.');
        }

        return $redirect->with('success', $summary);
    }

    public function saveMobileApp(Request $request, \App\Services\MobileAppService $mobileAppService)
    {
        $validated = $request->validate([
            'version_code' => 'required|integer|min:1|max:999999',
            'version_name' => 'required|string|max:32',
            'changelog' => 'nullable|string|max:2000',
            'min_android' => 'nullable|string|max:60',
            'apk_file' => 'nullable|file|max:51200',
        ]);

        $apkFile = $request->file('apk_file');
        if ($apkFile !== null) {
            $ext = strtolower($apkFile->getClientOriginalExtension());
            if ($ext !== 'apk') {
                return redirect()->route('admin.utility.index', ['tab' => 'mobile'])
                    ->with('error', 'File yang diunggah harus berekstensi .apk');
            }
        }

        $mobileAppService->saveRelease([
            'version_code' => $validated['version_code'],
            'version_name' => $validated['version_name'],
            'changelog' => $validated['changelog'] ?? '',
            'min_android' => $validated['min_android'] ?? 'Android 7.0 (Nougat)',
            'force_update' => $request->has('force_update'),
        ], $apkFile);

        return redirect()->route('admin.utility.index', ['tab' => 'mobile'])
            ->with('success', 'Rilis Aplikasi Android (APK) berhasil disimpan. Aplikasi GTK & Siswa akan mengecek pembaruan ini secara otomatis.');
    }

    public function purgePlainPasswords()
    {
        Artisan::call('security:purge-plain-passwords');
        $out = trim(Artisan::output()) ?: 'Pembersihan kolom password_plain selesai.';
        return redirect()->back()->with('success', $out);
    }
}
