<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminTab from '../../Components/AdminTab.vue';
import Pagination from '../../Components/Pagination.vue';
import Modal from '../../Components/Modal.vue';
import Kosong from '../../Components/Kosong.vue';
import { waktu } from '../../lib/format';

const props = defineProps({ data: Object, filter: Object, opsi: Object });
const f = reactive({ pengguna: '', entitas: '', aksi: '', dari: '', sampai: '', ...props.filter });
const saring = () => router.get('/admin/audit', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true });
const detail = ref(null);
</script>

<template>
    <Head title="Log audit" />
    <AdminTab />
    <h1>Log audit</h1>
    <p class="mt-1 mb-5 text-slate-600">Catatan hanya-tambah untuk login, perubahan data, unduh berkas, dan perubahan status. Tidak dapat diubah atau dihapus (KF-12.03).</p>
    <form class="kartu kartu-isi mb-5 grid gap-3 sm:grid-cols-3 lg:grid-cols-6" @submit.prevent="saring">
        <select v-model="f.pengguna" class="input" aria-label="Pengguna"><option value="">Semua pengguna</option><option v-for="u in opsi.pengguna" :key="u.value" :value="u.value">{{ u.label }}</option></select>
        <select v-model="f.entitas" class="input" aria-label="Entitas"><option value="">Semua entitas</option><option v-for="e in opsi.entitas" :key="e">{{ e }}</option></select>
        <select v-model="f.aksi" class="input" aria-label="Aksi"><option value="">Semua aksi</option><option v-for="a in opsi.aksi" :key="a">{{ a }}</option></select>
        <input v-model="f.dari" type="date" class="input" aria-label="Dari" />
        <input v-model="f.sampai" type="date" class="input" aria-label="Sampai" />
        <button class="btn">Cari</button>
    </form>
    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>IP</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="l in data.data" :key="l.id">
                        <td class="whitespace-nowrap">{{ waktu(l.waktu) }}</td><td>{{ l.pengguna }}</td><td><span class="badge badge-abu">{{ l.aksi }}</span></td>
                        <td>{{ l.entitas }}<span v-if="l.entitas_id" class="text-slate-500"> #{{ l.entitas_id }}</span></td><td class="text-xs">{{ l.ip ?? '—' }}</td>
                        <td><button v-if="l.data_lama || l.data_baru" type="button" class="btn-teks text-sm" @click="detail = l">Rincian</button></td>
                    </tr>
                </tbody>
            </table>
            <Kosong v-if="!data.data.length" />
        </div>
        <Pagination :data="data" />
    </div>
    <Modal v-if="detail" :judul="`${detail.aksi} ${detail.entitas} #${detail.entitas_id ?? ''}`" lebar="max-w-3xl" @tutup="detail = null">
        <div class="grid gap-4 text-xs sm:grid-cols-2">
            <div><div class="mb-1 font-semibold">Data lama</div><pre class="overflow-x-auto rounded bg-slate-50 p-3">{{ JSON.stringify(detail.data_lama, null, 2) }}</pre></div>
            <div><div class="mb-1 font-semibold">Data baru</div><pre class="overflow-x-auto rounded bg-slate-50 p-3">{{ JSON.stringify(detail.data_baru, null, 2) }}</pre></div>
        </div>
    </Modal>
</template>
