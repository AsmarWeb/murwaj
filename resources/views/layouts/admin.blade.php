<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'murwaj') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://unpkg.com/tailwindcss@^1.0/dist/tailwind.min.css">

    <!-- FAVICON -->
    <link rel="icon" href="{{ asset('favicon.png') }}">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles -->
    @livewireStyles
</head>

<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-EFEE07R6NT"></script>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());

    gtag('config', 'G-EFEE07R6NT');
</script>

<body class="font-sans antialiased leading-normal tracking-normal">
    <x-banner />

    <div
        x-data="{
            sidebarCollapsed: localStorage.getItem('murwaj-admin-sidebar-collapsed') === '1',
            mobileSidebarOpen: false,
            adminNavSearch: '',
            openGroups: {
                people: true,
                marketplace: true,
                content: true,
                account: true,
                team: true
            },
            matchesAdminNav(element) {
                const term = this.adminNavSearch.trim().toLowerCase();
                const text = (element.getAttribute('data-search') || '').toLowerCase();
                return !term || text.includes(term);
            }
        }"
        x-init="$watch('sidebarCollapsed', value => localStorage.setItem('murwaj-admin-sidebar-collapsed', value ? '1' : '0'))"
        @keydown.escape.window="mobileSidebarOpen = false"
        class="min-h-screen bg-slate-100 dark:bg-slate-950">

        {{-- MOBILE OVERLAY --}}
        <div
            x-show="mobileSidebarOpen"
            x-cloak
            x-transition.opacity
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
            aria-hidden="true"></div>

        {{-- SIDEBAR --}}
        <x-admin.navigation />

        {{-- MAIN CONTENT --}}
        <div class="min-h-screen transition-[margin] duration-300 ease-in-out"
            :class="sidebarCollapsed ? 'lg:ms-20' : 'lg:ms-72'">

            {{-- TOP BAR --}}
            <header
                class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 shadow-sm backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/90 sm:px-6 lg:px-8">

                <div class="flex min-w-0 items-center gap-3">
                    {{-- MOBILE MENU --}}
                    <button type="button"
                        @click="mobileSidebarOpen = true"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-600 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-orange-500/10 lg:hidden"
                        aria-label="Open navigation">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" />
                        </svg>
                    </button>

                    {{-- DESKTOP COLLAPSE --}}
                    <button type="button"
                        @click="sidebarCollapsed = !sidebarCollapsed"
                        class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-600 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-orange-500/10 lg:inline-flex"
                        :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        title="Toggle sidebar">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <path d="M9 4v16m4-10 2 2-2 2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <p class="truncate text-sm font-black text-slate-900 dark:text-white">
                            {{ $title ?? __('Admin Console') }}
                        </p>
                        <p class="hidden text-[11px] font-medium text-slate-400 sm:block">
                            murwaj.com / Administration
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    {{-- THEME TOGGLE --}}
                    <button id="theme-toggle" type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-600 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-orange-500/10"
                        aria-label="Toggle dark mode"
                        title="Toggle dark mode">
                        <svg id="theme-toggle-dark-icon" class="hidden h-5 w-5" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="4" />
                            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"
                                stroke-linecap="round" />
                        </svg>
                        <svg id="theme-toggle-light-icon" class="hidden h-5 w-5" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    {{-- USER --}}
                    <div class="hidden items-center gap-2 sm:flex">
                        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                            <img src="{{ Auth::user()->profile_photo_url }}"
                                alt="{{ Auth::user()->name }}"
                                class="h-9 w-9 rounded-full border border-slate-200 object-cover dark:border-slate-700">
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-orange-100 text-sm font-black text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                            </span>
                        @endif
                        <span class="max-w-36 truncate text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ Auth::user()->name }}
                        </span>
                    </div>
                </div>
            </header>

            {{-- PAGE --}}
            <main class="min-h-[calc(100vh-4rem)] p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        const MONTH_NAMES = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September',
            'October', 'November', 'December'
        ];
        const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

        function app() {
            return {
                showDatepicker: false,
                datepickerValue: '',

                month: '',
                year: '',
                no_of_days: [],
                blankdays: [],
                days: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],

                initDate() {
                    let today = new Date();
                    this.month = today.getMonth();
                    this.year = today.getFullYear();
                    this.datepickerValue = new Date(this.year, this.month, today.getDate()).toDateString();
                },

                isToday(date) {
                    const today = new Date();
                    const d = new Date(this.year, this.month, date);

                    return today.toDateString() === d.toDateString() ? true : false;
                },

                getDateValue(date) {
                    let selectedDate = new Date(this.year, this.month, date);
                    this.datepickerValue = selectedDate.toDateString();

                    this.$refs.date.value = selectedDate.getFullYear() + "-" + ('0' + selectedDate.getMonth()).slice(-2) +
                        "-" + ('0' + selectedDate.getDate()).slice(-2);

                    console.log(this.$refs.date.value);

                    this.showDatepicker = false;
                },

                getNoOfDays() {
                    let daysInMonth = new Date(this.year, this.month + 1, 0).getDate();

                    // find where to start calendar day of week
                    let dayOfWeek = new Date(this.year, this.month).getDay();
                    let blankdaysArray = [];
                    for (var i = 1; i <= dayOfWeek; i++) {
                        blankdaysArray.push(i);
                    }

                    let daysArray = [];
                    for (var i = 1; i <= daysInMonth; i++) {
                        daysArray.push(i);
                    }

                    this.blankdays = blankdaysArray;
                    this.no_of_days = daysArray;
                }
            }
        }
    </script>

    <script src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v2.x.x/dist/alpine.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @stack('modals')

    @livewireScripts
</body>

</html>
