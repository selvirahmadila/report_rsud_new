<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
        ]);

        $search = $request->search;

        $pegawai = Pegawai::with('user.ruangan')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nip', 'like', '%' . $search . '%')
                      ->orWhere('nama', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('admin.pegawai.index', [
            'pegawai' => $pegawai,
        ]);
    }
}
