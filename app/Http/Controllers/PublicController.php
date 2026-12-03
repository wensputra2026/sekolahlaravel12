<?php

namespace App\Http\Controllers;

use App\Services\PublicSiteData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(private readonly PublicSiteData $siteData)
    {
    }

    public function home(Request $request)
    {
        if (is_native_mobile_app($request)) {
            return auth()->check()
                ? redirect()->route('mobile.home')
                : redirect()->route('signin');
        }

        return view('public.home', $this->siteData->homeData() + ['title' => 'Beranda']);
    }

    public function page(string $page, ?string $parameter = null): View
    {
        return view('public.data-page', $this->siteData->pageData($page, $parameter));
    }

    public function organization(): View
    {
        $site = $this->siteData->globalData();
        $schoolName = (string) data_get($site, 'school.nama_sekolah', 'SMA Negeri Benlutu');
        $orgService = app(\App\Services\OrganizationChartService::class);
        $nodes = $orgService->getNodes(true);
        $chart = $orgService->getOfficialChartData();

        return view('public.organization', [
            'publicSite' => $site,
            'site' => $site,
            'title' => 'Struktur Organisasi',
            'meta_description' => "Bagan dan susunan resmi Struktur Organisasi {$schoolName}, meliputi Kepala Sekolah, Komite Sekolah, Kepala Tata Usaha, Wakasek, Kepala Laboratorium, Kepala Perpustakaan, dan Wali Kelas.",
            'canonical_url' => url('/struktur-organisasi'),
            'seo_breadcrumbs' => [
                ['name' => 'Beranda', 'url' => url('/')],
                ['name' => 'Struktur Organisasi', 'url' => url('/struktur-organisasi')],
            ],
            'nodes' => $nodes,
            'chart' => $chart,
        ]);
    }

    public function contactSubmit(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if (!\Illuminate\Support\Facades\Schema::hasTable('contact_messages')) {
            return back()->with('status', 'Form kontak sedang tidak tersedia. Silakan hubungi sekolah melalui nomor atau email yang tercantum.');
        }

        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('contact_messages');
        $row = array_intersect_key($validated, array_flip($columns));
        if (in_array('status', $columns, true)) $row['status'] = 'Unread';
        if (in_array('created_at', $columns, true)) $row['created_at'] = now();
        if (in_array('updated_at', $columns, true)) $row['updated_at'] = now();
        \Illuminate\Support\Facades\DB::table('contact_messages')->insert($row);

        return back()->with('status', 'Pesan Anda berhasil dikirim. Terima kasih telah menghubungi sekolah.');
    }

    public function ppdbSubmit(Request $request)
    {
        $v = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'string', 'max:25'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date'],
            'religion' => ['nullable', 'string', 'max:50'],
            'phone_number' => ['required', 'string', 'max:30'],
            'school_origin' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'registration_path' => ['nullable', 'string', 'max:100'],
            'major_choice_1' => ['nullable', 'string', 'max:100'],
        ]);

        $regNumber = 'PPDB-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));

        \Illuminate\Support\Facades\DB::table('ppdb_registrations')->insert([
            'registration_number' => $regNumber,
            'full_name' => $v['full_name'],
            'nisn' => $v['nisn'] ?? null,
            'gender' => $v['gender'],
            'birth_place' => $v['birth_place'],
            'birth_date' => $v['birth_date'],
            'religion' => $v['religion'] ?? null,
            'phone_number' => $v['phone_number'],
            'school_origin' => $v['school_origin'],
            'address' => $v['address'],
            'father_name' => $v['father_name'] ?? null,
            'mother_name' => $v['mother_name'] ?? null,
            'parent_phone' => $v['parent_phone'] ?? null,
            'registration_path' => $v['registration_path'] ?? 'Zonasi',
            'major_choice' => $v['major_choice_1'] ?? 'Umum',
            'major_choice_1' => $v['major_choice_1'] ?? 'Umum',
            'status' => 'Menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request->session()->put('ppdb_print_access', $regNumber);
        return redirect()->route('public.ppdb.print', ['token' => $regNumber])
            ->with('status', "Pendaftaran berhasil! Nomor Registrasi Anda: {$regNumber}");
    }

    public function ppdbSearchSubmit(Request $request)
    {
        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:20'],
            'birth_date' => ['required', 'date'],
        ]);

        $student = \Illuminate\Support\Facades\DB::table('ppdb_registrations')
            ->where('registration_number', $validated['registration_number'])
            ->where('birth_date', $validated['birth_date'])
            ->first(['registration_number']);

        if (!$student) {
            return back()->withErrors(['registration_number' => 'Data pendaftaran tidak ditemukan. Periksa kembali nomor registrasi dan tanggal lahir.']);
        }

        $request->session()->put('ppdb_print_access', $student->registration_number);
        return redirect()->route('public.ppdb.print', ['token' => $student->registration_number]);
    }

    public function ppdbPrint(Request $request, string $token): View
    {
        abort_unless($request->session()->get('ppdb_print_access') === $token, 403);
        $student = \Illuminate\Support\Facades\DB::table('ppdb_registrations')->where('registration_number', $token)->first();
        abort_unless($student, 404);

        return view('public.data-page', $this->siteData->pageData('ppdb-print') + ['student' => $student]);
    }

    public function guestbookSubmit(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'max:0'],
        ]);

        foreach (['name', 'message'] as $field) {
            if (preg_match('/(https?:\/\/|www\.|<[^>]+>|\[url)/i', $validated[$field])) {
                return back()->withErrors(['message' => 'Tautan dan kode HTML tidak diperbolehkan pada buku tamu.']);
            }
        }

        \Illuminate\Support\Facades\DB::table('guestbooks')->insert([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'message' => $validated['message'],
            'status' => 'Hide',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/#guestbook')->with('guestbook_status', 'Pesan Anda terkirim dan akan tampil setelah ditinjau admin.');
    }

    public function pollingSubmit(Request $request)
    {
        $validated = $request->validate(['polling_id' => ['required', 'integer'], 'option_id' => ['required', 'integer']]);

        $activePoll = \Illuminate\Support\Facades\DB::table('pollings')->where('id', $validated['polling_id'])->where('status', 'Active')->exists();
        $updated = $activePoll ? \Illuminate\Support\Facades\DB::table('polling_options')->where('id', $validated['option_id'])->where('polling_id', $validated['polling_id'])->increment('votes') : 0;

        if (!$updated) {
            $msg = 'Jajak pendapat ini sudah tidak aktif.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }
            return redirect('/#polling')->with('polling_status', $msg);
        }

        $options = \Illuminate\Support\Facades\DB::table('polling_options')
            ->where('polling_id', $validated['polling_id'])
            ->orderBy('id')
            ->get();
        $totalVotes = (int) $options->sum('votes');
        $formatted = $options->map(fn ($o) => [
            'id' => (int) $o->id,
            'option_text' => $o->option_text,
            'votes' => (int) $o->votes,
            'percentage' => $totalVotes > 0 ? (int) round(((int) $o->votes / $totalVotes) * 100) : 0,
        ])->values();

        $msg = 'Terima kasih atas partisipasi Anda.';
        $pollCookie = cookie('poll_' . $validated['polling_id'], (string) $validated['option_id'], 60 * 24 * 30);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $msg,
                'total_votes' => $totalVotes,
                'options' => $formatted,
            ])->withCookie($pollCookie);
        }

        return back()->with('polling_status', $msg)->withCookie($pollCookie);
    }

    public function commentSubmit(Request $request)
    {
        $validated = $request->validate([
            'post_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'content' => ['required', 'string', 'max:3000'],
        ]);

        $published = \Illuminate\Support\Facades\DB::table('posts')->where('id', $validated['post_id'])->where('status', 'Publish')->whereIn('type', ['berita', 'artikel', 'pengumuman'])->exists();
        abort_unless($published, 404);
        \Illuminate\Support\Facades\DB::table('comments')->insert([
            'post_id' => $validated['post_id'], 'name' => $validated['name'], 'email' => $validated['email'],
            'content' => $validated['content'], 'status' => 'Pending', 'ip_address' => $request->ip(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('comment_status', 'Komentar terkirim dan akan tampil setelah ditinjau admin.');
    }

    public function downloadFile(int $id)
    {
        $file = \Illuminate\Support\Facades\DB::table('downloads')
            ->where('id', $id)
            ->whereRaw("LOWER(COALESCE(status, 'active')) IN ('aktif','active')")
            ->first();
        abort_unless($file && !empty($file->file), 404);

        \Illuminate\Support\Facades\DB::table('downloads')->where('id', $id)->increment('download_count');

        $rawPath = trim((string) $file->file);
        if (str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')) {
            return redirect()->away($rawPath);
        }

        $clean = ltrim($rawPath, '/');
        $candidates = [
            public_path('uploads/downloads/' . $clean),
            public_path($clean),
            public_path('uploads/' . $clean),
        ];

        foreach ($candidates as $absPath) {
            if (is_file($absPath)) {
                $ext = pathinfo($absPath, PATHINFO_EXTENSION);
                $safeTitle = \Illuminate\Support\Str::slug((string) ($file->title ?: pathinfo($absPath, PATHINFO_FILENAME)));
                $downloadName = $safeTitle !== '' ? ($safeTitle . ($ext ? '.' . $ext : '')) : basename($absPath);

                return response()->download($absPath, $downloadName, [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                ]);
            }
        }

        return redirect(asset(str_starts_with($clean, 'uploads/') ? $clean : 'uploads/downloads/' . $clean));
    }
}
