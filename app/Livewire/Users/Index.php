<?php

namespace App\Livewire\Users;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Manajemen Pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $role = '';

    public int $perPage = 10;

    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $userRole = 'peternak';

    public string $password = '';

    public bool $is_active = true;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRole(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        Gate::authorize('create', User::class);

        $this->resetForm();
        $this->showFormModal = true;
    }

    public function edit(int $userId): void
    {
        $user = User::findOrFail($userId);

        Gate::authorize('update', $user);

        $this->resetForm();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->userRole = $user->role->value;
        $this->is_active = $user->is_active;
        $this->showFormModal = true;
    }

    public function save(ActivityLogger $logger): void
    {
        $editing = $this->editingId !== null ? User::findOrFail($this->editingId) : null;

        $editing !== null
            ? Gate::authorize('update', $editing)
            : Gate::authorize('create', User::class);

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($editing?->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'userRole' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['boolean'],
            'password' => $editing === null
                ? ['required', Password::min(8)->letters()->numbers()]
                : ['nullable', Password::min(8)->letters()->numbers()],
        ];

        $validated = $this->validate($rules);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'role' => $validated['userRole'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($validated['password'] !== '') {
            $attributes['password'] = $validated['password'];
        }

        if ($editing !== null) {
            // Administrator tidak dapat menonaktifkan akunnya sendiri.
            if ($editing->id === auth()->id()) {
                $attributes['is_active'] = true;
                $attributes['role'] = $editing->role->value;
            }

            $editing->update($attributes);
            $user = $editing;
        } else {
            $user = User::create($attributes);
        }

        $logger->log(
            $editing !== null ? 'user.updated' : 'user.created',
            ($editing !== null ? 'Memperbarui' : 'Menambah')." pengguna {$user->name}.",
            $user,
            ['role' => $user->role->value]
        );

        $this->showFormModal = false;
        $this->resetForm();

        $this->dispatch('toast', message: 'Data pengguna berhasil disimpan.', tone: 'success');
    }

    public function toggleActive(int $userId, ActivityLogger $logger): void
    {
        $user = User::findOrFail($userId);

        Gate::authorize('update', $user);

        if ($user->id === auth()->id()) {
            $this->dispatch('toast', message: 'Anda tidak dapat menonaktifkan akun sendiri.', tone: 'warning');

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);

        $logger->log('user.status', "Status akun {$user->name} diubah.", $user, ['is_active' => $user->is_active]);

        $this->dispatch(
            'toast',
            message: $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.',
            tone: 'success'
        );
    }

    public function render()
    {
        $users = User::query()
            ->search($this->search)
            ->when($this->role !== '', fn ($query) => $query->where('role', $this->role))
            ->withCount(['farms', 'assignedDevices'])
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'email', 'phone', 'password', 'is_active');
        $this->userRole = UserRole::Peternak->value;
        $this->resetValidation();
    }
}
