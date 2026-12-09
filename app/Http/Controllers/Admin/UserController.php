<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserPasswordRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\SessionRevocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = trim($request->string('search')->toString());
        $role = $request->string('role')->toString();
        $status = $request->string('status')->toString();

        $users = User::query()
            ->with('roles:id,name,slug')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn (Builder $query) => $query->whereHas(
                'roles',
                fn (Builder $roles) => $roles->where('slug', $role),
            ))
            ->when(in_array($status, ['active', 'inactive'], true), fn (Builder $query) => $query->where(
                'is_active',
                $status === 'active',
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/Users/Index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('admin/Users/Form', [
            'user' => null,
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = User::query()->create($request->safe()->only(['name', 'email', 'password']));
        $user->assignRole(Role::query()->where('slug', $request->validated('role'))->firstOrFail());

        AuditLog::record('user_created', auth()->user(), $user, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $request->validated('role'),
        ]);

        return to_route('admin.users.index')->with('status', 'Usuário criado com sucesso.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): Response
    {
        Gate::authorize('view', $user);

        return Inertia::render('admin/Users/Show', [
            'user' => $user->load('roles:id,name,slug'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('admin/Users/Form', [
            'user' => $user->load('roles:id,name,slug'),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $role = Role::query()->where('slug', $request->validated('role'))->firstOrFail();

        if ($request->user()->is($user) && ! $request->boolean('is_active')) {
            throw ValidationException::withMessages([
                'is_active' => 'Você não pode desativar a própria conta.',
            ]);
        }

        try {
            /** @var array{name: string, email: string} $attributes */
            $attributes = [
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->toString(),
            ];

            $user->updateManagement(
                $attributes,
                $role,
                $request->boolean('is_active'),
                $request->user(),
            );
        } catch (\LogicException $exception) {
            throw ValidationException::withMessages([
                'role' => $exception->getMessage(),
                'is_active' => $exception->getMessage(),
            ]);
        }

        return to_route('admin.users.index')->with('status', 'Usuário atualizado com sucesso.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        if (auth()->id() === $user->getKey()) {
            throw ValidationException::withMessages([
                'user' => 'Você não pode excluir a própria conta.',
            ]);
        }

        try {
            $user->deleteSafely(auth()->user());
        } catch (\LogicException $exception) {
            throw ValidationException::withMessages([
                'user' => $exception->getMessage(),
            ]);
        }

        return to_route('admin.users.index')->with('status', 'Usuário removido com sucesso.');
    }

    /**
     * Update a user's password and revoke their other sessions.
     */
    public function updatePassword(UpdateUserPasswordRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $user->update(['password' => $request->validated('password')]);
        SessionRevocation::forUser($user->getKey(), $request->session()->getId());
        AuditLog::record('user_password_updated', auth()->user(), $user);

        return to_route('admin.users.edit', $user)->with('status', 'Senha atualizada com sucesso.');
    }
}
