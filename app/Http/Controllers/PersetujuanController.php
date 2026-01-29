<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request as HttpRequest;
use Inertia\Inertia;
use App\Models\Request as RequestCuti;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PersetujuanController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        if (!in_array($user->role, ['Manager', 'HRD'])) {
            return redirect()->route('dashboard')->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }

        // --- 1. DATA PERMINTAAN REKOMENDASI (Status: PENDING) ---
        $recommendations = RequestCuti::with(['user', 'leave'])
            ->where('status', 'PENDING')
            ->where(function($query) use ($user) {
                // KONDISI A: Bawahan langsung (Manager/HRD melihat staffnya)
                $query->where('manager_nik', $user->nik);

                // KONDISI B: Peer Review sesama HRD (Khusus jika user login adalah HRD)
                if ($user->role === 'HRD') {
                    $query->orWhere(function($subQuery) use ($user) {
                        $subQuery->whereNull('manager_nik') // Pengajuan yang tidak punya atasan
                            ->whereHas('user', function($q) use ($user) {
                                $q->where('role', 'HRD') // Yang mengajukan adalah HRD
                                  ->where('nik', '!=', $user->nik); // Bukan diri sendiri
                            });
                    });
                }
            })
            ->orderBy('tglRequest', 'asc')
            ->get()
            ->map(function ($req) {
                return $this->formatRequestData($req);
            });

        // --- 2. DATA PERMINTAAN PERSETUJUAN (Status: RECOMMENDED) ---
        $approvals = [];
        
        if ($user->role === 'HRD') {
            $approvals = RequestCuti::where('status', 'RECOMMENDED')
                ->where('user_nik', '!=', $user->nik) // <--- FILTER PENTING: Jangan tampilkan punya sendiri
                ->with(['user', 'leave', 'approver']) // approver = atasan yang memberi rekomendasi sebelumnya
                ->orderBy('tglRequest', 'asc')
                ->get()
                ->map(function ($req) {
                    return $this->formatRequestData($req);
                });
        }

        return Inertia::render('Persetujuan', [
            'recommendationRequests' => $recommendations,
            'approvalRequests' => $approvals,
        ]);
    }

    public function update(HttpRequest $request, RequestCuti $cutiRequest)
    {
        $validated = $request->validate([
            'action' => 'required|in:recommend,approve,reject',
            'catatan' => 'required_if:action,reject|nullable|string',
        ]);

        $action = $validated['action'];
        $catatan = $validated['catatan'] ?? null;

        if ($action === 'reject') {
            $cutiRequest->status = 'REJECTED';
            $cutiRequest->catatanManajer = $catatan;
            $cutiRequest->tglApproval = now(); 
        } 
        elseif ($action === 'recommend') {
            $cutiRequest->status = 'RECOMMENDED';
        } 
        elseif ($action === 'approve') {
            $cutiRequest->status = 'APPROVED';
            $cutiRequest->tglApproval = now(); 
        }

        $cutiRequest->save();

        return redirect()->back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    private function formatRequestData($req)
    {
        Carbon::setLocale('id');
        return [
            'id' => $req->id,
            'nama_pemohon' => $req->user->nama,
            'nik_pemohon' => $req->user->nik,
            'departemen' => $req->user->departemen,
            'nama_cuti' => $req->leave->namaCuti,
            'tgl_pengajuan' => $req->tglRequest->translatedFormat('l, d-m-Y H.i'),
            'tgl_mulai' => $req->tglMulai->translatedFormat('l, d-m-Y'),
            'tgl_selesai' => $req->tglSelesai->translatedFormat('l, d-m-Y'),
            'durasi' => $req->tglMulai->diffInDays($req->tglSelesai) + 1,
            'alasan' => $req->alasan,
            'lampiran' => $req->lampiran ? config('filesystems.disks.supabase.url') . '/' . $req->lampiran : null,
            'status' => $req->status,
            'rekomendasi_oleh' => $req->approver->nama ?? '-', 
        ];
    }
}