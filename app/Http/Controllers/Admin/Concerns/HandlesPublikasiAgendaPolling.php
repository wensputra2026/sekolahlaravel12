<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesPublikasiAgendaPolling
{
    public function agenda(Request $request)
    {
        $query = DB::table('events');
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('title', 'like', "%{$kw}%")->orWhere('location', 'like', "%{$kw}%")->orWhere('organizer', 'like', "%{$kw}%"));
        }
        $agenda = $query->orderBy('start_date', 'desc')->paginate(10)->withQueryString();

        $calendarEvents = DB::table('events')
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(function ($e) {
                $startIso = !empty($e->start_date) ? date('Y-m-d\TH:i:s', strtotime($e->start_date)) : null;
                $endIso = !empty($e->end_date) ? date('Y-m-d\TH:i:s', strtotime($e->end_date)) : $startIso;
                $isDone = strtolower((string) ($e->status ?? '')) === 'selesai';
                return [
                    'id' => (int) $e->id,
                    'title' => $e->title,
                    'start' => $startIso,
                    'end' => $endIso,
                    'backgroundColor' => $isDone ? '#667085' : '#465fff',
                    'borderColor' => $isDone ? '#667085' : '#465fff',
                    'extendedProps' => [
                        'start_local' => !empty($e->start_date) ? date('Y-m-d\TH:i', strtotime($e->start_date)) : '',
                        'end_local' => !empty($e->end_date) ? date('Y-m-d\TH:i', strtotime($e->end_date)) : (!empty($e->start_date) ? date('Y-m-d\TH:i', strtotime($e->start_date)) : ''),
                        'location' => $e->location ?? '',
                        'organizer' => $e->organizer ?? '',
                        'description' => $e->description ?? '',
                        'status' => $e->status ?: 'Aktif',
                        'show_on_home' => (int) ($e->show_on_home ?? 0) === 1,
                    ],
                ];
            })
            ->values();

        return view('pages.admin.publikasi.agenda', [
            'title' => 'Agenda Kegiatan Sekolah',
            'agenda' => $agenda,
            'calendarEvents' => $calendarEvents,
            'keyword' => $request->keyword,
        ]);
    }

    public function store_agenda(Request $request)
    {
        $v = $request->validate([
            'title' => 'required|string|max:255',
            'start_date' => 'required|string',
            'end_date' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'organizer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $startDb = date('Y-m-d H:i:s', strtotime($v['start_date']));
        $endDb = !empty($v['end_date']) ? date('Y-m-d H:i:s', strtotime($v['end_date'])) : $startDb;

        DB::table('events')->insert([
            'title' => $v['title'],
            'slug' => Str::slug($v['title']) . '-' . time(),
            'start_date' => $startDb,
            'end_date' => $endDb,
            'location' => $v['location'] ?? null,
            'organizer' => $v['organizer'] ?? null,
            'description' => $v['description'] ?? null,
            'status' => in_array($request->status, ['Aktif', 'Selesai'], true) ? $request->status : 'Aktif',
            'show_on_home' => $request->boolean('show_on_home') ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Agenda kegiatan berhasil ditambahkan.');
    }

    public function update_agenda(Request $request, $id)
    {
        $v = $request->validate([
            'title' => 'required|string|max:255',
            'start_date' => 'required|string',
            'end_date' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'organizer' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $startDb = date('Y-m-d H:i:s', strtotime($v['start_date']));
        $endDb = !empty($v['end_date']) ? date('Y-m-d H:i:s', strtotime($v['end_date'])) : $startDb;

        DB::table('events')->where('id', $id)->update([
            'title' => $v['title'],
            'start_date' => $startDb,
            'end_date' => $endDb,
            'location' => $v['location'] ?? null,
            'organizer' => $v['organizer'] ?? null,
            'description' => $v['description'] ?? null,
            'status' => in_array($request->status, ['Aktif', 'Selesai'], true) ? $request->status : 'Aktif',
            'show_on_home' => $request->boolean('show_on_home') ? 1 : 0,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Agenda kegiatan berhasil diperbarui.');
    }

    public function delete_agenda($id)
    {
        DB::table('events')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Agenda kegiatan berhasil dihapus.');
    }

    // 3. Polling
    public function polling(Request $request)
    {
        $pollings = DB::table('pollings')->orderBy('id', 'desc')->paginate(10);
        $optionsByPolling = DB::table('polling_options')
            ->whereIn('polling_id', $pollings->pluck('id'))
            ->get()
            ->groupBy('polling_id');

        return view('pages.admin.publikasi.polling', [
            'title' => 'Polling & Jajak Pendapat',
            'pollings' => $pollings,
            'optionsByPolling' => $optionsByPolling,
        ]);
    }

    public function store_polling(Request $request)
    {
        $v = $request->validate([
            'question' => 'required|string|max:255',
            'status' => 'nullable|string|max:30',
            'options' => 'nullable|string',
        ]);

        $pollingId = DB::table('pollings')->insertGetId([
            'question' => $v['question'],
            'status' => $v['status'] ?? 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $v['options'] ?? '')));
        foreach ($lines as $opt) {
            DB::table('polling_options')->insert([
                'polling_id' => $pollingId,
                'option_text' => $opt,
                'votes' => 0,
            ]);
        }

        return redirect()->back()->with('success', 'Polling baru berhasil ditambahkan.');
    }

    public function update_polling(Request $request, $id)
    {
        $v = $request->validate([
            'question' => 'required|string|max:255',
            'status' => 'nullable|string|max:30',
            'options' => 'nullable|string',
        ]);

        DB::table('pollings')->where('id', $id)->update([
            'question' => $v['question'],
            'status' => in_array($v['status'] ?? 'Active', ['Active', 'Inactive'], true) ? ($v['status'] ?? 'Active') : 'Active',
            'updated_at' => now(),
        ]);

        if ($request->filled('options')) {
            $existingVotes = DB::table('polling_options')
                ->where('polling_id', $id)
                ->pluck('votes', 'option_text')
                ->toArray();

            DB::table('polling_options')->where('polling_id', $id)->delete();
            $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $v['options'])));
            foreach ($lines as $opt) {
                DB::table('polling_options')->insert([
                    'polling_id' => $id,
                    'option_text' => $opt,
                    'votes' => (int) ($existingVotes[$opt] ?? 0),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Polling berhasil diperbarui.');
    }

    public function toggle_polling($id)
    {
        $p = DB::table('pollings')->where('id', $id)->first();
        if ($p) {
            $next = in_array(strtolower($p->status ?? ''), ['active', 'aktif'], true) ? 'Inactive' : 'Active';
            DB::table('pollings')->where('id', $id)->update(['status' => $next, 'updated_at' => now()]);
        }
        return redirect()->back()->with('success', 'Status polling diperbarui.');
    }

    public function delete_polling($id)
    {
        DB::table('polling_options')->where('polling_id', $id)->delete();
        DB::table('pollings')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Polling berhasil dihapus.');
    }

    // 4. Kategori
}
