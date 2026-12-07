<aside
    class="fixed inset-y-0 start-0 z-50 flex w-72 flex-col border-e border-white/10 bg-slate-950 text-white shadow-2xl transition-all duration-300 ease-in-out"
    :class="[
        sidebarCollapsed ? 'lg:w-20' : 'lg:w-72',
        mobileSidebarOpen ? 'translate-x-0' : 'ltr:-translate-x-full rtl:translate-x-full lg:translate-x-0'
    ]"
    aria-label="Admin sidebar">

    {{-- BRAND --}}
    <div class="flex h-20 shrink-0 items-center justify-between border-b border-white/10 px-4">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1.5">
                <x-application-mark class="h-9 w-auto" />
            </span>

            <span x-show="!sidebarCollapsed" x-cloak class="min-w-0">
                <span class="block truncate text-base font-black tracking-wide text-white">murwaj.com</span>
                <span class="mt-0.5 block text-[10px] font-bold uppercase tracking-[0.2em] text-orange-400">
                    Admin Console
                </span>
            </span>
        </a>

        <button type="button"
            @click="mobileSidebarOpen = false"
            class="rounded-lg p-2 text-slate-400 transition hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="Close navigation">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
            </svg>
        </button>
    </div>

    {{-- SEARCH --}}
    <div x-show="!sidebarCollapsed" x-cloak class="shrink-0 px-4 py-4">
        <label for="admin-navigation-search" class="sr-only">Search navigation</label>
        <div class="relative">
            <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path d="m20 20-4-4" stroke-linecap="round" />
            </svg>

            <input id="admin-navigation-search"
                type="search"
                x-model="adminNavSearch"
                @input="if (adminNavSearch) { Object.keys(openGroups).forEach(key => openGroups[key] = true) }"
                placeholder="Search menu..."
                class="w-full rounded-xl border border-white/10 bg-white/5 py-2.5 pe-3 ps-10 text-sm text-white placeholder:text-slate-500 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
        </div>
    </div>

    {{-- NAVIGATION --}}
    <nav class="scrollbar-hide flex-1 space-y-5 overflow-y-auto px-3 pb-5"
        aria-label="Main administration">

        {{-- OVERVIEW --}}
        <div>
            <p x-show="!sidebarCollapsed" x-cloak
                class="mb-2 px-3 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">
                Overview
            </p>

            <a href="{{ route('admin.dashboard') }}"
                data-search="dashboard لوحة التحكم overview"
                x-show="matchesAdminNav($el)"
                @click="mobileSidebarOpen = false"
                title="Dashboard"
                class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition
                    {{ request()->routeIs('admin.dashboard') ? 'bg-orange-500/15 text-orange-300 ring-1 ring-inset ring-orange-500/30' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="3" y="3" width="8" height="8" rx="2" />
                    <rect x="13" y="3" width="8" height="5" rx="2" />
                    <rect x="13" y="10" width="8" height="11" rx="2" />
                    <rect x="3" y="13" width="8" height="8" rx="2" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>Dashboard</span>
            </a>
        </div>

        {{-- PEOPLE & ACCESS --}}
        <section>
            <button type="button"
                @click="openGroups.people = !openGroups.people"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-start text-[10px] font-black uppercase tracking-[0.16em] text-slate-500 transition hover:bg-white/5 hover:text-slate-300"
                title="People & Access">
                <svg class="h-5 w-5 shrink-0 text-orange-400" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak class="flex-1">People & Access</span>
                <svg x-show="!sidebarCollapsed" x-cloak
                    :class="openGroups.people ? 'rotate-180' : ''"
                    class="h-4 w-4 shrink-0 transition-transform"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <div x-show="openGroups.people || adminNavSearch" x-cloak class="mt-1 space-y-1"
                :class="sidebarCollapsed ? 'lg:space-y-2' : 'ps-2'">

                <a href="{{ route('user.index') }}" data-search="users user المستخدمون"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Users"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('user.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M20 8v6m3-3h-6" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Users</span>
                </a>

                <a href="{{ route('role.index') }}" data-search="roles role الأدوار"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Roles"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('role.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z" />
                        <path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Roles</span>
                </a>

                <a href="{{ route('permission.index') }}" data-search="permissions permission الصلاحيات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Permissions"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('permission.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="8" cy="15" r="4" />
                        <path d="m11 12 9-9m-3 3 3 3m-7 1 3 3" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Permissions</span>
                </a>

                <a href="{{ route('subscribers.index') }}" data-search="subscribers newsletter المشتركين"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Subscribers"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('subscribers.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="5" width="18" height="14" rx="2" />
                        <path d="m3 7 9 6 9-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Subscribers</span>
                </a>

                <a href="{{ route('contacts.index') }}" data-search="contacts messages التواصل"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Contacts"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('contacts.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Contacts</span>
                </a>

                <a href="{{ route('leads.index') }}" data-search="leads العملاء المحتملين"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Leads"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('leads.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 19V5m0 0h13l-2.5 4L17 13H4" stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Leads</span>
                </a>
            </div>
        </section>

        {{-- MARKETPLACE --}}
        <section>
            <button type="button"
                @click="openGroups.marketplace = !openGroups.marketplace"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-start text-[10px] font-black uppercase tracking-[0.16em] text-slate-500 transition hover:bg-white/5 hover:text-slate-300"
                title="Marketplace">
                <svg class="h-5 w-5 shrink-0 text-orange-400" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8">
                    <path d="M3 9h18l-1.5-6h-15L3 9Z" stroke-linejoin="round" />
                    <path d="M5 9v12h14V9M9 21v-7h6v7" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak class="flex-1">Marketplace</span>
                <svg x-show="!sidebarCollapsed" x-cloak
                    :class="openGroups.marketplace ? 'rotate-180' : ''"
                    class="h-4 w-4 shrink-0 transition-transform"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <div x-show="openGroups.marketplace || adminNavSearch" x-cloak class="mt-1 space-y-1"
                :class="sidebarCollapsed ? 'lg:space-y-2' : 'ps-2'">

                <a href="{{ route('shops.index') }}" data-search="shops stores المتاجر"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Shops"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('shops.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M3 10h18M5 10v10h14V10M4 10l1-7h14l1 7" stroke-linejoin="round" />
                        <path d="M9 20v-6h6v6" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Shops</span>
                </a>

                <a href="{{ route('listings.index') }}" data-search="listings products المنتجات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Listings"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('listings.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Listings</span>
                </a>

                <a href="{{ route('invoices.index') }}" data-search="invoices billing الفواتير"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Invoices"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('invoices.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" stroke-linejoin="round" />
                        <path d="M9 8h6M9 12h6M9 16h3" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Invoices</span>
                </a>

                <a href="{{ route('digital-products.index') }}" data-search="digital products المنتجات الرقمية"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Digital Products"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('digital-products.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="4" width="18" height="13" rx="2" />
                        <path d="M8 21h8m-4-4v4m-2-11 2-2 2 2m-2-2v5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Digital Products</span>
                </a>

                <a href="{{ route('suppliers.index') }}" data-search="suppliers الموردون"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Suppliers"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('suppliers.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M3 7h11v11H3zM14 11h4l3 3v4h-7z" stroke-linejoin="round" />
                        <circle cx="7.5" cy="19" r="1.5" />
                        <circle cx="17.5" cy="19" r="1.5" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Suppliers</span>
                </a>

                <a href="{{ route('brands.index') }}" data-search="brands العلامات التجارية"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Brands"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('brands.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"
                            stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Brands</span>
                </a>
            </div>
        </section>

        {{-- CONTENT & DISCOVERY --}}
        <section>
            <button type="button"
                @click="openGroups.content = !openGroups.content"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-start text-[10px] font-black uppercase tracking-[0.16em] text-slate-500 transition hover:bg-white/5 hover:text-slate-300"
                title="Content & Discovery">
                <svg class="h-5 w-5 shrink-0 text-orange-400" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8">
                    <path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak class="flex-1">Content & Discovery</span>
                <svg x-show="!sidebarCollapsed" x-cloak
                    :class="openGroups.content ? 'rotate-180' : ''"
                    class="h-4 w-4 shrink-0 transition-transform"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <div x-show="openGroups.content || adminNavSearch" x-cloak class="mt-1 space-y-1"
                :class="sidebarCollapsed ? 'lg:space-y-2' : 'ps-2'">

                <a href="{{ route('sections.index') }}" data-search="sections الأقسام الرئيسية"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Sections"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('sections.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 5h16M4 12h16M4 19h16" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Sections</span>
                </a>

                <a href="{{ route('categories.index') }}" data-search="categories التصنيفات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Categories"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('categories.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="3" width="8" height="8" rx="1.5" />
                        <rect x="13" y="3" width="8" height="8" rx="1.5" />
                        <rect x="3" y="13" width="8" height="8" rx="1.5" />
                        <rect x="13" y="13" width="8" height="8" rx="1.5" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Categories</span>
                </a>

                <a href="{{ route('subcategories.index') }}" data-search="subcategories التصنيفات الفرعية"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Subcategories"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('subcategories.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M5 4h14M5 10h9M5 16h6M5 22h14" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Subcategories</span>
                </a>

                <a href="{{ route('pages.index') }}" data-search="pages الصفحات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Pages"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('pages.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M6 3h9l5 5v13H6z" stroke-linejoin="round" />
                        <path d="M14 3v6h6M9 13h8M9 17h8" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Pages</span>
                </a>

                <a href="{{ route('services.index') }}" data-search="services الخدمات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Services"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('services.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="12" r="3" />
                        <path d="m19.4 15 .1.1a2 2 0 1 1-2.8 2.8l-.1-.1a2 2 0 0 0-3.4 1.4v.3a2 2 0 1 1-4 0v-.2A2 2 0 0 0 5.8 17l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A2 2 0 0 0 1.6 11H1.5a2 2 0 1 1 0-4h.2A2 2 0 0 0 3.1 3.6L3 3.5a2 2 0 1 1 2.8-2.8l.1.1A2 2 0 0 0 9.3 1.6v-.1a2 2 0 1 1 4 0v.2a2 2 0 0 0 3.4 1.4l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a2 2 0 0 0 1.4 3.4h.2a2 2 0 1 1 0 4h-.2a2 2 0 0 0-1.5 1.7Z"
                            transform="translate(2 2) scale(.83)" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Services</span>
                </a>

                <a href="{{ route('features.index') }}" data-search="features المميزات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Features"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('features.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="m12 3 2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3Z"
                            stroke-linejoin="round" />
                        <path d="m19 14 1.2 3.1L23 18l-2.8 1-1.2 3-1.2-3-2.8-1 2.8-.9L19 14Z"
                            stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Features</span>
                </a>

                <a href="{{ route('project-explorer') }}" data-search="project explorer المشاريع"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Project Explorer"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('project-explorer') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-4-4M11 7v8m-4-4h8" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Project Explorer</span>
                </a>

                <a href="{{ route('mobile-home.index') }}" data-search="mobile home app home الصفحة الرئيسية للتطبيق"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Mobile Home"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('mobile-home.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="6" y="2" width="12" height="20" rx="2.5" />
                        <path d="M10 18h4" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Mobile Home</span>
                </a>
            </div>
        </section>

        {{-- ACCOUNT & MODERATION --}}
        <section>
            <button type="button"
                @click="openGroups.account = !openGroups.account"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-start text-[10px] font-black uppercase tracking-[0.16em] text-slate-500 transition hover:bg-white/5 hover:text-slate-300"
                title="Manage Account">
                <svg class="h-5 w-5 shrink-0 text-orange-400" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" stroke-linecap="round" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak class="flex-1">Manage Account</span>
                <svg x-show="!sidebarCollapsed" x-cloak
                    :class="openGroups.account ? 'rotate-180' : ''"
                    class="h-4 w-4 shrink-0 transition-transform"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>

            <div x-show="openGroups.account || adminNavSearch" x-cloak class="mt-1 space-y-1"
                :class="sidebarCollapsed ? 'lg:space-y-2' : 'ps-2'">

                <a href="{{ route('reports.index') }}"
                    data-search="reports complaints moderation الشكاوى البلاغات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false"
                    title="Reports & Complaints"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('reports.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3 3 20h18L12 3Z" stroke-linejoin="round" />
                        <path d="M12 9v5m0 3h.01" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Reports & Complaints</span>
                </a>

                <a href="{{ route('settings.index') }}" data-search="settings الإعدادات"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Settings"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('settings.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="12" r="3" />
                        <path d="m19.4 15 .1.1a2 2 0 0 1-2.8 2.8l-.1-.1a2 2 0 0 0-3.4 1.4v.2a2 2 0 0 1-4 0v-.2a2 2 0 0 0-3.4-1.4l-.1.1a2 2 0 0 1-2.8-2.8l.1-.1A2 2 0 0 0 1.6 12H1.5a2 2 0 0 1 0-4h.2a2 2 0 0 0 1.4-3.4L3 4.5a2 2 0 0 1 2.8-2.8l.1.1a2 2 0 0 0 3.4-1.4v-.1a2 2 0 0 1 4 0v.2a2 2 0 0 0 3.4 1.4l.1-.1a2 2 0 0 1 2.8 2.8l-.1.1a2 2 0 0 0 1.4 3.4h.2a2 2 0 0 1 0 4h-.2a2 2 0 0 0-1.5 1.7Z"
                            transform="translate(2 2) scale(.83)" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Settings</span>
                </a>

                @php
                    $pendingDeveloperCount = \App\Models\Developer::where('approved', false)->count();
                @endphp

                <a href="{{ route('developers.index') }}" data-search="developers المطورون"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Developers"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('developers.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="m8 8-4 4 4 4m8-8 4 4-4 4m-3-10-2 12" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak class="flex-1">Developers</span>
                    @if ($pendingDeveloperCount > 0)
                        <span x-show="!sidebarCollapsed" x-cloak
                            class="rounded-full bg-orange-500 px-2 py-0.5 text-[10px] font-black text-white">
                            {{ $pendingDeveloperCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('profile.show') }}" data-search="profile edit profile الملف الشخصي"
                    x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Edit Profile"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                    {{ request()->routeIs('profile.show') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M5 21a7 7 0 0 1 14 0" stroke-linecap="round" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Edit Profile</span>
                </a>

                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <a href="{{ route('api-tokens.index') }}" data-search="api tokens developer api مفاتيح api"
                        x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="API Tokens"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition
                        {{ request()->routeIs('api-tokens.*') ? 'bg-orange-500/15 font-bold text-orange-300' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="8" cy="15" r="4" />
                            <path d="m11 12 9-9m-3 3 3 3m-7 1 3 3" stroke-linecap="round" />
                        </svg>
                        <span x-show="!sidebarCollapsed" x-cloak>API Tokens</span>
                    </a>
                @endif
            </div>
        </section>

        {{-- TEAM MANAGEMENT --}}
        @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
            <section>
                <button type="button"
                    @click="openGroups.team = !openGroups.team"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-start text-[10px] font-black uppercase tracking-[0.16em] text-slate-500 transition hover:bg-white/5 hover:text-slate-300"
                    title="Manage Team">
                    <svg class="h-5 w-5 shrink-0 text-orange-400" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.8">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm11 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-cloak class="flex-1">Manage Team</span>
                    <svg x-show="!sidebarCollapsed" x-cloak
                        :class="openGroups.team ? 'rotate-180' : ''"
                        class="h-4 w-4 shrink-0 transition-transform"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                <div x-show="openGroups.team || adminNavSearch" x-cloak class="mt-1 space-y-1"
                    :class="sidebarCollapsed ? 'lg:space-y-2' : 'ps-2'">

                    <a href="{{ route('teams.show', Auth::user()->currentTeam->id) }}"
                        data-search="team settings الفريق"
                        x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Team Settings"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-300 transition hover:bg-white/5 hover:text-white">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 6h16v14H4zM8 6V4h8v2M8 11h8M8 15h5" stroke-linejoin="round" />
                        </svg>
                        <span x-show="!sidebarCollapsed" x-cloak>Team Settings</span>
                    </a>

                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                        <a href="{{ route('teams.create') }}" data-search="create team إنشاء فريق"
                            x-show="matchesAdminNav($el)" @click="mobileSidebarOpen = false" title="Create Team"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-300 transition hover:bg-white/5 hover:text-white">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M12 5v14m-7-7h14" stroke-linecap="round" />
                            </svg>
                            <span x-show="!sidebarCollapsed" x-cloak>Create Team</span>
                        </a>
                    @endcan

                    @if (Auth::user()->allTeams()->count() > 1)
                        @foreach (Auth::user()->allTeams() as $team)
                            <x-switchable-team :team="$team" component="responsive-nav-link" />
                        @endforeach
                    @endif
                </div>
            </section>
        @endif
    </nav>

    {{-- USER / SIDEBAR FOOTER --}}
    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="mb-2 flex items-center gap-3 rounded-xl px-2 py-2">
            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                <img src="{{ Auth::user()->profile_photo_url }}"
                    alt="{{ Auth::user()->name }}"
                    class="h-9 w-9 shrink-0 rounded-full border border-white/10 object-cover">
            @else
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-orange-500/15 text-sm font-black text-orange-300">
                    {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                </span>
            @endif

            <div x-show="!sidebarCollapsed" x-cloak class="min-w-0 flex-1">
                <p class="truncate text-xs font-bold text-white">{{ Auth::user()->name }}</p>
                <p class="truncate text-[10px] text-slate-500">{{ Auth::user()->email }}</p>
            </div>
        </div>

        <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer"
            title="View Website"
            class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-300 transition hover:bg-white/5 hover:text-white">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9" />
                <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18" />
            </svg>
            <span x-show="!sidebarCollapsed" x-cloak>View Website</span>
            <svg x-show="!sidebarCollapsed" x-cloak class="ms-auto h-3.5 w-3.5"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 3h7v7m-1-6L10 14M19 13v7H4V5h7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" title="Log Out"
                class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-start text-sm text-slate-300 transition hover:bg-red-500/10 hover:text-red-300">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"
                        stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span x-show="!sidebarCollapsed" x-cloak>Log Out</span>
            </button>
        </form>

        <button type="button"
            @click="sidebarCollapsed = !sidebarCollapsed"
            class="mt-2 hidden w-full items-center justify-center gap-2 rounded-xl border border-white/10 px-3 py-2.5 text-xs font-bold text-slate-400 transition hover:border-orange-500/40 hover:bg-orange-500/10 hover:text-orange-300 lg:flex"
            :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'">
            <svg class="h-4 w-4 shrink-0 transition-transform"
                :class="sidebarCollapsed ? 'rotate-180' : ''"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="16" rx="2" />
                <path d="M9 4v16m4-10 2 2-2 2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span x-show="!sidebarCollapsed" x-cloak>Collapse Sidebar</span>
        </button>
    </div>
</aside>
