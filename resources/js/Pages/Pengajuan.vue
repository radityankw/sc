<script setup>
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    leaves: Array,    
    holidays: Array, 
    sisaCuti: Number, // <-- TAMBAHAN: Menerima data sisa cuti dari backend
});

const page = usePage();
const user = computed(() => page.props.auth.user);

// --- FORM STATE ---
const form = useForm({
    leave_id: '',
    tglMulai: '',
    tglSelesai: '',
    alasan: '',
    lampiran: null,
});

// --- LOGIC VARIABLES ---
const totalHari = ref(0);
const validationMessage = ref('');
const isHolidayCollision = ref(false);
const isMaxExceeded = ref(false);
const isAttachmentRequired = ref(true);

// --- HELPER COMPUTED ---
// Cek apakah user sedang memilih Cuti Tahunan
const isAnnualLeave = computed(() => {
    const selected = props.leaves.find(l => l.id === form.leave_id);
    return selected && selected.namaCuti.toLowerCase().includes('tahunan');
});

// --- WATCHERS & LOGIC ---

// 1. Cek Jenis Cuti (Untuk Wajib Lampiran)
watch(() => form.leave_id, (newVal) => {
    const selected = props.leaves.find(l => l.id === newVal);
    if (selected) {
        // Jika mengandung kata "Tahunan", lampiran tidak wajib
        if (selected.namaCuti.toLowerCase().includes('tahunan')) {
            isAttachmentRequired.value = false;
        } else {
            isAttachmentRequired.value = true;
        }
        
        // Reset validasi jika ganti jenis cuti
        calculateDuration();
    }
});

// 2. Hitung Durasi & Cek Aturan
const calculateDuration = () => {
    validationMessage.value = '';
    isHolidayCollision.value = false;
    isMaxExceeded.value = false;
    totalHari.value = 0;

    if (form.tglMulai && form.tglSelesai) {
        const start = new Date(form.tglMulai);
        const end = new Date(form.tglSelesai);

        // Hitung selisih hari
        const diffTime = Math.abs(end - start);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; 
        
        if (end < start) {
            validationMessage.value = "Tanggal selesai tidak boleh lebih awal dari tanggal mulai.";
            return;
        }

        totalHari.value = diffDays;

        const selectedLeave = props.leaves.find(l => l.id === form.leave_id);

        // A. Cek Batas Maksimal (Dibagi logicnya)
        if (isAnnualLeave.value) {
            // JIKA CUTI TAHUNAN: Validasi lawan Sisa Cuti
            if (diffDays > props.sisaCuti) {
                isMaxExceeded.value = true;
                validationMessage.value = `Sisa cuti tahunan tidak mencukupi (Sisa: ${props.sisaCuti} hari, Pengajuan: ${diffDays} hari).`;
            }
        } else {
            // JIKA CUTI LAIN: Validasi lawan Max Hari di Database
            if (selectedLeave && selectedLeave.maxHari && selectedLeave.maxHari > 0 && diffDays > selectedLeave.maxHari) {
                isMaxExceeded.value = true;
                validationMessage.value = `Durasi cuti melebihi batas maksimal (${selectedLeave.maxHari} hari) untuk ${selectedLeave.namaCuti}.`;
            }
        }

        // B. Cek Tabrakan dengan Libur Nasional
        let currentDate = new Date(start);
        while (currentDate <= end) {
            const dateString = currentDate.toISOString().split('T')[0];
            const holiday = props.holidays.find(h => h.tgl === dateString);
            
            if (holiday) {
                isHolidayCollision.value = true;
                validationMessage.value = `Tanggal ${holiday.tgl} adalah hari libur nasional (${holiday.deskripsi}). Tidak dapat digantikan.`;
                break;
            }
            currentDate.setDate(currentDate.getDate() + 1);
        }
    }
};

// Pasang watcher di tanggal
watch(() => form.tglMulai, calculateDuration);
watch(() => form.tglSelesai, calculateDuration);

