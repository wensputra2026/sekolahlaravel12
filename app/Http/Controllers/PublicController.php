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

        $guestbookCaptcha = $this->generateGuestbookCaptcha($request);

        return view('public.home', $this->siteData->homeData() + [
            'title' => 'Beranda',
            'guestbookCaptcha' => $guestbookCaptcha,
        ]);
    }

    public function guestbookCaptcha(Request $request)
    {
        $captcha = $this->generateGuestbookCaptcha($request);

        return response()->json([
            'ok' => true,
            'svg_uri' => $captcha['svg_uri'],
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    private function generateGuestbookCaptcha(Request $request): array
    {
        $op = random_int(0, 1) === 0 ? '+' : '-';
        if ($op === '+') {
            $a = random_int(2, 12);
            $b = random_int(1, 9);
            $answer = $a + $b;
        } else {
            $a = random_int(6, 15);
            $b = random_int(1, $a - 1);
            $answer = $a - $b;
        }

        $text = "{$a} {$op} {$b} = ?";
        $request->session()->put('guestbook_captcha_answer', (string) $answer);
        $request->session()->put('guestbook_captcha_issued_at', time());

        $svgLines = '';
        for ($i = 0; $i < 4; $i++) {
            $x1 = random_int(0, 170);
            $y1 = random_int(0, 46);
            $x2 = random_int(0, 170);
            $y2 = random_int(0, 46);
            $svgLines .= "<line x1=\"{$x1}\" y1=\"{$y1}\" x2=\"{$x2}\" y2=\"{$y2}\" stroke=\"#94a3b8\" stroke-width=\"1\" opacity=\"0.45\"/>";
        }
        $svgDots = '';
        for ($i = 0; $i < 16; $i++) {
            $cx = random_int(5, 165);
            $cy = random_int(5, 41);
            $svgDots .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"1.2\" fill=\"#64748b\" opacity=\"0.35\"/>";
        }

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $x = 16;
        $svgChars = '';
        foreach ($chars as $ch) {
            if ($ch === ' ') {
                $x += 9;
                continue;
            }
            $rot = random_int(-12, 12);
            $y = random_int(28, 33);
            $escaped = htmlspecialchars($ch, ENT_QUOTES, 'UTF-8');
            $svgChars .= "<text x=\"{$x}\" y=\"{$y}\" font-family=\"monospace\" font-size=\"22\" font-weight=\"800\" fill=\"#071b4d\" transform=\"rotate({$rot} {$x} {$y})\">{$escaped}</text>";
            $x += 15;
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="175" height="46" viewBox="0 0 175 46">'
            . '<rect width="175" height="46" rx="8" fill="#eff4ff" stroke="#cbd5e1" stroke-width="1"/>'
            . $svgLines . $svgDots . $svgChars
            . '</svg>';

        return [
            'svg_uri' => 'data:image/svg+xml;base64,' . base64_encode($svg),
        ];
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
        if (trim((string) $request->input('website', '')) !== '') {
            return redirect('/#guestbook')->withErrors(['captcha_answer' => 'Permintaan ditolak oleh sistem keamanan anti-spam.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
            'captcha_answer' => ['required', 'string', 'max:10'],
            'website' => ['nullable', 'max:0'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'message.required' => 'Pesan / kesan wajib diisi.',
            'message.min' => 'Pesan minimal 3 karakter.',
            'captcha_answer.required' => 'Kode verifikasi keamanan (CAPTCHA) wajib diisi.',
        ]);

        $expectedCaptcha = (string) $request->session()->pull('guestbook_captcha_answer', '');
        $issuedAt = (int) $request->session()->pull('guestbook_captcha_issued_at', 0);
        $givenCaptcha = trim((string) $validated['captcha_answer']);

        if ($expectedCaptcha === '' || !hash_equals($expectedCaptcha, $givenCaptcha)) {
            return redirect('/#guestbook')
                ->withInput($request->except('captcha_answer', 'website'))
                ->withErrors(['captcha_answer' => 'Jawaban verifikasi keamanan (CAPTCHA) tidak sesuai. Silakan coba lagi.']);
        }

        if ($issuedAt > 0 && (time() - $issuedAt) < 2) {
            return redirect('/#guestbook')
                ->withInput($request->except('captcha_answer', 'website'))
                ->withErrors(['captcha_answer' => 'Pengiriman terlalu cepat. Mohon verifikasi kembali kode keamanan.']);
        }

        $maliciousPattern = '/(https?:\/\/|www\.|<[^>]+>|\[url|javascript:|data:text\/html|onerror\s*=|onload\s*=|onclick\s*=|<script|eval\s*\(|document\.cookie|union\s+select)/i';
        foreach (['name', 'message'] as $field) {
            if (preg_match($maliciousPattern, $validated[$field])) {
                return redirect('/#guestbook')
                    ->withInput($request->except('captcha_answer', 'website'))
                    ->withErrors(['message' => 'Tautan, skrip, atau kode HTML berbahaya tidak diperbolehkan pada buku tamu.']);
            }
        }

        $cleanName = trim(strip_tags($validated['name']));
        $cleanMessage = trim(strip_tags($validated['message']));

        \Illuminate\Support\Facades\DB::table('guestbooks')->insert([
            'name' => $cleanName,
            'email' => trim($validated['email']),
            'message' => $cleanMessage,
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
            'parent_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'content' => ['required', 'string', 'max:3000'],
        ]);

        $published = \Illuminate\Support\Facades\DB::table('posts')
            ->where('id', $validated['post_id'])
            ->where('status', 'Publish')
            ->whereIn('type', ['berita', 'artikel', 'pengumuman'])
            ->exists();
        abort_unless($published, 404);

        $insert = [
            'post_id' => $validated['post_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'content' => $validated['content'],
            'status' => 'Pending',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (!empty($validated['parent_id']) && \Illuminate\Support\Facades\Schema::hasColumn('comments', 'parent_id')) {
            $parent = \Illuminate\Support\Facades\DB::table('comments')
                ->where('id', (int) $validated['parent_id'])
                ->where('post_id', (int) $validated['post_id'])
                ->where('status', 'Approved')
                ->first(['id', 'parent_id']);
            if ($parent) {
                $insert['parent_id'] = !empty($parent->parent_id) ? (int) $parent->parent_id : (int) $parent->id;
            }
        }

        \Illuminate\Support\Facades\DB::table('comments')->insert($insert);

        return back()->with('comment_status', !empty($insert['parent_id'])
            ? 'Balasan komentar terkirim dan akan tampil setelah ditinjau admin.'
            : 'Komentar terkirim dan akan tampil setelah ditinjau admin.');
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
