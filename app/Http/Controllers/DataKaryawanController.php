<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DataKaryawanController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::user()->role !== 'HRD') {
            return redirect()->route('dashboard');
        }

        $query = User::with('manager'); // Eager load manager

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $karyawan = $query->orderBy('nama')->paginate(10)->withQueryString();
        
        // Ambil list manager untuk dropdown (nik & nama)
        $managers = User::whereIn('role', ['Manager', 'HRD'])
                        ->select('nik', 'nama')
                        ->orderBy('nama')
                        ->get();

        return Inertia::render('DataKaryawan/Index', [
            'karyawan' => $karyawan,
            'managers' => $managers,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        if (Auth::user()->role !== 'HRD') return redirect()->back();

        $validated = $request->validate([
            'nik' => 'required|string|max:20|unique:users,nik',
            'nama' => 'required|string|max:255',
            'tglMasuk' => 'required|date',
            'departemen' => 'required|in:HRD,Keuangan,Produksi,Pemasaran',
            'role' => 'required|in:Staff,Manager,HRD',
            'manager_nik' => 'nullable|exists:users,nik',
            'password' => 'required|string|min:6',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        User::create($validated);

        return redirect()->back()->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, $nik)
    {
        if (Auth::user()->role !== 'HRD') return redirect()->back();

        // Cari user berdasarkan NIK (karena NIK = PK)
        $user = User::findOrFail($nik);

        $validated = $request->validate([
            // Validasi unique NIK, abaikan user yang sedang diedit
            'nik' => ['required', 'string', 'max:20', Rule::unique('users')->ignore($user->nik, 'nik')],
            'nama' => 'required|string|max:255',
            'tglMasuk' => 'required|date',
            'departemen' => 'required|in:HRD,Keuangan,Produksi,Pemasaran',
            'role' => 'required|in:Staff,Manager,HRD',
            'manager_nik' => 'nullable|exists:users,nik',
            'password' => 'nullable|string|min:6',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->back()->with('success', 'Data karyawan diperbarui.');
    }

    public function destroy($nik)
    {
        if (Auth::user()->role !== 'HRD') return redirect()->back();
        
        if ($nik === Auth::user()->nik) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        User::destroy($nik);

        return redirect()->back()->with('success', 'Karyawan berhasil dihapus.');
    }

    public function structure()
    {
        if (Auth::user()->role !== 'HRD') {
            return redirect()->route('dashboard');
        }

        // Ambil Root Node (Karyawan yang tidak punya atasan, biasanya Direktur/CEO/HRD Utama)
        // Lalu ambil bawahannya secara rekursif (nested)
        $roots = User::whereNull('manager_nik')
            ->with([
                'bawahan.bawahan.bawahan.bawahan.bawahan' 
            ])
            ->orderBy('role', 'desc') 
            ->get();

        return Inertia::render('DataKaryawan/Struktur', [
            'roots' => $roots 
        ]);
    }
}