<?php

namespace App\Http\Controllers;

use App\Enums\SuratStatus;
use App\Models\Bidang;
use App\Models\JenisSurat;
use App\Models\Surat;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $base = Surat::query()->where('status', SuratStatus::Terbit);
        $stats = [
            'today' => (clone $base)->whereDate('tgl_surat', $today)->count(),
            'month' => (clone $base)->whereYear('tgl_surat', $today->year)->whereMonth('tgl_surat', $today->month)->count(),
            'year' => (clone $base)->whereYear('tgl_surat', $today->year)->count(),
            'bookings' => Surat::query()->where('status', SuratStatus::Dibooking)->count(),
        ];
        $recent = (clone $base)->with(['jenis', 'bidang'])->latest('tgl_surat')->limit(5)->get();
        $nearExpiry = Surat::query()
            ->where('status', SuratStatus::Dibooking)
            ->where('batas_booking', '<=', now()->addDay())
            ->with(['jenis', 'bidang'])
            ->orderBy('batas_booking')
            ->limit(8)
            ->get();
        $byKind = JenisSurat::query()->withCount([
            'surat as total' => fn ($query) => $query->where('status', SuratStatus::Terbit)->whereYear('tgl_surat', $today->year),
        ])->get(['id', 'nama']);
        $byField = Bidang::query()->withCount([
            'surat as total' => fn ($query) => $query->where('status', SuratStatus::Terbit)->whereYear('tgl_surat', $today->year),
        ])->get(['id', 'nama']);

        return view('dashboard', compact('stats', 'recent', 'nearExpiry', 'byKind', 'byField'));
    }
}
