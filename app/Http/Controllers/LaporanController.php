<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request as HttpRequest;
use Inertia\Inertia;
use App\Models\User;
use App\Models\Request as RequestCuti;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanController extends Controller
{
    public function index(HttpRequest $request)
    {
        $user = Auth::user();

        // Security Check: Hanya HRD yang boleh akses
        if ($user->role !== 'HRD') {
            return redirect()->route('dashboard');
        }

        // 1. Ambil Filter dari Request (Default: Bulan Ini)
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $deptFilter = $request->input('departemen');

        // --- QUERY DASAR (Request yang Approved dalam periode) ---
        $queryRequests = RequestCuti::with(['user', 'leave'])
            ->where('status', 'APPROVED')
            ->where(function($q) use ($startDate, $endDate) {
                // Cek irisan tanggal (overlap)
                $q->whereBetween('tglMulai', [$startDate, $endDate])
                  ->orWhereBetween('tglSelesai', [$startDate, $endDate]);
            });

        if ($deptFilter) {
            $queryRequests->whereHas('user', function($q) use ($deptFilter) {
                $q->where('departemen', $deptFilter);
            });
        }

        $allRequests = $queryRequests->get(); // Eksekusi Query

        // --- HITUNG SUMMARY CARDS ---
        $totalNormatif = 0;
        $totalNonNormatif = 0;

        foreach ($allRequests as $req) {
            $durasi = $req->tglMulai->diffInDays($req->tglSelesai) + 1;
            if ($req->leave->kategori === 'Normatif') {
                $totalNormatif += $durasi; // Hitung total hari, bukan orang
            } else {
                $totalNonNormatif += $durasi;
            }
        }

        // --- DATA TAB 1: ABSENCE LOG (Riwayat) ---
        Carbon::setLocale('id');
        $absenceLog = $allRequests->map(function ($req) {
            return [
                'id' => $req->id,
                'tgl' => $req->tglMulai->setTimezone('Asia/Jakarta')->translatedFormat('d M Y') . ' - ' . $req->tglSelesai->setTimezone('Asia/Jakarta')->translatedFormat('d M Y'),
                'nama' => $req->user->nama,
                'departemen' => $req->user->departemen,
                'nama_cuti' => $req->leave->namaCuti,
                'kategori' => $req->leave->kategori,
                'durasi' => $req->tglMulai->diffInDays($req->tglSelesai) + 1,
            ];
        });

        // --- DATA TAB 2: QUOTA RECAP (Rekapitulasi) ---
        // Ambil semua user (filter departemen jika ada)
        $queryUsers = User::query(); 
        if ($deptFilter) {
            $queryUsers->where('departemen', $deptFilter);
        }
        
        // Load request approved user tersebut (sepanjang tahun ini untuk hitung kuota)
        $users = $queryUsers->with(['requests' => function($q) {
            $q->where('status', 'APPROVED')->with('leave');
        }])->get();

        $quotaRecap = $users->map(function ($u) {
            $jatahAwal = 12; // Hardcode atau ambil dari config
            $terpakaiNormatif = 0;
            $terpakaiNonNormatif = 0;

            foreach ($u->requests as $req) {
                // Hanya hitung jika tahunnya sama dengan periode laporan (asumsi kuota per tahun)
                if ($req->tglMulai->year == Carbon::now()->year) {
                    $durasi = $req->tglMulai->diffInDays($req->tglSelesai) + 1;
                    if ($req->leave->kategori === 'Normatif') {
                        $terpakaiNormatif += $durasi;
                    } else {
                        $terpakaiNonNormatif += $durasi;
                    }
                }
            }

            return [
                'id' => $u->nik,
                'nama' => $u->nama,
                'departemen' => $u->departemen,
                'kuota_awal' => $jatahAwal,
                'terpakai_normatif' => $terpakaiNormatif,
                'terpakai_non_normatif' => $terpakaiNonNormatif,
                'sisa_kuota' => max(0, $jatahAwal - $terpakaiNormatif),
            ];
        });

        // Ambil list departemen unik untuk dropdown
        $departments = User::select('departemen')->distinct()->pluck('departemen')->filter();

        return Inertia::render('Laporan', [
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'departemen' => $deptFilter
            ],
            'departments' => $departments,
            'summary' => [
                'normatif' => $totalNormatif,
                'nonNormatif' => $totalNonNormatif
            ],
            'absenceLog' => $absenceLog,
            'quotaRecap' => $quotaRecap
        ]);
    }

    public function export(HttpRequest $request)
    {
        $user = Auth::user();

        // Security Check: Hanya HRD yang boleh akses
        if ($user->role !== 'HRD') {
            return redirect()->route('dashboard');
        }

        // 1. Ambil Filter dari Request
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $deptFilter = $request->input('departemen');
        $tab = $request->input('tab', 'absence');

        // --- KONVERSI LOGO KE BASE64 (PENTING UNTUK PDF) ---
        $logoPath = public_path('images/logo.png'); // Pastikan path ini benar
        $logoBase64 = null;
        
        if (file_exists($logoPath)) {
            $type = pathinfo($logoPath, PATHINFO_EXTENSION);
            $data = file_get_contents($logoPath);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        // --- QUERY DASAR (Sama dengan index) ---
        $queryRequests = RequestCuti::with(['user', 'leave'])
            ->where('status', 'APPROVED')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('tglMulai', [$startDate, $endDate])
                  ->orWhereBetween('tglSelesai', [$startDate, $endDate]);
            });

        if ($deptFilter) {
            $queryRequests->whereHas('user', function($q) use ($deptFilter) {
                $q->where('departemen', $deptFilter);
            });
        }

        $allRequests = $queryRequests->get();

        // --- HITUNG SUMMARY ---
        $totalNormatif = 0;
        $totalNonNormatif = 0;

        foreach ($allRequests as $req) {
            $durasi = $req->tglMulai->diffInDays($req->tglSelesai) + 1;
            if ($req->leave->kategori === 'Normatif') {
                $totalNormatif += $durasi;
            } else {
                $totalNonNormatif += $durasi;
            }
        }

        // --- DATA ABSENCE LOG ---
        Carbon::setLocale('id');
        $absenceLog = $allRequests->map(function ($req) {
            return [
                'id' => $req->id,
                'nik' => $req->user->nik, // Tambahkan NIK untuk PDF
                'tgl' => $req->tglMulai->setTimezone('Asia/Jakarta')->translatedFormat('d M Y') . ' - ' . $req->tglSelesai->setTimezone('Asia/Jakarta')->translatedFormat('d M Y'),
                'nama' => $req->user->nama,
                'departemen' => $req->user->departemen,
                'nama_cuti' => $req->leave->namaCuti,
                'kategori' => $req->leave->kategori,
                'durasi' => $req->tglMulai->diffInDays($req->tglSelesai) + 1,
            ];
        });

        // --- DATA QUOTA RECAP ---
        $queryUsers = User::query(); 
        if ($deptFilter) {
            $queryUsers->where('departemen', $deptFilter);
        }
        
        $users = $queryUsers->with(['requests' => function($q) {
            $q->where('status', 'APPROVED')->with('leave');
        }])->get();

        $quotaRecap = $users->map(function ($u) {
            $jatahAwal = 12;
            $terpakaiNormatif = 0;
            $terpakaiNonNormatif = 0;

            foreach ($u->requests as $req) {
                if ($req->tglMulai->year == Carbon::now()->year) {
                    $durasi = $req->tglMulai->diffInDays($req->tglSelesai) + 1;
                    if ($req->leave->kategori === 'Normatif') {
                        $terpakaiNormatif += $durasi;
                    } else {
                        $terpakaiNonNormatif += $durasi;
                    }
                }
            }

            return [
                'nik' => $u->nik,
                'nama' => $u->nama,
                'departemen' => $u->departemen,
                'kuota_awal' => $jatahAwal,
                'terpakai_normatif' => $terpakaiNormatif,
                'terpakai_non_normatif' => $terpakaiNonNormatif,
                'sisa_kuota' => max(0, $jatahAwal - $terpakaiNormatif),
            ];
        });

        $data = [
            'logoBase64' => $logoBase64, // <-- Variabel ini dikirim ke View PDF
            'tab' => $tab,
            'startDate' => Carbon::parse($startDate)->setTimezone('Asia/Jakarta')->translatedFormat('d F Y'),
            'endDate' => Carbon::parse($endDate)->setTimezone('Asia/Jakarta')->translatedFormat('d F Y'),
            'departemen' => $deptFilter ?: 'Semua Departemen',
            'summary' => [
                'normatif' => $totalNormatif,
                'nonNormatif' => $totalNonNormatif
            ],
            'absenceLog' => $absenceLog,
            'quotaRecap' => $quotaRecap,
            'generatedAt' => Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i'),
        ];

        $pdf = Pdf::loadView('pdf.laporan', $data);
        $pdf->setPaper('A4', 'landscape'); // Set Landscape agar tabel lebar muat
        
        $filename = 'laporan-cuti-' . ($tab === 'absence' ? 'ketidakhadiran' : 'kuota') . '-' . date('Ymd') . '.pdf';
        
        return $pdf->download($filename);
    }
}