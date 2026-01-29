<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\DataKaryawanController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

use App\Models\Leave;
use App\Models\User;

Route::get('/test-db', function () {
    $users = User::count();
    $leaves = Leave::all();
    
    return response()->json([
        'users_count' => $users,
        'leaves' => $leaves,
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan', [PengajuanController::class, 'store'])->name('pengajuan.store');
    Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan.index');
    Route::patch('/persetujuan/{cutiRequest}', [PersetujuanController::class, 'update'])->name('persetujuan.update');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
    
    // Data Karyawan routes - HRD only
    Route::get('/data-karyawan/struktur', [DataKaryawanController::class, 'structure'])->name('data-karyawan.struktur');
    Route::resource('data-karyawan', DataKaryawanController::class);

    Route::patch('/pengajuan/{id}/cancel', [PengajuanController::class, 'cancel'])->name('pengajuan.cancel');
});


require __DIR__.'/auth.php';