const submit = () => {
    if (isMaxExceeded.value || isHolidayCollision.value) return;
    
    form.post(route('pengajuan.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Pengajuan Cuti" />

    <div class="h-screen bg-neutral-50 flex overflow-hidden font-sans">
        
        <aside class="w-64 bg-white flex flex-col items-center py-8 px-6 fixed h-full border-r border-gray-100 z-10">
            <div class="mb-10 flex flex-col items-center">
                <div class="w-24 h-24 mb-3 flex items-center justify-center">
                    <img src="/images/logo.png" alt="Logo MK" class="w-full h-full object-contain" />
                </div>
                <p class="text-blue-900 text-xl font-bold tracking-wider">Menara Kudus</p>
            </div>

            <nav class="w-full space-y-3">
                <Link href="/dashboard" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-800 font-bold hover:text-blue-900 transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <span class="text-base">Dashboard</span>
                </Link>
                <Link href="/pengajuan" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    <span class="text-base">Pengajuan</span>
                </Link>
                <Link href="/persetujuan" v-if="['Manager','HRD'].includes(user.role)" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    <span class="text-base">Persetujuan</span>
                </Link>
                <Link href="/data-karyawan" v-if="user.role === 'HRD'" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span class="text-base">Data Karyawan</span>
                </Link>
                <Link href="/laporan" v-if="user.role === 'HRD'" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                    <span class="text-base">Laporan</span>
                </Link>
            </nav>

            <div class="absolute bottom-4 w-full left-14 px-2">
                <Link href="/logout" method="post" as="button" class="w-full flex items-center gap-4 px-2 py-2 text-gray-500 hover:text-red-600 font-bold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    <span class="text-base">Logout</span>
                </Link>
            </div>
        </aside>

        <main class="flex-1 ml-64 p-8 overflow-y-auto flex justify-center items-start pt-12">
            
            <div class="w-full max-w-3xl bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
                <h1 class="text-2xl font-bold text-red-600 mb-6">Form Pengajuan Cuti</h1>

                <div v-if="validationMessage" class="mb-6 p-4 rounded-lg flex items-start gap-3" 
                     :class="isHolidayCollision || isMaxExceeded ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-yellow-50 text-yellow-700 border border-yellow-200'">
                    <svg v-if="isHolidayCollision || isMaxExceeded" class="w-5 h-5 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="text-sm font-medium">{{ validationMessage }}</span>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    
                    <div class="flex flex-col gap-2">
                        <label class="text-lg font-semibold text-black">Nama Cuti</label>
                        <select v-model="form.leave_id" required class="w-full h-12 rounded-lg border-gray-300 focus:border-blue-900 focus:ring-blue-900">
                            <option value="" disabled>Pilih Jenis Cuti</option>
                            <option v-for="leave in leaves" :key="leave.id" :value="leave.id">
                                {{ leave.namaCuti }} 
                                {{ !leave.namaCuti.toLowerCase().includes('tahunan') && leave.maxHari > 0 ? `(Max: ${leave.maxHari} hari)` : '' }}
                            </option>
                        </select>
                        
                        <div v-if="isAnnualLeave" class="text-blue-700 bg-blue-50 px-3 py-2 rounded-md text-sm font-semibold border border-blue-100 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Sisa Kuota Cuti Tahunan Anda: {{ sisaCuti }} Hari
                        </div>

                        <div v-if="form.errors.leave_id" class="text-red-500 text-sm">{{ form.errors.leave_id }}</div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="flex flex-col gap-2">
                            <label class="text-lg font-semibold text-black">Tanggal Mulai</label>
                            <input type="date" v-model="form.tglMulai" required class="w-full h-12 rounded-lg border-gray-300 focus:border-blue-900 focus:ring-blue-900">
                            <div v-if="form.errors.tglMulai" class="text-red-500 text-sm">{{ form.errors.tglMulai }}</div>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-lg font-semibold text-black">Tanggal Selesai</label>
                            <input type="date" v-model="form.tglSelesai" required class="w-full h-12 rounded-lg border-gray-300 focus:border-blue-900 focus:ring-blue-900">
                            <div v-if="form.errors.tglSelesai" class="text-red-500 text-sm">{{ form.errors.tglSelesai }}</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <span class="text-gray-600 font-medium">Total durasi pengajuan:</span>
                        <span class="text-xl font-bold text-blue-900">{{ totalHari }} Hari</span>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="text-lg font-semibold text-black">Alasan</label>
                        <textarea v-model="form.alasan" required placeholder="Tulis Alasan Anda" rows="3" class="w-full rounded-lg border-gray-300 focus:border-blue-900 focus:ring-blue-900"></textarea>
                        <div v-if="form.errors.alasan" class="text-red-500 text-sm">{{ form.errors.alasan }}</div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="text-lg font-semibold text-black">
                            Lampiran
                            <span v-if="!isAttachmentRequired" class="text-sm font-normal text-gray-500 ml-1">(Opsional untuk Cuti Tahunan)</span>
                            <span v-else class="text-sm font-normal text-red-500 ml-1">(Wajib)</span>
                        </label>
                        <input 
                            type="file" 
                            @input="form.lampiran = $event.target.files[0]" 
                            :required="isAttachmentRequired"
                            class="block w-full text-sm text-gray-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-full file:border-0
                                file:text-sm file:font-semibold
                                file:bg-blue-50 file:text-blue-700
                                hover:file:bg-blue-100"
                        />
                        <div v-if="form.errors.lampiran" class="text-red-500 text-sm">{{ form.errors.lampiran }}</div>
                    </div>

                    <div class="flex justify-end pt-4">
                        <button 
                            type="submit" 
                            :disabled="form.processing || isHolidayCollision || isMaxExceeded"
                            class="bg-red-600 text-white font-bold py-3 px-10 rounded-lg hover:bg-red-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Submit
                        </button>
                    </div>

                </form>
            </div>
        </main>
    </div>
</template>