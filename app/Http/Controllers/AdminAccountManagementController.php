<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAccountManagementController extends Controller
{
    public function kelola(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $accounts = User::query()
            ->with(['pegawai', 'ruangan', 'permissions'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($accountQuery) use ($search): void {
                    $accountQuery->where('username', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('pegawai', fn ($employeeQuery) => $employeeQuery->where('nip', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('is_super_user')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'totalAkun' => User::count(),
            'activeCount' => User::where('is_active', true)->count(),
            'inactiveCount' => User::where('is_active', false)->count(),
            'filters' => $filters,
        ]);
    }
}
