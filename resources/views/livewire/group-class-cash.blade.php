<div class="min-h-dvh pb-16">
    <x-group-workspace-header
        :group="$group"
        active-tab="class_cash"
        :member-count="$group->activeMemberships()->count()"
    />

    <main class="kk-page-transition mx-auto w-full max-w-lg space-y-4 px-3.5 py-4 sm:px-4 lg:max-w-4xl">
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-kk-accent/20 bg-kk-accent-soft text-kk-accent">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 8.5h15a3 3 0 0 1 3 3v6a2 2 0 0 1-2 2H5a3 3 0 0 1-3-3v-9a3 3 0 0 1 3-3h13" />
                        <path d="M2 9h15a2 2 0 0 1 2 2v2h-4a2 2 0 0 0 0 4h6" />
                        <path d="M17 13h.01" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 class="font-display text-xl font-bold leading-tight text-kk-text sm:text-2xl">{{ __('kaskelas.class_cash.title') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-kk-text-secondary">{{ __('kaskelas.class_cash.subtitle') }}</p>
                </div>
            </div>
            @if ($isAdmin)
                <x-ui.button variant="primary" size="sm" wire:click="openCreateStudent" class="shrink-0">
                    <span aria-hidden="true">+</span>
                    <span class="hidden sm:inline">{{ __('kaskelas.class_cash.add_student') }}</span>
                    <span class="sm:hidden">{{ __('kaskelas.actions.add') }}</span>
                </x-ui.button>
            @endif
        </div>

        <section aria-label="{{ __('kaskelas.class_cash.summary') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @foreach ([
                ['label' => __('kaskelas.class_cash.total_students'), 'value' => $summary['total'], 'tone' => 'text-kk-text'],
                ['label' => __('kaskelas.class_cash.paid'), 'value' => $summary['paid'], 'tone' => 'text-kk-income'],
                ['label' => __('kaskelas.class_cash.unpaid'), 'value' => $summary['unpaid'], 'tone' => 'text-kk-expense'],
                ['label' => __('kaskelas.class_cash.total_arrears'), 'value' => 'Rp ' . number_format($summary['arrears'], 0, ',', '.'), 'tone' => 'text-kk-accent'],
            ] as $card)
                <div class="min-w-0 rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 shadow-xs sm:p-4">
                    <p class="truncate text-[11px] font-medium text-kk-text-secondary">{{ $card['label'] }}</p>
                    <p class="mt-1 truncate font-display text-lg font-bold {{ $card['tone'] }} kk-tabular">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </section>

        @if ($students->isEmpty())
            <x-ui.empty-state
                title="{{ __('kaskelas.class_cash.empty_title') }}"
                description="{{ __('kaskelas.class_cash.empty_description') }}"
            />
        @else
            <section aria-label="{{ __('kaskelas.class_cash.student_list') }}" class="space-y-2.5 md:hidden">
                @foreach ($students as $student)
                    <article wire:key="cash-student-mobile-{{ $student->id }}" class="rounded-2xl border border-kk-border/70 bg-kk-card p-3.5 shadow-xs">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-bold text-kk-text">{{ $student->name }}</h3>
                                <p class="mt-1 text-xs text-kk-text-secondary">{{ __('kaskelas.class_cash.arrears') }}</p>
                                <p class="font-display text-sm font-semibold text-kk-text kk-tabular">Rp {{ number_format($student->arrears_idr, 0, ',', '.') }}</p>
                            </div>
                            @if ($isAdmin)
                                <div class="flex shrink-0 items-center gap-1">
                                    <button type="button" wire:click="openEditStudent({{ $student->id }})" class="kk-interactive flex h-10 w-10 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-accent-soft hover:text-kk-accent" aria-label="{{ __('kaskelas.class_cash.edit_student', ['name' => $student->name]) }}">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M13.586 3.586a2 2 0 112.828 2.828l-8.5 8.5a1 1 0 01-.465.263l-3.5 1a1 1 0 01-1.24-1.24l1-3.5a1 1 0 01.263-.465l8.5-8.5z"/><path d="M12.172 5l2.828 2.828"/></svg>
                                    </button>
                                    <button type="button" wire:click="confirmDeleteStudent({{ $student->id }})" class="kk-interactive flex h-10 w-10 items-center justify-center rounded-xl text-kk-text-secondary hover:bg-kk-expense-soft hover:text-kk-expense" aria-label="{{ __('kaskelas.class_cash.delete_student', ['name' => $student->name]) }}">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.5 2a1.5 1.5 0 00-1.415 1H4.75a.75.75 0 000 1.5h.373l.69 10.035A2.75 2.75 0 008.556 17h2.888a2.75 2.75 0 002.743-2.465l.69-10.035h.373a.75.75 0 000-1.5h-2.335A1.5 1.5 0 0011.5 2h-3zM7.25 4.5l.68 9.932a1.25 1.25 0 001.247 1.118h2.646a1.25 1.25 0 001.247-1.118l.68-9.932h-6.5z" clip-rule="evenodd"/></svg>
                                    </button>
                                </div>
                            @endif
                        </div>
                        @if ($isAdmin)
                            <button type="button" wire:click="togglePaymentStatus({{ $student->id }})" class="kk-interactive mt-3 inline-flex min-h-10 items-center rounded-full px-3 text-xs font-semibold {{ $student->is_paid ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}">
                                {{ $student->is_paid ? __('kaskelas.class_cash.paid') : __('kaskelas.class_cash.unpaid') }}
                                <span class="sr-only">— {{ __('kaskelas.class_cash.toggle_status') }}</span>
                            </button>
                        @else
                            <span class="mt-3 inline-flex min-h-8 items-center rounded-full px-3 text-xs font-semibold {{ $student->is_paid ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}">
                                {{ $student->is_paid ? __('kaskelas.class_cash.paid') : __('kaskelas.class_cash.unpaid') }}
                            </span>
                        @endif
                    </article>
                @endforeach
            </section>

            <div class="hidden overflow-hidden rounded-2xl border border-kk-border/70 bg-kk-card shadow-xs md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-kk-bg-secondary text-xs font-semibold text-kk-text-secondary">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('kaskelas.class_cash.student_name') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('kaskelas.class_cash.arrears') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('kaskelas.class_cash.status') }}</th>
                            @if ($isAdmin)<th scope="col" class="px-4 py-3 text-right">{{ __('kaskelas.class_cash.actions') }}</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-kk-border/60">
                        @foreach ($students as $student)
                            <tr wire:key="cash-student-desktop-{{ $student->id }}" class="transition-colors hover:bg-kk-bg-secondary/50">
                                <th scope="row" class="px-4 py-3 font-semibold text-kk-text">{{ $student->name }}</th>
                                <td class="px-4 py-3 text-kk-text kk-tabular">Rp {{ number_format($student->arrears_idr, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    @if ($isAdmin)
                                        <button type="button" wire:click="togglePaymentStatus({{ $student->id }})" class="kk-interactive rounded-full px-3 py-1.5 text-xs font-semibold {{ $student->is_paid ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}">
                                            {{ $student->is_paid ? __('kaskelas.class_cash.paid') : __('kaskelas.class_cash.unpaid') }}
                                        </button>
                                    @else
                                        <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $student->is_paid ? 'bg-kk-income-soft text-kk-income' : 'bg-kk-expense-soft text-kk-expense' }}">{{ $student->is_paid ? __('kaskelas.class_cash.paid') : __('kaskelas.class_cash.unpaid') }}</span>
                                    @endif
                                </td>
                                @if ($isAdmin)
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <x-ui.button size="sm" variant="ghost" wire:click="openEditStudent({{ $student->id }})">{{ __('kaskelas.actions.edit') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost" wire:click="confirmDeleteStudent({{ $student->id }})" class="text-kk-expense">{{ __('kaskelas.actions.delete') }}</x-ui.button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </main>

    @if ($showStudentModal && $isAdmin)
        <div class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="student-modal-title" x-data @keydown.escape.window="$wire.set('showStudentModal', false)">
            <div wire:click="$set('showStudentModal', false)" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>
            <form wire:submit="saveStudent" class="kk-modal-panel relative z-10 max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-2xl border border-kk-border bg-kk-card p-4 text-kk-text shadow-2xl sm:p-5">
                <h2 id="student-modal-title" class="text-base font-bold">{{ $editingStudentId ? __('kaskelas.class_cash.edit_title') : __('kaskelas.class_cash.add_title') }}</h2>
                <p class="mt-1 text-xs text-kk-text-secondary">{{ __('kaskelas.class_cash.form_description') }}</p>

                <div class="mt-4 space-y-3">
                    <x-ui.input :label="__('kaskelas.class_cash.student_name')" name="studentName" wire:model="studentName" :error="$errors->first('studentName')" required />
                    <x-ui.input :label="__('kaskelas.class_cash.arrears')" name="studentArrears" type="number" min="0" step="1" inputmode="numeric" wire:model="studentArrears" :error="$errors->first('studentArrears')" required />
                    <label class="block space-y-1.5">
                        <span class="text-xs font-semibold text-kk-text-secondary">{{ __('kaskelas.class_cash.status') }}</span>
                        <select wire:model="studentPaid" class="min-h-11 w-full rounded-xl border border-kk-border bg-kk-input px-3 text-sm text-kk-text focus:border-kk-accent focus:outline-none focus:ring-1 focus:ring-kk-accent">
                            <option value="0">{{ __('kaskelas.class_cash.unpaid') }}</option>
                            <option value="1">{{ __('kaskelas.class_cash.paid') }}</option>
                        </select>
                        @error('studentPaid')<span class="text-xs text-kk-expense">{{ $message }}</span>@enderror
                    </label>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <x-ui.button variant="secondary" wire:click="$set('showStudentModal', false)">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary">{{ __('kaskelas.actions.save') }}</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    @if ($showDeleteConfirmation && $isAdmin)
        <div class="fixed inset-0 z-[95] flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="delete-student-title" x-data @keydown.escape.window="$wire.cancelDeleteStudent()">
            <div wire:click="cancelDeleteStudent" class="kk-modal-backdrop fixed inset-0" style="background-color: var(--kk-backdrop);"></div>
            <section class="kk-modal-panel relative z-10 w-full max-w-sm rounded-2xl border border-kk-border bg-kk-card p-5 text-kk-text shadow-2xl">
                <h2 id="delete-student-title" class="text-base font-bold">{{ __('kaskelas.class_cash.delete_title') }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-kk-text-secondary">{{ __('kaskelas.class_cash.delete_confirmation', ['name' => $studentToDelete?->name ?? '']) }}</p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <x-ui.button variant="secondary" wire:click="cancelDeleteStudent">{{ __('kaskelas.actions.cancel') }}</x-ui.button>
                    <x-ui.button variant="danger" wire:click="deleteStudent">{{ __('kaskelas.actions.delete') }}</x-ui.button>
                </div>
            </section>
        </div>
    @endif
</div>
