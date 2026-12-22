<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogAktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $logs = LogAktivitas::query()
            ->with('user')
            ->when($request->filled('aksi'), fn ($query) => $query->where('aksi', $request->input('aksi')))
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('waktu', '>=', $request->date('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('waktu', '<=', $request->date('sampai')))
            ->latest('waktu')
            ->paginate(30)
            ->withQueryString();

        return view('master.logs', compact('logs'));
    }
}
