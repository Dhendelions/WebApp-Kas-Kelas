<?php

namespace App\Livewire;

use App\Models\Group;
use App\Models\GroupClassCashStudent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GroupClassCash extends Component
{
    private const DEFAULT_STUDENTS = ['Ahmad', 'Budi', 'Citra', 'Dinda', 'Eka'];

    public Group $group;

    public bool $showStudentModal = false;

    public bool $showDeleteConfirmation = false;

    public ?int $editingStudentId = null;

    public ?int $deletingStudentId = null;

    public string $studentName = '';

    public string $studentArrears = '0';

    public bool $studentPaid = false;

    public function mount(Group $group): void
    {
        Gate::authorize('view', $group);
        $this->group = $group;
        $this->initializeDefaultRoster();
    }

    public function openCreateStudent(): void
    {
        Gate::authorize('manageFinance', $this->group);
        $this->resetValidation();
        $this->editingStudentId = null;
        $this->studentName = '';
        $this->studentArrears = '0';
        $this->studentPaid = false;
        $this->showStudentModal = true;
    }

    public function openEditStudent(int $studentId): void
    {
        Gate::authorize('manageFinance', $this->group);
        $student = $this->studentQuery()->findOrFail($studentId);

        $this->resetValidation();
        $this->editingStudentId = $student->id;
        $this->studentName = $student->name;
        $this->studentArrears = (string) $student->arrears_idr;
        $this->studentPaid = $student->is_paid;
        $this->showStudentModal = true;
    }

    public function saveStudent(): void
    {
        Gate::authorize('manageFinance', $this->group);

        $validated = $this->validate([
            'studentName' => ['required', 'string', 'max:120'],
            'studentArrears' => ['required', 'integer', 'min:0', 'max:999999999999999'],
            'studentPaid' => ['required', 'boolean'],
        ]);

        $attributes = [
            'name' => trim($validated['studentName']),
            'arrears_idr' => (int) $validated['studentArrears'],
            'is_paid' => (bool) $validated['studentPaid'],
        ];

        if ($this->editingStudentId) {
            $student = $this->studentQuery()->findOrFail($this->editingStudentId);
            $student->update($attributes);
            $message = __('kaskelas.class_cash.student_updated');
        } else {
            $this->group->classCashStudents()->create($attributes);
            $message = __('kaskelas.class_cash.student_added');
        }

        $this->showStudentModal = false;
        $this->dispatch('toast', variant: 'success', title: __('kaskelas.tabs.class_cash'), message: $message);
    }

    public function togglePaymentStatus(int $studentId): void
    {
        Gate::authorize('manageFinance', $this->group);
        $student = $this->studentQuery()->findOrFail($studentId);
        $student->update(['is_paid' => ! $student->is_paid]);

        $this->dispatch(
            'toast',
            variant: 'success',
            title: __('kaskelas.tabs.class_cash'),
            message: $student->is_paid
                ? __('kaskelas.class_cash.marked_paid')
                : __('kaskelas.class_cash.marked_unpaid')
        );
    }

    public function confirmDeleteStudent(int $studentId): void
    {
        Gate::authorize('manageFinance', $this->group);
        $this->studentQuery()->findOrFail($studentId);
        $this->deletingStudentId = $studentId;
        $this->showDeleteConfirmation = true;
    }

    public function deleteStudent(): void
    {
        Gate::authorize('manageFinance', $this->group);
        abort_if($this->deletingStudentId === null, 404);
        $this->studentQuery()->findOrFail($this->deletingStudentId)->delete();
        $this->deletingStudentId = null;
        $this->showDeleteConfirmation = false;

        $this->dispatch('toast', variant: 'success', title: __('kaskelas.tabs.class_cash'), message: __('kaskelas.class_cash.student_deleted'));
    }

    public function cancelDeleteStudent(): void
    {
        $this->deletingStudentId = null;
        $this->showDeleteConfirmation = false;
    }

    public function render()
    {
        Gate::authorize('view', $this->group);

        $students = $this->studentQuery()->orderBy('name')->get();

        return view('livewire.group-class-cash', [
            'students' => $students,
            'isAdmin' => $this->group->isAdmin(auth()->user()),
            'summary' => [
                'total' => $students->count(),
                'paid' => $students->where('is_paid', true)->count(),
                'unpaid' => $students->where('is_paid', false)->count(),
                'arrears' => $students->where('is_paid', false)->sum('arrears_idr'),
            ],
            'studentToDelete' => $students->firstWhere('id', $this->deletingStudentId),
        ])->title(__('kaskelas.tabs.class_cash') . ' — ' . $this->group->name);
    }

    private function initializeDefaultRoster(): void
    {
        DB::transaction(function (): void {
            $group = Group::query()->lockForUpdate()->findOrFail($this->group->id);

            if ($group->class_cash_initialized_at !== null) {
                return;
            }

            foreach (self::DEFAULT_STUDENTS as $name) {
                $group->classCashStudents()->create([
                    'name' => $name,
                    'arrears_idr' => 0,
                    'is_paid' => false,
                ]);
            }

            $group->forceFill(['class_cash_initialized_at' => now()])->save();
            $this->group = $group;
        });
    }

    private function studentQuery()
    {
        return GroupClassCashStudent::query()->where('group_id', $this->group->id);
    }
}
