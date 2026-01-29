<script setup>
import { Head, usePage, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    recommendationRequests: Array, // Data PENDING
    approvalRequests: Array,       // Data RECOMMENDED (Khusus HRD)
});

const page = usePage();
const user = computed(() => page.props.auth.user);

// --- MODAL STATE ---
const showDetailModal = ref(false);
const showRejectModal = ref(false);
const selectedRequest = ref(null);

const form = useForm({
    action: '', 
    catatan: '',
});

// --- METHODS ---
const openDetailModal = (req) => {
    selectedRequest.value = req;
    showDetailModal.value = true;
    showRejectModal.value = false;
    form.reset();
};

const closeAllModals = () => {
    showDetailModal.value = false;
    showRejectModal.value = false;
    selectedRequest.value = null;
    form.reset();
};

const handleApproveOrRecommend = (actionType) => {
    if (!confirm(actionType === 'recommend' ? 'Berikan rekomendasi?' : 'Setujui cuti ini?')) return;
    form.action = actionType;
    form.catatan = null;
    submitForm();
};

const openRejectDialog = () => {
    showRejectModal.value = true;
};

const submitReject = () => {
    form.action = 'reject';
    submitForm();
};

const submitForm = () => {
    form.patch(route('persetujuan.update', selectedRequest.value.id), {
        onSuccess: () => closeAllModals(),
        preserveScroll: true
    });
};
</script>

