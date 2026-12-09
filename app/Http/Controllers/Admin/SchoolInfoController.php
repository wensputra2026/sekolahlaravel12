<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchoolInfoController extends Controller
{
    public function profil()
    {
        $school = DB::table('school_identity')->first();
        return view('pages.admin.info.profil', [
            'title' => 'Profil & Identitas Sekolah',
            'school' => $school,
        ]);
    }

    public function updateProfil(Request $request)
    {
        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:150',
            'npsn' => 'nullable|string|max:50',
            'alamat' => 'nullable|string',
            'kecamatan' => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'telepon' => 'nullable|string',
            'website' => 'nullable|string',
            'nama_kepsek' => 'nullable|string',
            'nip_kepsek' => 'nullable|string',
            'visi' => 'nullable|string',
            'misi' => 'nullable|string',
            'logo' => 'nullable|image|max:4096',
            'favicon' => 'nullable|image|max:2048',
            'ttd_kepsek' => 'nullable|image|max:4096',
        ]);

        unset($validated['logo'], $validated['favicon'], $validated['ttd_kepsek']);

        foreach (['logo' => 'school', 'favicon' => 'school', 'ttd_kepsek' => 'school'] as $field => $sub) {
            if ($request->hasFile($field)) {
                $dir = public_path('uploads/' . $sub);
                $maxW = $field === 'favicon' ? 256 : 800;
                $name = \App\Services\ImageOptimizationService::store($request->file($field), $dir, time() . '_' . $field . '_' . Str::random(6), $maxW, 85);
                $validated[$field] = $name;
            }
        }

        $validated['updated_at'] = now();

        $existing = DB::table('school_identity')->first();
        if ($existing) {
            DB::table('school_identity')->where('id', $existing->id)->update($validated);
        } else {
            DB::table('school_identity')->insert($validated);
        }

        return redirect()->back()->with('success', 'Identitas sekolah berhasil diperbarui.');
    }

    // Buku Tamu
    public function bukutamu(Request $request)
    {
        $query = DB::table('guestbooks');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")->orWhere('email', 'like', "%{$kw}%")->orWhere('message', 'like', "%{$kw}%"));
        }
        if ($request->filled('status')) {
            if ($request->status === 'Show') {
                $query->whereIn(DB::raw("LOWER(COALESCE(status, 'show'))"), ['show', 'approved', 'aktif', 'active']);
            } elseif ($request->status === 'Hidden') {
                $query->whereIn(DB::raw("LOWER(COALESCE(status, ''))"), ['hidden', 'hide', 'nonaktif', 'inactive']);
            } else {
                $query->where('status', $request->status);
            }
        }
        $guestbooks = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.info.bukutamu', [
            'title' => 'Buku Tamu Digital',
            'guestbooks' => $guestbooks,
            'keyword' => $request->keyword,
            'statusFilter' => $request->status,
        ]);
    }

    public function toggleBukutamu($id)
    {
        $g = DB::table('guestbooks')->where('id', $id)->first();
        if ($g) {
            $next = in_array(strtolower($g->status ?? ''), ['show', 'approved', 'aktif', 'active'], true) ? 'Hidden' : 'Show';
            DB::table('guestbooks')->where('id', $id)->update(['status' => $next, 'updated_at' => now()]);
        }
        return redirect()->back()->with('success', 'Status buku tamu diperbarui.');
    }

    public function deleteBukutamu($id)
    {
        DB::table('guestbooks')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Entri buku tamu berhasil dihapus.');
    }

    // Kontak Masuk
    public function kontak(Request $request)
    {
        $query = DB::table('contact_messages');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$kw}%")->orWhere('email', 'like', "%{$kw}%")->orWhere('subject', 'like', "%{$kw}%")->orWhere('message', 'like', "%{$kw}%"));
        }
        if ($request->filled('status')) {
            if ($request->status === 'Baru') {
                $query->where(fn ($q) => $q->whereNull('status')->orWhereNotIn(DB::raw('LOWER(status)'), ['dibaca', 'read']));
            } elseif ($request->status === 'Dibaca') {
                $query->whereIn(DB::raw("LOWER(COALESCE(status, ''))"), ['dibaca', 'read']);
            } else {
                $query->where('status', $request->status);
            }
        }
        $contacts = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.info.kontak', [
            'title' => 'Pesan Masuk (Hubungi Kami)',
            'contacts' => $contacts,
            'keyword' => $request->keyword,
            'statusFilter' => $request->status,
        ]);
    }

    public function markReadKontak($id)
    {
        DB::table('contact_messages')->where('id', $id)->update(['status' => 'Dibaca', 'updated_at' => now()]);
        return redirect()->back()->with('success', 'Pesan ditandai sudah dibaca.');
    }

    public function deleteKontak($id)
    {
        DB::table('contact_messages')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Pesan kontak berhasil dihapus.');
    }

    // Permintaan Perubahan Data Siswa
    public function perubahan_data(Request $request)
    {
        $query = DB::table('perubahan_identitas_siswa')
            ->leftJoin('siswa', 'siswa.id', '=', 'perubahan_identitas_siswa.siswa_id')
            ->select('perubahan_identitas_siswa.*', 'siswa.nama as nama_siswa', 'siswa.nipd');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('siswa.nama', 'like', "%{$kw}%")->orWhere('siswa.nipd', 'like', "%{$kw}%")->orWhere('perubahan_identitas_siswa.keterangan', 'like', "%{$kw}%"));
        }
        if ($request->filled('status')) {
            $query->where('perubahan_identitas_siswa.status', $request->status);
        }

        $requests = $query->orderBy('perubahan_identitas_siswa.id', 'desc')->paginate(10)->withQueryString();

        return view('pages.admin.info.perubahan_data', [
            'title' => 'Permintaan Perubahan Data Siswa',
            'requests' => $requests,
            'keyword' => $request->keyword,
            'statusFilter' => $request->status,
        ]);
    }

    public function approve_perubahan(Request $request, $id)
    {
        $item = DB::table('perubahan_identitas_siswa')->where('id', $id)->first();
        if ($item && $item->siswa_id && !empty($item->data_perubahan)) {
            $decoded = json_decode($item->data_perubahan, true);
            if (is_array($decoded)) {
                $allowed = ['nama', 'nisn', 'nipd', 'nik', 'tempat_lahir', 'tanggal_lahir', 'agama', 'alamat', 'telepon', 'hp', 'email', 'nama_ayah', 'nama_ibu'];
                $payload = array_intersect_key($decoded, array_flip($allowed));
                if (!empty($payload)) {
                    $payload['updated_at'] = now();
                    DB::table('siswa')->where('id', $item->siswa_id)->update($payload);
                }
            }
        }

        DB::table('perubahan_identitas_siswa')->where('id', $id)->update([
            'status' => 'Disetujui',
            'catatan_admin' => $request->input('catatan_admin', 'Disetujui dan diterapkan'),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Permintaan perubahan data siswa disetujui dan diterapkan.');
    }

    public function reject_perubahan(Request $request, $id)
    {
        DB::table('perubahan_identitas_siswa')->where('id', $id)->update([
            'status' => 'Ditolak',
            'catatan_admin' => $request->input('catatan_admin', 'Ditolak oleh administrator'),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Permintaan perubahan data siswa ditolak.');
    }
}
