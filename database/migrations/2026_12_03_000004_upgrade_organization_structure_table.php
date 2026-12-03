<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('organization_structure')) {
            Schema::create('organization_structure', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->unsignedBigInteger('gtk_id')->nullable()->index();
                $table->string('name', 160)->nullable();
                $table->string('position', 160);
                $table->string('nip', 60)->nullable();
                $table->string('photo', 255)->nullable();
                $table->integer('order_index')->default(0);
                $table->string('branch_side', 20)->default('center');
                $table->string('connector_from', 20)->default('bottom');
                $table->double('position_x')->nullable();
                $table->double('position_y')->nullable();
                $table->string('status', 20)->default('Active');
                $table->timestamps();
            });
        } else {
            Schema::table('organization_structure', function (Blueprint $table) {
                if (!Schema::hasColumn('organization_structure', 'parent_id')) {
                    $table->unsignedBigInteger('parent_id')->nullable()->index()->after('id');
                }
                if (!Schema::hasColumn('organization_structure', 'gtk_id')) {
                    $table->unsignedBigInteger('gtk_id')->nullable()->index()->after('parent_id');
                }
                if (!Schema::hasColumn('organization_structure', 'nip')) {
                    $table->string('nip', 60)->nullable()->after('position');
                }
                if (!Schema::hasColumn('organization_structure', 'branch_side')) {
                    $table->string('branch_side', 20)->default('center')->after('order_index');
                }
                if (!Schema::hasColumn('organization_structure', 'connector_from')) {
                    $table->string('connector_from', 20)->default('bottom')->after('branch_side');
                }
                if (!Schema::hasColumn('organization_structure', 'position_x')) {
                    $table->double('position_x')->nullable()->after('connector_from');
                }
                if (!Schema::hasColumn('organization_structure', 'position_y')) {
                    $table->double('position_y')->nullable()->after('position_x');
                }
            });
        }

        // Seed starter nodes from existing school leadership data ONLY when table is empty
        if (DB::table('organization_structure')->count() === 0) {
            $now = now();
            $kepsekName = null;
            $kepsekGtkId = null;
            $kepsekNip = null;
            $kepsekPhoto = null;

            if (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan') && Schema::hasTable('gtk')) {
                $ks = DB::table('gtk_tugas as gt')
                    ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                    ->join('gtk as g', 'g.id', '=', 'gt.gtk_id')
                    ->whereRaw("LOWER(tt.nama_tugas) LIKE '%kepala sekolah%' AND LOWER(tt.nama_tugas) NOT LIKE '%wakil%'")
                    ->select('g.id', 'g.nama', 'g.nip', 'g.foto')
                    ->first();
                if ($ks) {
                    $kepsekGtkId = (int) $ks->id;
                    $kepsekName = $ks->nama;
                    $kepsekNip = $ks->nip;
                    $kepsekPhoto = $ks->foto;
                }
            }
            if (!$kepsekName && Schema::hasTable('welcome_speech')) {
                $ws = DB::table('welcome_speech')->orderByDesc('id')->first();
                if ($ws && !empty($ws->name)) {
                    $kepsekName = $ws->name;
                    $kepsekPhoto = $ws->photo ?? null;
                }
            }

            $rootId = DB::table('organization_structure')->insertGetId([
                'parent_id' => null,
                'gtk_id' => $kepsekGtkId,
                'name' => $kepsekName ?: 'Kepala Sekolah',
                'position' => 'Kepala Sekolah',
                'nip' => $kepsekNip,
                'photo' => $kepsekPhoto,
                'order_index' => 1,
                'branch_side' => 'center',
                'connector_from' => 'bottom',
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Komite Sekolah (samping kanan kepala sekolah — garis koordinasi)
            DB::table('organization_structure')->insert([
                'parent_id' => $rootId,
                'gtk_id' => null,
                'name' => 'Ketua Komite Sekolah',
                'position' => 'Komite Sekolah',
                'nip' => null,
                'photo' => null,
                'order_index' => 1,
                'branch_side' => 'left',
                'connector_from' => 'right',
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Auto-add Wakasek & Kepala TU from gtk_tugas if present
            if (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan') && Schema::hasTable('gtk')) {
                $leaders = DB::table('gtk_tugas as gt')
                    ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                    ->join('gtk as g', 'g.id', '=', 'gt.gtk_id')
                    ->whereRaw("(LOWER(tt.nama_tugas) LIKE '%wakil kepala%' OR LOWER(tt.nama_tugas) LIKE '%wakasek%' OR LOWER(tt.nama_tugas) LIKE '%kepala tata usaha%' OR LOWER(tt.nama_tugas) LIKE '%kepala lab%' OR LOWER(tt.nama_tugas) LIKE '%kepala perpus%')")
                    ->select('g.id as gtk_id', 'g.nama', 'g.nip', 'g.foto', 'tt.nama_tugas')
                    ->orderBy('tt.nama_tugas')
                    ->get();

                $order = 2;
                $seen = [];
                foreach ($leaders as $ld) {
                    $key = $ld->gtk_id . '|' . strtolower(trim($ld->nama_tugas));
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $isTu = str_contains(strtolower($ld->nama_tugas), 'tata usaha');
                    DB::table('organization_structure')->insert([
                        'parent_id' => $rootId,
                        'gtk_id' => (int) $ld->gtk_id,
                        'name' => $ld->nama,
                        'position' => trim($ld->nama_tugas),
                        'nip' => $ld->nip,
                        'photo' => $ld->foto,
                        'order_index' => $order++,
                        'branch_side' => $isTu ? 'right' : 'center',
                        'connector_from' => $isTu ? 'left' : 'bottom',
                        'status' => 'Active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Add "Struktur Organisasi" to public navbar menus under "Halaman" (if not present yet)
        if (Schema::hasTable('menus')) {
            $exists = DB::table('menus')
                ->whereRaw("LOWER(url) IN ('struktur-organisasi', '/struktur-organisasi', 'profil/struktur-organisasi')")
                ->exists();
            if (!$exists) {
                $halamanParent = DB::table('menus')
                    ->where('parent_id', 0)
                    ->where('status', 'Active')
                    ->whereRaw("LOWER(name) LIKE '%halaman%'")
                    ->value('id');
                $parentId = (int) ($halamanParent ?: 0);
                $maxOrder = (int) DB::table('menus')->where('parent_id', $parentId)->max('order_index');
                $payload = [
                    'parent_id' => $parentId,
                    'name' => 'Struktur Organisasi',
                    'url' => 'struktur-organisasi',
                    'order_index' => $maxOrder + 1,
                    'target' => '_self',
                    'status' => 'Active',
                ];
                if (Schema::hasColumn('menus', 'created_at')) {
                    $payload['created_at'] = now();
                }
                if (Schema::hasColumn('menus', 'updated_at')) {
                    $payload['updated_at'] = now();
                }
                DB::table('menus')->insert($payload);
                try {
                    Cache::forget('global_school_data');
                } catch (\Throwable) {
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive rollback: keep existing organization_structure data intact
    }
};
