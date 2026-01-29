<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request as HttpRequest;
use Inertia\Inertia;
use App\Models\Leave;
use App\Models\Holiday;
use App\Models\Request as RequestCuti; 
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PengajuanController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // --- LOGIKA HITUNG SISA CUTI TAHUNAN ---
        $jatahCuti = 12; // Default kuota
        
        $cutiTerpakai = RequestCuti::where('user_nik', $user->nik)
            ->where('status', 'APPROVED')
            ->whereHas('leave', function ($query) {
                // Filter hanya jenis cuti yang mengandung kata "Tahunan"
                $query->where('namaCuti', 'like', '%Tahunan%'); 
            })
            ->get()
            ->sum(function ($req) {
                // Pastikan format date dicasting ke Carbon dulu jika belum
                $start = Carbon::parse($req->tglMulai);
                $end = Carbon::parse($req->tglSelesai);
                return $start->diffInDays($end) + 1;
            });
        
        $sisaCuti = max(0, $jatahCuti - $cutiTerpakai);
        // ---------------------------------------

        // Kirim data jenis cuti, hari libur, DAN sisa cuti ke frontend
        return Inertia::render('Pengajuan', [
            'leaves' => Leave::all(), 
            'holidays' => Holiday::where('tgl', '>=', Carbon::today())->get(),
            'sisaCuti' => $sisaCuti, // <--- Data Baru dikirim ke Vue
        ]);
    }

    public function store(HttpRequest $request)
    {
        // 1. Validasi Input Dasar
        $rules = [
            'leave_id' => 'required|exists:leaves,id',
            'tglMulai' => 'required|date|after_or_equal:today',
            'tglSelesai' => 'required|date|after_or_equal:tglMulai',
            'alasan' => 'required|string|max:255',
        ];

        // 2. Cek Jenis Cuti untuk Validasi Lampiran
        $jenisCuti = Leave::find($request->leave_id);
        
        // Jika BUKAN Cuti Tahunan, Lampiran Wajib
        if ($jenisCuti && stripos($jenisCuti->namaCuti, 'Cuti Tahunan') === false) {
            $rules['lampiran'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:2048';
        } else {
            $rules['lampiran'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048';
        }

        $validated = $request->validate($rules);

        // 3. Validasi Max Hari (Backend Check)
        $start = Carbon::parse($validated['tglMulai']);
        $end = Carbon::parse($validated['tglSelesai']);
        $durasi = $start->diffInDays($end) + 1;

        // Tambahkan pengecekan $jenisCuti->maxHari (artinya hanya cek jika tidak null & bukan 0)
        // Note: Untuk Cuti Tahunan biasanya maxHari di DB diset 12, tapi validasi realnya adalah sisa cuti.
        // Jika ingin validasi sisa cuti strict di backend, tambahkan logic sisa cuti di sini juga.
        // Untuk sekarang saya biarkan logic maxHari default sesuai request "jangan ubah selain yg diminta"
        // tapi idealnya cek sisa cuti juga disini.
        
        if ($jenisCuti->maxHari && $durasi > $jenisCuti->maxHari) {
            // Pengecualian: Jika Cuti Tahunan, kita skip validasi maxHari statis database,
            // karena validasi sebenarnya adalah sisa kuota (bisa saja sisa tinggal 2 hari).
            if (stripos($jenisCuti->namaCuti, 'Cuti Tahunan') === false) {
                 return back()->withErrors(['tglSelesai' => "Durasi cuti melebihi batas maksimal ({$jenisCuti->maxHari} hari)."]);
            }
        }

        // 4. Validasi Tabrakan Libur Nasional (Backend Check)
        $holidayCount = Holiday::whereBetween('tgl', [$validated['tglMulai'], $validated['tglSelesai']])->count();
        
        if ($holidayCount > 0) {
            return back()->withErrors(['tglMulai' => "Pengajuan tidak boleh menyertakan tanggal merah/libur resmi."]);
        }

        // 5. Cek masa kerja untuk Cuti Tahunan
        if ($jenisCuti && stripos($jenisCuti->namaCuti, 'Cuti Tahunan') !== false) {
            $tglMasuk = Auth::user()->tglMasuk;
            if ($tglMasuk instanceof Carbon || $tglMasuk instanceof \Illuminate\Support\Carbon) {
                if ($tglMasuk->diffInYears(Carbon::today()) < 1) {
                    return back()->withErrors(['leave_id' => 'Hak Cuti Tahunan diberikan setelah masa kerja minimal 1 tahun.']);
                }
            } else {
                // Konversi manual jika string
                $tglMasukDate = Carbon::parse($tglMasuk);
                if ($tglMasukDate->diffInYears(Carbon::today()) < 1) {
                     return back()->withErrors(['leave_id' => 'Hak Cuti Tahunan diberikan setelah masa kerja minimal 1 tahun.']);
                }
            }
        }

        // 6. Upload Lampiran (Jika ada)
        $path = null;
        if ($request->hasFile('lampiran')) {
            $path = $request->file('lampiran')->store('lampiran', 'supabase'); 
        }

        // 6. Simpan ke Database
        RequestCuti::create([
            'user_nik' => Auth::user()->nik,
            'leave_id' => $validated['leave_id'],
            'tglRequest' => now(),
            'tglMulai' => $validated['tglMulai'],
            'tglSelesai' => $validated['tglSelesai'],
            'alasan' => $validated['alasan'],
            'lampiran' => $path,
            'status' => 'PENDING',
            'manager_nik' => Auth::user()->manager_nik, 
        ]);

        return redirect()->route('dashboard')->with('success', 'Pengajuan cuti berhasil dikirim.');
    }

    public function cancel($id)
{
    $request = RequestCuti::findOrFail($id);

    // 1. Validasi Pemilik
    if ($request->user_nik !== Auth::user()->nik) {
        abort(403, 'Unauthorized action.');
    }

    // 2. Validasi Status (Hanya bisa cancel jika belum ditolak/dicancel)
    if (in_array($request->status, ['REJECTED', 'CANCELLED'])) {
        return back()->withErrors(['error' => 'Pengajuan sudah tidak aktif.']);
    }

    // 3. LOGIKA BATAS WAKTU (Crucial Part)
    $today = Carbon::now(); // Waktu server saat ini
    $tglMulai = Carbon::parse($request->tglMulai);
    
    // Set batas jam 08:00 pagi
    $cutoffTime = $tglMulai->copy()->setTime(8, 0, 0); 

    // Jika hari ini sudah LEWAT dari tanggal mulai
    if ($today->gt($tglMulai->endOfDay())) {
        return back()->withErrors(['error' => 'Tidak dapat membatalkan cuti yang sudah berlalu.']);
    }

    // Jika HARI INI adalah TANGGAL MULAI, cek jamnya
    if ($today->isSameDay($tglMulai) && $today->gt($cutoffTime)) {
        return back()->withErrors(['error' => 'Pembatalan pada hari H maksimal pukul 08:00 pagi.']);
    }

    // 4. Update Status
    $request->update([
        'status' => 'CANCELLED'
    ]);

    return back()->with('success', 'Pengajuan cuti berhasil dibatalkan. Kuota Anda telah dikembalikan.');
}
}