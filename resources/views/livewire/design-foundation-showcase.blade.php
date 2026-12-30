<div class="min-h-dvh pb-24">
    <x-ui.header title="KasKelas" subtitle="Fondasi Desain Mobile-First">
        <x-slot:actions>
            <x-ui.badge variant="accent" size="xs" class="hidden xs:inline-flex">UI Kit</x-ui.badge>
        </x-slot:actions>
    </x-ui.header>

    <main class="mx-auto w-full max-w-2xl space-y-5 px-3 py-4 sm:px-4">
        {{-- Theme & Design System Overview Card --}}
        <x-ui.card variant="default" padding="md" class="space-y-3.5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-kk-text">Sistem Tema & Identitas</h2>
                        <x-ui.badge variant="income" size="xs" :dot="true">Dark & Light</x-ui.badge>
                    </div>
                    <p class="mt-0.5 text-xs text-kk-text-secondary">
                        Palet emerald transparan untuk komunikasi grup dan kas kelas tanpa warna hitam murni.
                    </p>
                </div>
            </div>

            <x-ui.theme-toggle variant="segmented" />

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="rounded-xl border border-kk-border bg-kk-bg p-2.5">
                    <span class="block h-3 w-full rounded-md bg-kk-accent"></span>
                    <p class="mt-1.5 text-[11px] font-semibold text-kk-text">Aksen Utama</p>
                </div>
                <div class="rounded-xl border border-kk-border bg-kk-bg p-2.5">
                    <span class="block h-3 w-full rounded-md bg-kk-income"></span>
                    <p class="mt-1.5 text-[11px] font-semibold text-kk-text">Pemasukan</p>
                </div>
                <div class="rounded-xl border border-kk-border bg-kk-bg p-2.5">
                    <span class="block h-3 w-full rounded-md bg-kk-expense"></span>
                    <p class="mt-1.5 text-[11px] font-semibold text-kk-text">Pengeluaran</p>
                </div>
                <div class="rounded-xl border border-kk-border bg-kk-bg p-2.5">
                    <span class="block h-3 w-full rounded-md bg-kk-warning"></span>
                    <p class="mt-1.5 text-[11px] font-semibold text-kk-text">Peringatan</p>
                </div>
            </div>
        </x-ui.card>

        {{-- 1. Home / Group List Preview --}}
        <section aria-labelledby="section-groups" class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 id="section-groups" class="text-sm font-bold text-kk-text">Daftar Grup & Aksi Utama</h2>
                <div class="flex items-center gap-2">
                    <x-ui.button
                        size="sm"
                        variant="secondary"
                        @click="$dispatch('open-sheet', 'demo-join-sheet')"
                    >
                        {{ __('kaskelas.actions.join_group') }}
                    </x-ui.button>
                    <x-ui.button
                        size="sm"
                        variant="primary"
                        @click="$dispatch('open-modal', 'demo-create-modal')"
                    >
                        {{ __('kaskelas.actions.create_group') }}
                    </x-ui.button>
                </div>
            </div>

            <div class="space-y-2.5">
                <x-ui.group-list-item
                    name="XII IPA 2 — Kas Angkatan"
                    preview="Alya (Admin): Iuran minggu ke-3 sudah direkap ya."
                    time="10:24"
                    :unread="3"
                    balance="Rp 1.850.000"
                />
                <x-ui.group-list-item
                    name="Panitia Buku Tahunan"
                    preview="Raka: Desain sampul revisi sudah diunggah."
                    time="Kemarin"
                    :unread="0"
                    :admin-only-balance="true"
                />
            </div>
        </section>

        {{-- 2. Group Workspace 4-Tab Bar & Contextual Views --}}
        <section aria-labelledby="section-workspace" class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 id="section-workspace" class="text-sm font-bold text-kk-text">Navigasi Ruang Grup (4 Tab)</h2>
                <x-ui.dropdown>
                    <x-slot:trigger>
                        <x-ui.button size="sm" variant="ghost" aria-label="Menu opsi grup">
                            Opsi
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </x-ui.button>
                    </x-slot:trigger>
                    <x-ui.dropdown-item @click="$dispatch('open-sheet', 'demo-join-sheet')">
                        Buka Bottom Sheet
                    </x-ui.dropdown-item>
                    <x-ui.dropdown-item @click="$dispatch('open-modal', 'demo-create-modal')">
                        Buka Modal Fokus
                    </x-ui.dropdown-item>
                    <x-ui.dropdown-item :danger="true" @click="$dispatch('toast', { variant: 'warning', title: 'Pratinjau UI', message: 'Aksi destruktif selalu meminta konfirmasi.' })">
                        Contoh Aksi Berisiko
                    </x-ui.dropdown-item>
                </x-ui.dropdown>
            </div>

            <x-ui.tabs>
                <x-ui.tab-item :active="$groupTab === 'chat'" wire:click="setGroupTab('chat')" badge="2">
                    {{ __('kaskelas.tabs.chat') }}
                </x-ui.tab-item>
                <x-ui.tab-item :active="$groupTab === 'finance'" wire:click="setGroupTab('finance')">
                    {{ __('kaskelas.tabs.finance') }}
                </x-ui.tab-item>
                <x-ui.tab-item :active="$groupTab === 'transactions'" wire:click="setGroupTab('transactions')">
                    {{ __('kaskelas.tabs.transactions') }}
                </x-ui.tab-item>
                <x-ui.tab-item :active="$groupTab === 'class_cash'" wire:click="setGroupTab('class_cash')">
                    {{ __('kaskelas.tabs.class_cash') }}
                </x-ui.tab-item>
            </x-ui.tabs>

            @if ($groupTab === 'chat')
                <x-ui.card variant="secondary" padding="md" class="space-y-3">
                    <div class="flex justify-center">
                        <x-ui.badge variant="neutral" size="xs">Hari Ini</x-ui.badge>
                    </div>

                    <x-ui.chat-bubble
                        sender="Alya Putri"
                        :is-admin="true"
                        time="09:42"
                        attachment="Struk_Spidol_Kelas.jpg"
                    >
                        Pembelian spidol dan penghapus papan tulis sudah dicatat di tab Transaksi.
                    </x-ui.chat-bubble>

                    <x-ui.chat-bubble
                        :outgoing="true"
                        time="09:45"
                        :read="true"
                        reply-to="Alya Putri: Pembelian spidol dan penghapus..."
                    >
                        Terima kasih Alya! Laporan bulanannya jadi rapi dan jelas.
                    </x-ui.chat-bubble>
                </x-ui.card>
            @elseif ($groupTab === 'finance')
                <x-ui.card variant="default" padding="md" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-medium text-kk-text-secondary">Saldo Kas Saat Ini</p>
                            <p class="kk-tabular text-2xl font-bold text-kk-text">Rp 1.850.000</p>
                        </div>
                        <x-ui.badge variant="income" size="sm" :dot="true">{{ __('kaskelas.visibility.public') }}</x-ui.badge>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3">
                            <p class="text-[11px] font-medium text-kk-text-secondary">Pemasukan</p>
                            <p class="kk-tabular mt-0.5 text-sm font-bold text-kk-income">+Rp 2.400.000</p>
                        </div>
                        <div class="rounded-xl border border-kk-border bg-kk-bg-secondary p-3">
                            <p class="text-[11px] font-medium text-kk-text-secondary">Pengeluaran</p>
                            <p class="kk-tabular mt-0.5 text-sm font-bold text-kk-expense">-Rp 550.000</p>
                        </div>
                    </div>

                    <x-ui.weekly-chart />
                </x-ui.card>
            @elseif ($groupTab === 'transactions')
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.button size="sm" :variant="$filterType === 'all' ? 'primary' : 'secondary'" wire:click="setFilterType('all')">Semua</x-ui.button>
                        <x-ui.button size="sm" :variant="$filterType === 'income' ? 'income' : 'secondary'" wire:click="setFilterType('income')">Pemasukan</x-ui.button>
                        <x-ui.button size="sm" :variant="$filterType === 'expense' ? 'expense' : 'secondary'" wire:click="setFilterType('expense')">Pengeluaran</x-ui.button>
                    </div>

                    @if ($filterType !== 'expense')
                        <x-ui.transaction-item
                            type="income"
                            title="Iuran Kas Mingguan (32 siswa)"
                            category="Iuran"
                            amount="Rp 640.000"
                            date="16 Des 2026 • 08:15"
                            recorder="Alya Putri"
                            visibility="{{ __('kaskelas.visibility.public') }}"
                            visibility-variant="income"
                        />
                    @endif

                    @if ($filterType !== 'income')
                        <x-ui.transaction-item
                            type="expense"
                            title="Spidol Boardmarker & Penghapus"
                            category="Perlengkapan"
                            amount="Rp 85.000"
                            date="15 Des 2026 • 14:30"
                            recorder="Alya Putri"
                            visibility="{{ __('kaskelas.visibility.admin_only') }}"
                            visibility-variant="warning"
                            :has-receipt="true"
                        />
                    @endif
                </div>
            @else
                <x-ui.card variant="default" padding="md" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="admin">{{ __('kaskelas.roles.admin') }}: 2</x-ui.badge>
                            <x-ui.badge variant="member">{{ __('kaskelas.roles.member') }}: 30</x-ui.badge>
                        </div>
                        <x-ui.button size="sm" variant="outline" @click="$dispatch('open-sheet', 'demo-join-sheet')">
                            {{ __('kaskelas.actions.invite') }}
                        </x-ui.button>
                    </div>

                    <div class="flex items-center justify-between gap-3 rounded-xl border border-kk-border bg-kk-bg-secondary p-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-ui.avatar name="Alya Putri" size="sm" :online="true" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-kk-text">Alya Putri</p>
                                <p class="text-[11px] text-kk-text-muted">Bergabung 12 Jul 2026</p>
                            </div>
                        </div>
                        <x-ui.badge variant="admin">{{ __('kaskelas.roles.admin') }}</x-ui.badge>
                    </div>
                </x-ui.card>
            @endif
        </section>

        {{-- 3. Form Controls & International Country Code Selector --}}
        <section aria-labelledby="section-forms" class="space-y-3">
            <h2 id="section-forms" class="text-sm font-bold text-kk-text">Komponen Formulir & Pemilih Kode Negara</h2>

            <x-ui.card variant="default" padding="md" class="space-y-4">
                <x-ui.input
                    label="Nama Lengkap"
                    name="demo_name"
                    placeholder="Contoh: Dimas Pratama"
                    hint="Ditampilkan pada daftar anggota dan pencatat transaksi."
                />

                <x-ui.country-code-selector
                    label="Nomor WhatsApp / HP"
                    country-name="demo_country_code"
                    phone-name="demo_phone"
                    default-iso="ID"
                    initial-phone="0812 3456 7890"
                />

                <x-ui.select
                    label="Visibilitas Saldo"
                    name="demo_visibility"
                    :options="[
                        'public' => 'Publik Grup (Semua Anggota)',
                        'admin_only' => 'Hanya Admin',
                    ]"
                />

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <x-ui.popover align="left">
                        <x-slot:trigger>
                            <x-ui.button variant="secondary" size="sm">Contoh Popover</x-ui.button>
                        </x-slot:trigger>
                        <div class="space-y-1.5">
                            <p class="text-xs font-bold text-kk-text">Menu Kontekstual Ringkas</p>
                            <p class="text-xs text-kk-text-secondary">
                                Popover digunakan untuk info cepat tanpa berpindah halaman.
                            </p>
                        </div>
                    </x-ui.popover>

                    <div class="flex items-center gap-2">
                        <x-ui.button
                            variant="outline"
                            size="sm"
                            @click="$dispatch('toast', { variant: 'success', title: 'Tema Tersimpan', message: 'Preferensi tampilan diperbarui secara real-time.' })"
                        >
                            Uji Toast Sukses
                        </x-ui.button>
                        <x-ui.button variant="primary" size="sm" :loading="true">
                            Menyimpan...
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        </section>

        {{-- 4. Feedback, Empty & Loading States --}}
        <section aria-labelledby="section-states" class="space-y-3">
            <h2 id="section-states" class="text-sm font-bold text-kk-text">Status Notifikasi, Loading & Kosong</h2>

            <div class="space-y-2.5">
                <x-ui.alert variant="success" title="Fondasi Desain Siap" :dismissible="true">
                    Semua komponen telah memakai token warna semantik untuk light mode dan dark mode.
                </x-ui.alert>

                <x-ui.alert variant="error" title="Contoh Pesan Error">
                    Ukuran lampiran melebihi batas atau format tidak didukung.
                </x-ui.alert>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-ui.empty-state
                    title="Belum ada transaksi"
                    description="Catatan pemasukan atau pengeluaran grup akan tampil di sini."
                >
                    <x-slot:action>
                        <x-ui.button size="sm" variant="primary" @click="$dispatch('open-modal', 'demo-create-modal')">
                            Buat Contoh
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>

                <div class="space-y-2.5">
                    <x-ui.loading variant="spinner" label="Memuat ringkasan kas..." />
                    <x-ui.loading variant="card" />
                </div>
            </div>
        </section>
    </main>

    {{-- Focused Modal Preview --}}
    <x-ui.modal name="demo-create-modal" title="Contoh Modal Terfokus" subtitle="Digunakan untuk formulir singkat atau konfirmasi">
        <div class="space-y-3">
            <x-ui.input label="Nama Grup" name="modal_group_name" placeholder="Contoh: XII IPA 2" />
            <x-ui.select
                label="Visibilitas Saldo Awal"
                name="modal_visibility"
                :options="['public' => 'Publik Grup', 'admin_only' => 'Hanya Admin']"
            />
        </div>
        <x-slot:footer>
            <div class="flex items-center justify-end gap-2">
                <x-ui.button variant="ghost" @click="$dispatch('close-modal', 'demo-create-modal')">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                <x-ui.button variant="primary" @click="$dispatch('close-modal', 'demo-create-modal'); $dispatch('toast', { variant: 'info', title: 'Pratinjau Modal', message: 'Aksi form grup akan diimplementasikan pada tahap berikutnya.' })">
                    {{ __('kaskelas.actions.save') }}
                </x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Mobile Bottom Sheet Preview --}}
    <x-ui.bottom-sheet name="demo-join-sheet" title="Contoh Mobile Bottom Sheet" subtitle="Pola interaksi pilihan ringkas di layar mobile">
        <div class="space-y-3">
            <x-ui.input label="Kode Undangan Grup" name="sheet_invite_code" placeholder="KLS-8492" />
            <x-ui.alert variant="info">
                Bottom sheet memastikan jempol pengguna nyaman berinteraksi pada layar 360px–430px.
            </x-ui.alert>
        </div>
        <x-slot:footer>
            <div class="grid grid-cols-2 gap-2">
                <x-ui.button variant="secondary" @click="$dispatch('close-sheet', 'demo-join-sheet')">{{ __('kaskelas.actions.close') }}</x-ui.button>
                <x-ui.button variant="primary" @click="$dispatch('close-sheet', 'demo-join-sheet'); $dispatch('toast', { variant: 'success', title: 'Pratinjau Sheet', message: 'Bottom sheet berhasil diuji.' })">
                    Lanjutkan
                </x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.bottom-sheet>

    {{-- Accessible Bottom Navigation --}}
    <x-ui.bottom-nav>
        <x-ui.bottom-nav-item :active="$bottomTab === 'home'" label="{{ __('kaskelas.nav.home') }}" wire:click="setBottomTab('home')">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6.5h-5V21H4a1 1 0 01-1-1v-9.5z" />
            </svg>
        </x-ui.bottom-nav-item>

        <x-ui.bottom-nav-item :active="$bottomTab === 'notifications'" label="{{ __('kaskelas.nav.notifications') }}" badge="3" wire:click="setBottomTab('notifications')">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
        </x-ui.bottom-nav-item>

        <x-ui.bottom-nav-item :active="$bottomTab === 'settings'" label="{{ __('kaskelas.nav.settings') }}" wire:click="setBottomTab('settings')">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
        </x-ui.bottom-nav-item>
    </x-ui.bottom-nav>
</div>
