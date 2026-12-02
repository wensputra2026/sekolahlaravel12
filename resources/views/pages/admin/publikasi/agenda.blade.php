@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    viewMode: '{{ request()->hasAny(['keyword', 'page']) ? 'table' : 'calendar' }}',
    modalOpen: false,
    isEdit: false,
    editId: null,
    form: {
        title: '',
        start_date: '',
        end_date: '',
        location: '',
        organizer: '',
        description: '',
        status: 'Aktif',
        show_on_home: true
    },
    openCreate(dateStr = '') {
        this.isEdit = false;
        this.editId = null;
        const baseDate = dateStr || '{{ date('Y-m-d') }}';
        this.form = {
            title: '',
            start_date: baseDate + 'T08:00',
            end_date: baseDate + 'T12:00',
            location: '',
            organizer: '',
            description: '',
            status: 'Aktif',
            show_on_home: true
        };
        this.modalOpen = true;
    },
    openEdit(ev) {
        this.isEdit = true;
        this.editId = ev.id;
        this.form = {
            title: ev.title || '',
            start_date: ev.start_local || '',
            end_date: ev.end_local || ev.start_local || '',
            location: ev.location || '',
            organizer: ev.organizer || '',
            description: ev.description || '',
            status: ev.status || 'Aktif',
            show_on_home: !!ev.show_on_home
        };
        this.modalOpen = true;
    },
    get formAction() {
        return this.isEdit
            ? '{{ url('admin/agenda/update') }}/' + this.editId
            : '{{ route('admin.agenda.store') }}';
    }
}"
@agenda-open-create.window="openCreate($event.detail.date)"
@agenda-open-edit.window="openEdit($event.detail)">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Agenda Kegiatan Sekolah</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Klik ganda (double-click) pada tanggal di kalender untuk menambah agenda baru, atau klik event untuk mengedit.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center rounded-xl border border-gray-200 bg-white p-1 dark:border-gray-800 dark:bg-white/[0.03]">
                <button type="button" @click="viewMode = 'calendar'; $nextTick(() => window.__agendaCalendar && window.__agendaCalendar.updateSize())"
                    :class="viewMode === 'calendar' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    Kalender
                </button>
                <button type="button" @click="viewMode = 'table'"
                    :class="viewMode === 'table' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    Daftar Tabel
                </button>
            </div>
            <button type="button" @click="openCreate()" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah Agenda</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <!-- Mode 1: TailAdmin FullCalendar -->
    <div x-show="viewMode === 'calendar'" class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
            <div class="flex items-center gap-4">
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand-500"></span> Aktif</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-gray-500"></span> Selesai</span>
            </div>
            <span class="rounded-lg bg-brand-50 px-2.5 py-1 text-[11px] font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                Tip: Klik 2x (double-click) kotak tanggal untuk isi agenda baru
            </span>
        </div>
        <div id="agenda-fullcalendar" class="min-h-[600px]"></div>
    </div>

    <!-- Mode 2: Tabel Daftar (10 per halaman) -->
    <div x-show="viewMode === 'table'" x-cloak class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="px-4 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form method="GET" class="flex flex-wrap items-center gap-2.5">
                <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama agenda, lokasi, penyelenggara..."
                    class="h-9 flex-1 min-w-[220px] max-w-md rounded-xl border border-gray-200 bg-gray-50/50 px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                <button type="submit" class="h-9 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cari</button>
                @if(!empty($keyword))
                    <a href="{{ route('admin.agenda.index') }}" class="h-9 inline-flex items-center px-3 text-xs font-semibold text-gray-500 hover:text-gray-800">Reset</a>
                @endif
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Nama Kegiatan</th>
                        <th class="py-3.5 px-4 text-start">Waktu Pelaksanaan</th>
                        <th class="py-3.5 px-4 text-start">Lokasi &amp; Penyelenggara</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($agenda as $idx => $a)
                        @php
                            $rowPayload = [
                                'id' => (int) $a->id,
                                'title' => $a->title,
                                'start_local' => !empty($a->start_date) ? date('Y-m-d\TH:i', strtotime($a->start_date)) : '',
                                'end_local' => !empty($a->end_date) ? date('Y-m-d\TH:i', strtotime($a->end_date)) : (!empty($a->start_date) ? date('Y-m-d\TH:i', strtotime($a->start_date)) : ''),
                                'location' => $a->location ?? '',
                                'organizer' => $a->organizer ?? '',
                                'description' => $a->description ?? '',
                                'status' => $a->status ?: 'Aktif',
                                'show_on_home' => (int) ($a->show_on_home ?? 0) === 1,
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">{{ $agenda->firstItem() + $idx }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">
                                {{ $a->title }}
                                @if(!empty($a->show_on_home))
                                    <span class="ms-1.5 rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">Beranda</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300 text-xs">
                                {{ $a->start_date ? format_tanggal_indo($a->start_date) . ' ' . date('H:i', strtotime($a->start_date)) : '-' }}
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300 text-xs">
                                <div>{{ $a->location ?: '-' }}</div>
                                <div class="text-gray-400">{{ $a->organizer ?: '-' }}</div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ ($a->status ?? 'Aktif') === 'Selesai' ? 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' : 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' }}">
                                    {{ $a->status ?: 'Aktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openEdit(@js($rowPayload))" class="p-1.5 rounded-lg text-brand-600 hover:bg-brand-50 dark:text-brand-400 cursor-pointer" title="Edit">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <form action="{{ url('admin/agenda/delete/' . $a->id) }}" method="POST" onsubmit="return confirm('Hapus agenda ini?')">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded-lg text-error-600 hover:bg-error-50 cursor-pointer" title="Hapus">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12">
                                <x-common.empty-state title="Belum Ada Agenda" description="Double-click tanggal di kalender atau klik Tambah Agenda." icon="calendar" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($agenda->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $agenda->links() }}</div>
        @endif
    </div>

    <!-- Modal Tambah / Edit Agenda (Semua Field smanben1) -->
    <div x-cloak x-show="modalOpen" @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>
        <div class="relative w-full max-w-xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10 max-h-[90vh] overflow-y-auto custom-scrollbar">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white" x-text="isEdit ? 'Edit Agenda Kegiatan' : 'Tambah Agenda Kegiatan'"></h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Lengkapi detail jadwal pelaksanaan kegiatan sekolah.</p>
                </div>
                <button type="button" @click="modalOpen = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Agenda *</label>
                    <input type="text" name="title" x-model="form.title" required placeholder="Masukkan Nama Agenda"
                        class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Waktu Mulai *</label>
                        <input type="datetime-local" name="start_date" x-model="form.start_date" required
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Waktu Selesai</label>
                        <input type="datetime-local" name="end_date" x-model="form.end_date"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Lokasi</label>
                        <input type="text" name="location" x-model="form.location" placeholder="Masukkan Lokasi"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Penyelenggara</label>
                        <input type="text" name="organizer" x-model="form.organizer" placeholder="Masukkan Penyelenggara"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" x-model="form.description" rows="4" placeholder="Deskripsi Agenda..."
                        class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" x-model="form.status" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Aktif">Aktif</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="pt-4">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">
                            <input type="checkbox" name="show_on_home" value="1" x-model="form.show_on_home" class="rounded border-gray-300 text-brand-500" />
                            <span>Tampilkan di Beranda</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <div>
                        <button type="button" x-show="isEdit && editId" @click="if (confirm('Hapus agenda ini?')) $refs.deleteAgendaForm.submit()"
                            class="rounded-xl bg-error-50 px-3.5 py-2 text-xs font-semibold text-error-600 hover:bg-error-100 dark:bg-error-500/15 dark:text-error-400 cursor-pointer">
                            Hapus Agenda
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Agenda'"></button>
                    </div>
                </div>
            </form>
            <form x-ref="deleteAgendaForm" :action="'{{ url('admin/agenda/delete') }}/' + editId" method="POST" class="hidden">@csrf</form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
    #agenda-fullcalendar .fc-button-primary {
        background-color: #ffffff !important;
        border: 1px solid #d0d5dd !important;
        color: #344054 !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.85rem !important;
        border-radius: 0.625rem !important;
        box-shadow: none !important;
        text-transform: capitalize !important;
        width: auto !important;
        height: auto !important;
        min-width: 2.25rem;
    }
    #agenda-fullcalendar .fc-button-primary:hover {
        background-color: #f2f4f7 !important;
        color: #101828 !important;
    }
    #agenda-fullcalendar .fc-button-primary.fc-button-active,
    #agenda-fullcalendar .fc-button-primary:active {
        background-color: #465fff !important;
        border-color: #465fff !important;
        color: #ffffff !important;
    }
    #agenda-fullcalendar .fc-button-group {
        gap: 0.35rem;
    }
    .dark #agenda-fullcalendar .fc-button-primary {
        background-color: #1d2939 !important;
        border-color: #344054 !important;
        color: #e4e7ec !important;
    }
    .dark #agenda-fullcalendar .fc-button-primary:hover {
        background-color: #344054 !important;
        color: #ffffff !important;
    }
    .dark #agenda-fullcalendar .fc-button-primary.fc-button-active {
        background-color: #465fff !important;
        border-color: #465fff !important;
        color: #ffffff !important;
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/id.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('agenda-fullcalendar');
    if (!el || typeof FullCalendar === 'undefined') return;

    const eventsData = @json($calendarEvents ?? []);
    const calendar = new FullCalendar.Calendar(el, {
        initialView: 'dayGridMonth',
        locale: 'id',
        height: 'auto',
        selectable: true,
        dayMaxEvents: 3,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
        },
        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            week: 'Minggu',
            day: 'Hari',
            list: 'Daftar'
        },
        events: eventsData,
        dayCellDidMount: function (arg) {
            arg.el.style.cursor = 'pointer';
            arg.el.title = 'Klik ganda (double-click) untuk menambah agenda';
            arg.el.addEventListener('dblclick', function (e) {
                if (e.target.closest('.fc-event')) return;
                const d = arg.date;
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                window.dispatchEvent(new CustomEvent('agenda-open-create', {
                    detail: { date: `${yyyy}-${mm}-${dd}` }
                }));
            });
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            const ev = info.event;
            const ext = ev.extendedProps || {};
            window.dispatchEvent(new CustomEvent('agenda-open-edit', {
                detail: {
                    id: ev.id,
                    title: ev.title,
                    start_local: ext.start_local || '',
                    end_local: ext.end_local || '',
                    location: ext.location || '',
                    organizer: ext.organizer || '',
                    description: ext.description || '',
                    status: ext.status || 'Aktif',
                    show_on_home: !!ext.show_on_home
                }
            }));
        }
    });

    calendar.render();
    window.__agendaCalendar = calendar;
});
</script>
@endpush
