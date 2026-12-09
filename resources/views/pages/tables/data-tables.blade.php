@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-common.page-breadcrumb pageTitle="Data Tables" />

    <!-- ========================================================== -->
    <!-- MODULAR MOBILE-FIRST RESPONSIVE DATA TABLE (5 PRINSIP UX) -->
    <!-- ========================================================== -->
    <div x-data="{ lastAction: '' }" @rdt-action="lastAction = 'Aksi ' + $event.detail.action.toUpperCase() + ' pada: ' + ($event.detail.row.nama || $event.detail.row.id)">
        <x-common.component-card
            title="Responsive Data Table Modular (5 Prinsip Mobile-First)"
            desc="Komponen reusable <x-ui.responsive-data-table />: Sticky Column + Prioritas Kolom + Mobile Card (0px horizontal scroll) + Accordion Expand + Sticky Thumb-Friendly Search & Filter (>= 44px)."
        >
            <div x-show="lastAction" x-cloak class="mb-3 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2.5 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300" x-text="lastAction"></div>
            <x-ui.responsive-data-table
                :selectable="true"
                secondary-layout="grid"
                :actions="[
                    ['name' => 'view', 'label' => 'Detail', 'icon' => 'eye', 'color' => 'neutral'],
                    ['name' => 'edit', 'label' => 'Edit', 'icon' => 'edit', 'color' => 'brand'],
                    ['name' => 'delete', 'label' => 'Hapus', 'icon' => 'trash', 'color' => 'error'],
                ]"
            />
        </x-common.component-card>
    </div>

    <!-- ========================================== -->
    <!-- DATA TABLE 1: User / Employee Directory    -->
    <!-- ========================================== -->
    <x-common.component-card title="Data Table 1">
        <div x-data="{
            search: '',
            pageSize: 10,
            pageSizeOptions: [5, 10, 20, 50],
            pageSizeDropdownOpen: false,
            currentPage: 1,
            sortCol: 'name',
            sortAsc: true,
            users: [
                { id: 1, name: 'Lindsey Curtis', role: 'Web Designer', avatar: '/assets/images/user/user-01.jpg', position: 'Software Engineer', office: 'Edinburgh', age: 28, startDate: '2023/04/25', salary: '$320,800' },
                { id: 2, name: 'Kaiya George', role: 'Project Manager', avatar: '/assets/images/user/user-02.jpg', position: 'Accountant', office: 'Tokyo', age: 33, startDate: '2023/07/11', salary: '$170,750' },
                { id: 3, name: 'Zain Geidt', role: 'Content Writer', avatar: '/assets/images/user/user-03.jpg', position: 'Junior Technical Author', office: 'San Francisco', age: 22, startDate: '2023/01/12', salary: '$86,000' },
                { id: 4, name: 'Abram Schleifer', role: 'Digital Marketer', avatar: '/assets/images/user/user-04.jpg', position: 'Senior Javascript Developer', office: 'Edinburgh', age: 43, startDate: '2022/12/18', salary: '$433,060' },
                { id: 5, name: 'Carla George', role: 'Front-end Developer', avatar: '/assets/images/user/user-05.jpg', position: 'Accountant', office: 'Tokyo', age: 33, startDate: '2023/05/02', salary: '$162,700' },
                { id: 6, name: 'Talan Levin', role: 'UI/UX Designer', avatar: '/assets/images/user/user-06.jpg', position: 'Integration Specialist', office: 'New York', age: 38, startDate: '2022/10/14', salary: '$372,000' },
                { id: 7, name: 'Wilson Dias', role: 'Backend Developer', avatar: '/assets/images/user/user-07.jpg', position: 'Sales Assistant', office: 'San Francisco', age: 31, startDate: '2023/06/07', salary: '$137,500' },
                { id: 8, name: 'Alena Lipshutz', role: 'QA Engineer', avatar: '/assets/images/user/user-08.jpg', position: 'Integration Specialist', office: 'Tokyo', age: 42, startDate: '2022/11/08', salary: '$327,900' },
                { id: 9, name: 'Dulce Kenter', role: 'Product Manager', avatar: '/assets/images/user/user-09.jpg', position: 'Developer', office: 'Edinburgh', age: 30, startDate: '2023/03/15', salary: '$205,500' },
                { id: 10, name: 'Marcus Workman', role: 'DevOps Engineer', avatar: '/assets/images/user/user-10.jpg', position: 'Regional Director', office: 'London', age: 51, startDate: '2022/09/20', salary: '$470,600' },
                { id: 11, name: 'Sarah Connor', role: 'Systems Analyst', avatar: '/assets/images/user/user-11.jpg', position: 'Security Analyst', office: 'San Francisco', age: 29, startDate: '2023/08/01', salary: '$195,000' },
                { id: 12, name: 'David Miller', role: 'Full Stack Engineer', avatar: '/assets/images/user/user-12.jpg', position: 'Lead Developer', office: 'Singapore', age: 35, startDate: '2023/02/10', salary: '$280,000' }
            ],
            sortBy(col) {
                if (this.sortCol === col) {
                    this.sortAsc = !this.sortAsc;
                } else {
                    this.sortCol = col;
                    this.sortAsc = true;
                }
            },
            get filtered() {
                let list = this.users.filter(u => {
                    const q = this.search.toLowerCase();
                    return u.name.toLowerCase().includes(q) ||
                           u.role.toLowerCase().includes(q) ||
                           u.position.toLowerCase().includes(q) ||
                           u.office.toLowerCase().includes(q);
                });
                return list.sort((a, b) => {
                    let va = a[this.sortCol] ?? '';
                    let vb = b[this.sortCol] ?? '';
                    if (typeof va === 'string') va = va.toLowerCase();
                    if (typeof vb === 'string') vb = vb.toLowerCase();
                    if (va < vb) return this.sortAsc ? -1 : 1;
                    if (va > vb) return this.sortAsc ? 1 : -1;
                    return 0;
                });
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.pageSize));
            },
            get paginated() {
                const start = (this.currentPage - 1) * this.pageSize;
                return this.filtered.slice(start, start + this.pageSize);
            },
            setPage(p) {
                if (p >= 1 && p <= this.totalPages) this.currentPage = p;
            }
        }" class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

            <!-- Top Controls -->
            <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
                <!-- Page Size Selector -->
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>Show</span>
                    <select x-model.number="pageSize" @change="currentPage = 1"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <template x-for="opt in pageSizeOptions" :key="opt">
                            <option :value="opt" x-text="opt"></option>
                        </template>
                    </select>
                    <span>entries</span>
                </div>

                <!-- Search Input -->
                <div class="relative w-full sm:w-64">
                    <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-4.5" />
                    </span>
                    <input type="text" x-model="search" @input="currentPage = 1" placeholder="Search..."
                        class="h-9 w-full rounded-lg border border-gray-300 bg-white ps-9 pe-3 text-sm font-medium text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                </div>
            </div>

            <!-- Table -->
            <div class="max-w-full overflow-x-auto custom-scrollbar">
                <table class="w-full text-start border-collapse">
                    <thead class="border-y border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-gray-900/50">
                        <tr>
                            <th class="px-4 py-3.5 sm:px-6 text-start">
                                <button type="button" @click="sortBy('name')" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <span>User</span>
                                    <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                        <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </th>
                            <th class="px-4 py-3.5 sm:px-6 text-start">
                                <button type="button" @click="sortBy('position')" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <span>Position</span>
                                    <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                        <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </th>
                            <th class="px-4 py-3.5 sm:px-6 text-start">
                                <button type="button" @click="sortBy('office')" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <span>Office</span>
                                    <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                        <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </th>
                            <th class="px-4 py-3.5 sm:px-6 text-start">
                                <button type="button" @click="sortBy('age')" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <span>Age</span>
                                    <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                        <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </th>
                            <th class="px-4 py-3.5 sm:px-6 text-start">
                                <button type="button" @click="sortBy('startDate')" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <span>Start date</span>
                                    <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                        <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </th>
                            <th class="px-4 py-3.5 sm:px-6 text-start">
                                <button type="button" @click="sortBy('salary')" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <span>Salary</span>
                                    <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                        <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="user in paginated" :key="user.id">
                            <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-4 sm:px-6 text-start">
                                    <div class="flex items-center gap-3">
                                        <img :src="user.avatar" :alt="user.name" class="size-10 rounded-full object-cover shrink-0"
                                             onerror="this.src='/assets/images/user/user-01.jpg'">
                                        <div>
                                            <span class="block text-sm font-semibold text-gray-800 dark:text-white/90" x-text="user.name"></span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400" x-text="user.role"></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-700 dark:text-gray-300" x-text="user.position"></td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-700 dark:text-gray-300" x-text="user.office"></td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-700 dark:text-gray-300" x-text="user.age"></td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-700 dark:text-gray-300" x-text="user.startDate"></td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm font-medium text-gray-800 dark:text-white" x-text="user.salary"></td>
                            </tr>
                        </template>
                        <tr x-show="filtered.length === 0">
                            <td colspan="6" class="py-12 text-center text-gray-400 dark:text-gray-500">
                                <p class="text-sm font-medium">No entries found</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-gray-800">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Showing <span class="font-medium text-gray-800 dark:text-white" x-text="filtered.length > 0 ? (currentPage - 1) * pageSize + 1 : 0"></span> to
                    <span class="font-medium text-gray-800 dark:text-white" x-text="Math.min(currentPage * pageSize, filtered.length)"></span> of
                    <span class="font-medium text-gray-800 dark:text-white" x-text="filtered.length"></span> entries
                </div>

                <div class="flex items-center gap-1.5" x-show="totalPages > 1">
                    <button type="button" @click="setPage(currentPage - 1)" :disabled="currentPage <= 1"
                        class="flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">
                        <x-svg.chevron-left class="size-4 rtl:rotate-180" />
                    </button>

                    <template x-for="p in totalPages" :key="p">
                        <button type="button" @click="setPage(p)"
                            class="flex size-9 items-center justify-center rounded-lg text-sm font-semibold transition-colors"
                            :class="currentPage === p ? 'bg-brand-500 text-white shadow-theme-xs' : 'border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800'"
                            x-text="p">
                        </button>
                    </template>

                    <button type="button" @click="setPage(currentPage + 1)" :disabled="currentPage >= totalPages"
                        class="flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">
                        <x-svg.chevron-right class="size-4 rtl:rotate-180" />
                    </button>
                </div>
            </div>

        </div>
    </x-common.component-card>


    <!-- ========================================== -->
    <!-- DATA TABLE 2: Project Management / Orders  -->
    <!-- ========================================== -->
    <x-common.component-card title="Data Table 2">
        <div x-data="{
            search: '',
            pageSize: 5,
            currentPage: 1,
            selected: [],
            selectAll: false,
            projects: [
                { id: 1, name: 'Brand Identity', client: 'Google Inc.', budget: '$12,400', status: 'Active', team: 4, date: '15 Jan 2024' },
                { id: 2, name: 'Landing Page Redesign', client: 'Github Corp.', budget: '$8,500', status: 'Pending', team: 2, date: '22 Feb 2024' },
                { id: 3, name: 'Mobile App iOS', client: 'Apple Ecosystem', budget: '$34,000', status: 'Active', team: 6, date: '10 Mar 2024' },
                { id: 4, name: 'E-commerce API Integration', client: 'Shopify Store', budget: '$18,200', status: 'Completed', team: 3, date: '01 Apr 2024' },
                { id: 5, name: 'Security Audit & Compliance', client: 'Fintech Bank', budget: '$25,000', status: 'Completed', team: 5, date: '18 Apr 2024' },
                { id: 6, name: 'AI Customer Assistant', client: 'DeepMind Lab', budget: '$45,000', status: 'Active', team: 7, date: '05 May 2024' },
                { id: 7, name: 'Cloud Migration AWS', client: 'Enterprise Cloud', budget: '$29,000', status: 'Pending', team: 4, date: '12 May 2024' }
            ],
            toggleAll() {
                if (this.selectAll) {
                    this.selected = this.paginated.map(p => p.id);
                } else {
                    this.selected = [];
                }
            },
            get filtered() {
                return this.projects.filter(p => {
                    const q = this.search.toLowerCase();
                    return p.name.toLowerCase().includes(q) ||
                           p.client.toLowerCase().includes(q) ||
                           p.status.toLowerCase().includes(q);
                });
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.pageSize));
            },
            get paginated() {
                const start = (this.currentPage - 1) * this.pageSize;
                return this.filtered.slice(start, start + this.pageSize);
            },
            setPage(p) {
                if (p >= 1 && p <= this.totalPages) this.currentPage = p;
            }
        }" class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

            <!-- Top Controls -->
            <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-3">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Show</span>
                    <select x-model.number="pageSize" @change="currentPage = 1"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option :value="5">5</option>
                        <option :value="10">10</option>
                        <option :value="20">20</option>
                    </select>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">entries</span>
                </div>

                <div class="relative w-full sm:w-64">
                    <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-4.5" />
                    </span>
                    <input type="text" x-model="search" @input="currentPage = 1" placeholder="Search projects..."
                        class="h-9 w-full rounded-lg border border-gray-300 bg-white ps-9 pe-3 text-sm font-medium text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                </div>
            </div>

            <!-- Table -->
            <div class="max-w-full overflow-x-auto custom-scrollbar">
                <table class="w-full text-start border-collapse">
                    <thead class="border-y border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-gray-900/50">
                        <tr>
                            <th class="w-12 px-4 py-3.5 sm:px-6 text-center">
                                <input type="checkbox" x-model="selectAll" @change="toggleAll()"
                                    class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 cursor-pointer">
                            </th>
                            <th class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Project</th>
                            <th class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Client</th>
                            <th class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Budget</th>
                            <th class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Status</th>
                            <th class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Date</th>
                            <th class="w-24 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="item in paginated" :key="item.id">
                            <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-4 sm:px-6 text-center">
                                    <input type="checkbox" :value="item.id" x-model="selected"
                                        class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900 cursor-pointer">
                                </td>
                                <td class="px-4 py-4 sm:px-6 text-start">
                                    <span class="font-semibold text-sm text-gray-900 dark:text-white" x-text="item.name"></span>
                                </td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-600 dark:text-gray-300" x-text="item.client"></td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm font-semibold text-gray-900 dark:text-white" x-text="item.budget"></td>
                                <td class="px-4 py-4 sm:px-6 text-start">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400': item.status === 'Active',
                                            'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400': item.status === 'Pending',
                                            'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400': item.status === 'Completed'
                                        }">
                                        <span class="size-1.5 rounded-full"
                                            :class="{
                                                'bg-emerald-500': item.status === 'Active',
                                                'bg-amber-500': item.status === 'Pending',
                                                'bg-blue-500': item.status === 'Completed'
                                            }"></span>
                                        <span x-text="item.status"></span>
                                    </span>
                                </td>
                                <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-500 dark:text-gray-400" x-text="item.date"></td>
                                <td class="px-4 py-4 sm:px-6 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:text-brand-500 hover:border-brand-500 dark:border-gray-800 dark:text-gray-400 dark:hover:text-brand-400">
                                            <x-svg.pencil class="size-4" />
                                        </button>
                                        <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-error-500 hover:border-error-500 hover:bg-error-50 dark:border-gray-800 dark:hover:bg-error-500/10">
                                            <x-svg.trash-bin class="size-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filtered.length === 0">
                            <td colspan="7" class="py-12 text-center text-gray-400 dark:text-gray-500">
                                <p class="text-sm font-medium">No projects found</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-gray-800">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Showing <span class="font-medium text-gray-800 dark:text-white" x-text="filtered.length > 0 ? (currentPage - 1) * pageSize + 1 : 0"></span> to
                    <span class="font-medium text-gray-800 dark:text-white" x-text="Math.min(currentPage * pageSize, filtered.length)"></span> of
                    <span class="font-medium text-gray-800 dark:text-white" x-text="filtered.length"></span> entries
                </div>

                <div class="flex items-center gap-1.5" x-show="totalPages > 1">
                    <button type="button" @click="setPage(currentPage - 1)" :disabled="currentPage <= 1"
                        class="flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">
                        <x-svg.chevron-left class="size-4 rtl:rotate-180" />
                    </button>

                    <template x-for="p in totalPages" :key="p">
                        <button type="button" @click="setPage(p)"
                            class="flex size-9 items-center justify-center rounded-lg text-sm font-semibold transition-colors"
                            :class="currentPage === p ? 'bg-brand-500 text-white shadow-theme-xs' : 'border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800'"
                            x-text="p">
                        </button>
                    </template>

                    <button type="button" @click="setPage(currentPage + 1)" :disabled="currentPage >= totalPages"
                        class="flex size-9 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-800">
                        <x-svg.chevron-right class="size-4 rtl:rotate-180" />
                    </button>
                </div>
            </div>

        </div>
    </x-common.component-card>
</div>
@endsection
