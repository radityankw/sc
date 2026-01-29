<script setup>
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import debounce from 'lodash/debounce';

const props = defineProps({
    karyawan: Object,
    managers: Array,
    filters: Object,
});

const page = usePage();
const user = computed(() => page.props.auth.user);

// --- SEARCH ---
const search = ref(props.filters.search || '');
watch(search, debounce((value) => {
    router.get('/data-karyawan', { search: value }, { preserveState: true, replace: true });
}, 300));

// --- MODAL STATE ---
const showModal = ref(false);
const isEditing = ref(false);
const modalTitle = computed(() => isEditing.value ? 'Edit Karyawan' : 'Tambah Karyawan Baru');

// --- PASSWORD VISIBILITY STATE ---
const showPassword = ref(false); // New state for toggling password

// --- FORM ---
const form = useForm({
    original_nik: '', // Untuk referensi saat update (karena NIK bisa diubah)
    nik: '',
    nama: '',
    tglMasuk: '',
    departemen: '',
    role: 'Staff',
    manager_nik: '',
    password: '',
});

// --- METHODS ---
const openAddModal = () => {
    isEditing.value = false;
    showPassword.value = false; // Reset password visibility
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (userData) => {
    isEditing.value = true;
    showPassword.value = false; // Reset password visibility
    form.clearErrors();
    
    // Fill form
    form.original_nik = userData.nik; // Simpan PK lama
    form.nik = userData.nik;
    form.nama = userData.nama;
    // Format tanggal yyyy-mm-dd untuk input date html5
    form.tglMasuk = userData.tglMasuk ? new Date(userData.tglMasuk).toISOString().split('T')[0] : '';
    form.departemen = userData.departemen;
    form.role = userData.role;
    form.manager_nik = userData.manager_nik;
    form.password = ''; 
    
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    form.reset();
};

const submitForm = () => {
    if (isEditing.value) {
        // Route update pakai original_nik sebagai identifier URL
        form.put(route('data-karyawan.update', form.original_nik), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('data-karyawan.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteUser = (userData) => {
    if (confirm(`Apakah Anda yakin ingin menghapus karyawan ${userData.nama}?`)) {
        router.delete(route('data-karyawan.destroy', userData.nik));
    }
};
</script>

<template>
    <Head title="Data Karyawan" />

    <div class="h-screen bg-neutral-50 flex overflow-hidden font-sans">
        
        <aside class="w-64 bg-white flex flex-col items-center py-8 px-6 fixed h-full border-r border-gray-100 z-10">
            <div class="mb-10 flex flex-col items-center">
                <div class="w-24 h-24 mb-3 flex items-center justify-center">
                    <img src="/images/logo.png" alt="Logo MK" class="w-full h-full object-contain" />
                </div>
                <p class="text-blue-900 text-xl font-bold tracking-wider">Menara Kudus</p>
            </div>

            <nav class="w-full space-y-3">
                <Link href="/dashboard" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-500 hover:text-blue-900 font-semibold transition-colors">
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
                
                <Link href="/data-karyawan" v-if="user.role === 'HRD'" class="w-full flex items-center pl-10 gap-4 px-2 py-2 text-gray-800 font-bold bg-gray-50 rounded-lg transition-colors">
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

        <main class="flex-1 ml-64 p-8 overflow-y-auto">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-black">Manajemen Data Karyawan</h1>
                <div class="flex gap-3">
                    <Link href="/data-karyawan/struktur" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center gap-2 shadow-sm">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        Struktur Organisasi
                    </Link>

                    <button @click="openAddModal" class="bg-blue-900 hover:bg-blue-800 text-white px-4 py-2 rounded-lg font-bold text-sm transition-colors flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        Tambah Karyawan
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-4 border-b border-gray-100 flex justify-end">
                    <div class="relative w-64">
                        <input v-model="search" type="text" placeholder="Cari Nama atau NIK..." class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:ring-blue-900 focus:border-blue-900">
                        <svg class="w-5 h-5 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-blue-800 text-whites">
                            <tr>
                                <th class="px-6 py-4 text-xs font-semibold text-white uppercase tracking-wider">NIK</th>
                                <th class="px-6 py-4 text-xs font-semibold text-white uppercase tracking-wider">Nama</th>
                                <th class="px-6 py-4 text-xs font-semibold text-white uppercase tracking-wider">Tgl Masuk</th>
                                <th class="px-6 py-4 text-xs font-semibold text-white uppercase tracking-wider">Departemen</th>
                                <th class="px-6 py-4 text-xs font-semibold text-white uppercase tracking-wider">Role</th>
                                <th class="px-6 py-4 text-xs font-semibold text-white uppercase tracking-wider">Atasan</th>
                                <th class="px-6 py-4 text-center text-xs font-semibold text-white uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="user in karyawan.data" :key="user.nik" class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 text-sm text-gray-600">{{ user.nik }}</td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ user.nama }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ new Date(user.tglMasuk).toLocaleDateString('id-ID') }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ user.departemen }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2 py-1 text-xs font-bold rounded-full" 
                                        :class="{
                                            'bg-purple-100 text-purple-700': user.role === 'HRD',
                                            'bg-blue-100 text-blue-700': user.role === 'Manager',
                                            'bg-gray-100 text-gray-700': user.role === 'Staff'
                                        }">
                                        {{ user.role }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ user.manager ? user.manager.nama : '-' }}
                                </td>
                                <td class="px-6 py-4 text-center flex justify-center gap-3">
                                    <button @click="openEditModal(user)" class="text-blue-600 hover:text-blue-900 font-medium text-sm">Edit</button>
                                    <button @click="deleteUser(user)" class="text-red-600 hover:text-red-900 font-medium text-sm">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="karyawan.data.length === 0">
                                <td colspan="7" class="px-6 py-8 text-center text-gray-400 text-sm italic">Data karyawan tidak ditemukan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between" v-if="karyawan.links.length > 3">
                    <div class="flex gap-1">
                        <Link 
                            v-for="(link, k) in karyawan.links" 
                            :key="k" 
                            :href="link.url"
                            v-html="link.label"
                            class="px-3 py-1 border rounded text-sm"
                            :class="{'bg-blue-900 text-white border-blue-900': link.active, 'text-gray-600 hover:bg-gray-50': !link.active, 'opacity-50 pointer-events-none': !link.url}"
                        />
                    </div>
                </div>
            </div>
        </main>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-4" @click="closeModal">
            <div class="bg-white rounded-2xl w-full max-w-2xl overflow-hidden shadow-2xl relative max-h-[90vh] overflow-y-auto" @click.stop>
                <div class="p-6">
                    <h2 class="text-xl font-bold text-black mb-6">{{ modalTitle }}</h2>
                    
                    <form @submit.prevent="submitForm" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">NIK (Nomor Induk Karyawan)</label>
                            <input v-model="form.nik" type="text" class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900">
                            <div v-if="form.errors.nik" class="text-red-500 text-xs mt-1">{{ form.errors.nik }}</div>
                        </div>

                        <div class="col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                            <input v-model="form.nama" type="text" class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900">
                            <div v-if="form.errors.nama" class="text-red-500 text-xs mt-1">{{ form.errors.nama }}</div>
                        </div>

                        <div class="col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Masuk</label>
                            <input v-model="form.tglMasuk" type="date" class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900">
                            <div v-if="form.errors.tglMasuk" class="text-red-500 text-xs mt-1">{{ form.errors.tglMasuk }}</div>
                        </div>

                        <div class="col-span-1 relative">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Password {{ isEditing ? '(Kosongkan jika tetap)' : '' }}</label>
                            <div class="relative">
                                <input 
                                    v-model="form.password" 
                                    :type="showPassword ? 'text' : 'password'" 
                                    class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900 pr-10"
                                >
                                <button 
                                    type="button" 
                                    @click="showPassword = !showPassword" 
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-gray-700 focus:outline-none"
                                >
                                    <svg v-if="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                                </button>
                            </div>
                            <div v-if="form.errors.password" class="text-red-500 text-xs mt-1">{{ form.errors.password }}</div>
                        </div>

                        <div class="col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Departemen</label>
                            <select v-model="form.departemen" class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900">
                                <option value="">- Pilih Departemen -</option>
                                <option value="HRD">HRD</option>
                                <option value="Keuangan">Keuangan</option>
                                <option value="Produksi">Produksi</option>
                                <option value="Pemasaran">Pemasaran</option>
                            </select>
                            <div v-if="form.errors.departemen" class="text-red-500 text-xs mt-1">{{ form.errors.departemen }}</div>
                        </div>

                        <div class="col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                            <select v-model="form.role" class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900">
                                <option value="Staff">Staff</option>
                                <option value="Manager">Manager</option>
                                <option value="HRD">HRD</option>
                            </select>
                            <div v-if="form.errors.role" class="text-red-500 text-xs mt-1">{{ form.errors.role }}</div>
                        </div>

                        <div class="col-span-1 md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Atasan Langsung (Manager/HRD)</label>
                            <select v-model="form.manager_nik" class="w-full rounded-lg border-gray-300 focus:ring-blue-900 focus:border-blue-900">
                                <option value="">- Tidak Ada -</option>
                                <option v-for="m in managers" :key="m.nik" :value="m.nik" v-show="m.nik !== form.nik">
                                    {{ m.nama }} ({{ m.nik }})
                                </option>
                            </select>
                            <div v-if="form.errors.manager_nik" class="text-red-500 text-xs mt-1">{{ form.errors.manager_nik }}</div>
                        </div>

                        <div class="col-span-1 md:col-span-2 flex justify-end gap-3 mt-4">
                            <button type="button" @click="closeModal" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg font-medium">Batal</button>
                            <button type="submit" class="px-6 py-2 bg-blue-900 hover:bg-blue-800 text-white rounded-lg font-bold transition-colors">
                                Simpan Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</template>