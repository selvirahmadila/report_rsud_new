<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('permissions');

        $menuGroups = collect(config('permissions'))
            ->except('master')
            ->map(function (array $group) use ($user): array {
                $group['menus'] = collect($group['menus'])
                    ->filter(fn (array $menu, string $permission): bool => $user->hasPermission($permission))
                    ->all();

                return $group;
            })
            ->filter(fn (array $group): bool => $group['menus'] !== [])
            ->all();

        return view('dashboard', [
            'displayName' => $user->pegawai?->nama ?? $user->name,
            'menuGroups' => $menuGroups,
        ]);
    }
}