<template>
    <Head title="Persetujuan" />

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
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span class="text-base">Dashboard</span>
                </Link>

                <Link href="/pengajuan" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    <span class="text-base">Pengajuan</span>
                </Link>

                <Link href="/persetujuan" v-if="['Manager','HRD'].includes(user.role)" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 11 12 14 22 4"></polyline>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span class="text-base">Persetujuan</span>
                </Link>

                <Link href="/data-karyawan" v-if="user.role === 'HRD'" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span class="text-base">Data Karyawan</span>
                </Link>

                <Link href="/laporan" v-if="user.role === 'HRD'" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <line x1="10" y1="9" x2="8" y2="9"></line>
                    </svg>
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

        <main class="flex-1 ml-64 p-8 overflow-y-auto">
            <h1 class="text-2xl font-bold mb-8 text-black">Halaman Persetujuan</h1>

            <div class="mb-10">
                <h2 class="text-xl font-bold text-blue-900 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-purple-600 rounded-full"></span>
                    Permintaan Rekomendasi
                </h2>
                
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-gray-100">
                                <th class="pb-3 font-normal px-2">Tgl Pengajuan</th>
                                <th class="pb-3 font-normal px-2">Nama Pemohon</th>
                                <th class="pb-3 font-normal px-2">Jenis Cuti</th>
                                <th class="pb-3 font-normal px-2">Durasi</th>
                                <th class="pb-3 font-normal text-center px-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="req in recommendationRequests" :key="req.id" class="border-b border-gray-50 last:border-0 hover:bg-gray-50">
                                <td class="py-3 text-sm text-gray-700 px-2">{{ req.tgl_pengajuan }}</td>
                                <td class="py-3 text-sm font-semibold text-gray-900 px-2">{{ req.nama_pemohon }}</td>
                                <td class="py-3 text-sm text-gray-700 px-2">{{ req.nama_cuti }}</td>
                                <td class="py-3 text-sm text-gray-700 px-2">{{ req.durasi }} Hari</td>
                                <td class="py-3 text-center px-2">
                                    <button @click="openDetailModal(req)" class="bg-purple-600 hover:bg-purple-700 text-white text-xs px-4 py-2 rounded-full font-medium transition-colors">
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>
                            
                            <tr v-if="recommendationRequests.length === 0">
                                <td colspan="5" class="py-8 text-center text-gray-400 text-sm italic">
                                    Belum ada data cuti yang menunggu rekomendasi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-if="user.role === 'HRD'" class="mb-8">
                <h2 class="text-xl font-bold text-blue-900 mb-4 flex items-center gap-2">
                    <span class="w-2 h-8 bg-green-600 rounded-full"></span>
                    Permintaan Persetujuan Cuti 
                </h2>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-gray-100">
                                <th class="pb-3 font-normal px-2">Tgl Pengajuan</th>
                                <th class="pb-3 font-normal px-2">Nama Pemohon</th>
                                <th class="pb-3 font-normal px-2">Jenis Cuti</th>
                                <th class="pb-3 font-normal px-2">Rekomendasi Oleh</th>
                                <th class="pb-3 font-normal text-center px-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="req in approvalRequests" :key="req.id" class="border-b border-gray-50 last:border-0 hover:bg-gray-50">
                                <td class="py-3 text-sm text-gray-700 px-2">{{ req.tgl_pengajuan }}</td>
                                <td class="py-3 text-sm font-semibold text-gray-900 px-2">{{ req.nama_pemohon }}</td>
                                <td class="py-3 text-sm text-gray-700 px-2">{{ req.nama_cuti }}</td>
                                <td class="py-3 text-sm text-gray-700 px-2">{{ req.rekomendasi_oleh }}</td>
                                <td class="py-3 text-center px-2">
                                    <button @click="openDetailModal(req)" class="bg-green-500 hover:bg-green-600 text-white text-xs px-4 py-2 rounded-full font-medium transition-colors">
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="approvalRequests.length === 0">
                                <td colspan="5" class="py-8 text-center text-gray-400 text-sm italic">
                                    Belum ada data cuti yang menunggu persetujuan akhir.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>

        <div v-if="showDetailModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4" @click="closeAllModals">
            <div class="bg-white rounded-2xl w-full max-w-4xl overflow-hidden shadow-2xl relative" @click.stop>
                
                <button @click="closeAllModals" class="absolute top-5 right-5 text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>

                <div class="p-8">
                    <h2 class="text-2xl font-bold text-blue-900 mb-8">
                        {{ selectedRequest.status === 'PENDING' ? 'Detail Permintaan Rekomendasi' : 'Detail Persetujuan Cuti' }}
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-12" v-if="selectedRequest">
                        <div class="space-y-4">
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Tgl Pengajuan:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.tgl_pengajuan }}</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Nama:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.nama_pemohon }}</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">NIK:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.nik_pemohon }}</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Departemen:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.departemen }}</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Nama Cuti:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.nama_cuti }}</div></div>
                            
                            <div class="grid grid-cols-3 items-center">
                                <div class="text-sm text-gray-500">Lampiran:</div>
                                <div class="col-span-2">
                                    <a v-if="selectedRequest.lampiran" :href="selectedRequest.lampiran" target="_blank" class="bg-blue-900 text-white text-xs px-4 py-1.5 rounded-full hover:bg-blue-800 no-underline">Lihat Lampiran</a>
                                    <span v-else class="text-gray-400 text-sm italic">Tidak ada lampiran</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Tgl Mulai:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.tgl_mulai }}</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Tgl Selesai:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.tgl_selesai }}</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Durasi:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.durasi }} Hari</div></div>
                            <div class="grid grid-cols-3"><div class="text-sm text-gray-500">Alasan:</div><div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.alasan }}</div></div>
                            
                            <div v-if="selectedRequest.status === 'RECOMMENDED'" class="grid grid-cols-3">
                                <div class="text-sm text-gray-500">Rekomendasi:</div>
                                <div class="text-sm font-semibold text-black col-span-2">{{ selectedRequest.rekomendasi_oleh }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-10 flex justify-end gap-4 border-t pt-6">
                        
                        <button @click="openRejectDialog" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2.5 rounded-lg font-bold transition-colors">
                            Tolak
                        </button>

                        <button v-if="selectedRequest.status === 'PENDING'" @click="handleApproveOrRecommend('recommend')" 
                                class="bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-lg font-bold transition-colors">
                            Beri Rekomendasi
                        </button>

                        <button v-if="selectedRequest.status === 'RECOMMENDED' && user.role === 'HRD'" @click="handleApproveOrRecommend('approve')" 
                                class="bg-green-600 hover:bg-green-700 text-white px-6 py-2.5 rounded-lg font-bold transition-colors">
                            Setujui Cuti
                        </button>

                    </div>
                </div>

                <div v-if="showRejectModal" class="absolute inset-0 bg-white/95 backdrop-blur-sm z-10 flex items-center justify-center p-8">
                    <div class="w-full max-w-lg">
                        <h3 class="text-xl font-bold text-black mb-2">Catatan Penolakan</h3>
                        <p class="text-gray-500 text-sm mb-4">Silakan tulis alasan kenapa pengajuan ini ditolak.</p>
                        
                        <textarea v-model="form.catatan" rows="4" class="w-full rounded-xl border-gray-300 focus:border-red-500 focus:ring-red-500 mb-4 p-3" placeholder="Tulis catatan di sini..."></textarea>
                        
                        <div class="flex justify-end gap-3">
                            <button @click="showRejectModal = false" class="text-gray-500 font-semibold px-4 py-2 hover:bg-gray-100 rounded-lg">Batal</button>
                            <button @click="submitReject" :disabled="!form.catatan" class="bg-red-600 text-white font-bold px-6 py-2 rounded-lg hover:bg-red-700 disabled:opacity-50">
                                Kirim Penolakan
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</template>