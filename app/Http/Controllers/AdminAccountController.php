<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Permission;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function create(): View
    {
        return view('admin.accounts.form', [
            'account' => null,
            'employees' => Pegawai::query()->whereDoesntHave('user')->orderBy('nama')->get(),
            'rooms' => Ruangan::options(),
            'units' => DB::table('units')->where('aktif', true)->orderBy('nama_unit')->get(),
            'permissionGroups' => config('permissions'),
            'selectedPermissionKeys' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAccount($request);
        $employee = isset($validated['pegawai_id']) ? Pegawai::findOrFail($validated['pegawai_id']) : null;
        $permissionKeys = array_values(array_unique([...($validated['permissions'] ?? []), 'master.barang.lihat']));
        $isSuperUser = (bool) ($request->user()->is_super_user && ($validated['is_super_user'] ?? false));

        DB::transaction(function () use ($validated, $employee, $permissionKeys, $isSuperUser): void {
            $account = User::create([
                'pegawai_id' => $employee?->id,
                'ruangan_id' => isset($validated['ruangan_id'])
                    ? Ruangan::canonicalIdFor((int) $validated['ruangan_id'])
                    : null,
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'name' => $employee?->nama ?? $validated['name'],
                'role' => 'user',
                'unit_id' => $validated['unit_id'] ?? null,
                'is_super_user' => $isSuperUser,
                'is_active' => $isSuperUser || (bool) ($validated['is_active'] ?? false),
            ]);

            $this->syncMenuPermissions($account, $permissionKeys);
        });

        return redirect()->route('admin.users.index')->with('success', 'Akun user berhasil dibuat.');
    }

    public function edit(int $id): View
    {
        $account = User::with(['pegawai', 'ruangan', 'permissions'])->findOrFail($id);
        $employees = Pegawai::query()
            ->where(function ($query) use ($account): void {
                $query->whereDoesntHave('user')->orWhere('id', $account->pegawai_id);
            })
            ->orderBy('nama')
            ->get();

        return view('admin.accounts.form', [
            'account' => $account,
            'employees' => $employees,
            'rooms' => Ruangan::options(),
            'units' => DB::table('units')->where('aktif', true)->orderBy('nama_unit')->get(),
            'selectedRoomId' => $account->ruangan_id === null
                ? null
                : Ruangan::canonicalIdFor((int) $account->ruangan_id),
            'permissionGroups' => config('permissions'),
            'selectedPermissionKeys' => $account->is_super_user
                ? Permission::query()->pluck('permission_key')->all()
                : $account->permissions->pluck('permission_key')->all(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $account = User::findOrFail($id);
        $validated = $this->validateAccount($request, $account);
        $employee = isset($validated['pegawai_id']) ? Pegawai::findOrFail($validated['pegawai_id']) : null;
        $permissionKeys = array_values(array_unique([...($validated['permissions'] ?? []), 'master.barang.lihat']));

        if (!$account->is_super_user && $account->id === $request->user()->id && !($validated['is_active'] ?? false)) {
            return back()->withInput()->withErrors(['is_active' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.']);
        }
        if ($request->user()->is_super_user && $account->id === $request->user()->id && !($validated['is_super_user'] ?? false)) {
            return back()->withInput()->withErrors(['is_super_user' => 'Akun User Top Level yang sedang digunakan tidak dapat menurunkan aksesnya sendiri.']);
        }

        DB::transaction(function () use ($account, $validated, $employee, $permissionKeys, $request): void {
            $isSuperUser = $request->user()->is_super_user
                ? (bool) ($validated['is_super_user'] ?? false)
                : (bool) $account->is_super_user;
            $account->update([
                'pegawai_id' => $employee?->id,
                'ruangan_id' => isset($validated['ruangan_id'])
                    ? Ruangan::canonicalIdFor((int) $validated['ruangan_id'])
                    : null,
                'unit_id' => $validated['unit_id'] ?? null,
                'username' => $validated['username'],
                'name' => $employee?->nama ?? $validated['name'],
                'role' => 'user',
                'is_super_user' => $isSuperUser,
                'is_active' => $isSuperUser || (bool) ($validated['is_active'] ?? false),
            ]);

            if (!$isSuperUser) {
                $this->syncMenuPermissions($account, $permissionKeys);
            }

            if (filled($validated['password'] ?? null)) {
                $account->forceFill(['password' => Hash::make($validated['password'])])->save();
            }
        });

        return redirect()->route('admin.users.index')->with('success', 'Data akun berhasil diperbarui.');
    }

    public function resetPasswordForm(int $id): View
    {
        return view('admin.accounts.reset', [
            'account' => User::with('pegawai')->findOrFail($id),
        ]);
    }

    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $account = User::findOrFail($id);
        $account->forceFill(['password' => Hash::make($validated['password'])])->save();

        return redirect()->route('admin.users.index')->with('success', 'Password akun berhasil direset.');
    }

    /** @return array<string, mixed> */
    private function validateAccount(Request $request, ?User $account = null): array
    {
        $permissionKeys = collect(config('permissions'))
            ->flatMap(fn (array $group): array => array_keys($group['menus']))
            ->all();

        return $request->validate([
            'pegawai_id' => [
                'nullable',
                'integer',
                'exists:pegawai,id',
                Rule::unique('users', 'pegawai_id')->ignore($account?->id),
            ],
            'name' => [Rule::requiredIf(!$request->filled('pegawai_id')), 'nullable', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($account?->id)],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangan,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'is_super_user' => [$request->user()->is_super_user ? 'sometimes' : 'prohibited', 'boolean'],
            'password' => [$account === null ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in($permissionKeys)],
        ]);
    }

    /** @param array<int, string> $permissionKeys */
    private function syncMenuPermissions(User $account, array $permissionKeys): void
    {
        DB::table('user_menu_permissions')->where('user_id', $account->id)->delete();

        if ($permissionKeys === []) {
            return;
        }

        $permissionRows = DB::table('permissions')
            ->join('menu_permissions', 'permissions.id', '=', 'menu_permissions.permission_id')
            ->join('menus', 'menus.id', '=', 'menu_permissions.menu_id')
            ->whereIn('permissions.permission_key', $permissionKeys)
            ->get(['menus.id as menu_id', 'permissions.id as permission_id']);

        $now = now();
        $grants = $permissionRows->map(static fn (object $permission): array => [
            'user_id' => $account->id,
            'menu_id' => $permission->menu_id,
            'permission_id' => $permission->permission_id,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if ($grants !== []) {
            DB::table('user_menu_permissions')->insert($grants);
        }
    }
}
