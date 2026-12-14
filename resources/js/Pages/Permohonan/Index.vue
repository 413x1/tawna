<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import StatusBadge from '../../Components/StatusBadge.vue';
import SlaBadge from '../../Components/SlaBadge.vue';
import Pagination from '../../Components/Pagination.vue';
import Kosong from '../../Components/Kosong.vue';

const props = defineProps({ data: Object, filter: Object, opsi: Object, bolehBuat: Boolean });
const f = reactive({ q: props.filter.q ?? '', status: props.filter.status ?? '', varian: props.filter.varian ?? '', sla: props.filter.sla ?? '', antrian: props.filter.antrian ?? '' });
const terapkan = () => router.get('/permohonan', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true });
const judul = { unor: 'Persetujuan Unit Organisasi', biro: 'Verifikasi dan proses Biro' }[props.filter.antrian] ?? 'Permohonan';
</script>

<template>
    <Head :title="judul" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1>{{ judul }}</h1>
        <Link v-if="bolehBuat" href="/permohonan/baru" class="btn btn-primer">+ Buat permohonan</Link>
    </div>

    <form class="kartu kartu-isi mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="terapkan">
        <input v-model="f.q" class="input lg:col-span-2" placeholder="Cari nomor atau nama TAWNA" aria-label="Cari" />
        <select v-model="f.status" class="input" aria-label="Status">
            <option value="">Semua status</option>
            <option value="BERJALAN">Semua yang berjalan</option>
            <option v-for="s in opsi.status" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>
        <select v-model="f.varian" class="input" aria-label="Varian">
            <option value="">Semua varian</option>
            <option v-for="v in opsi.varian" :key="v.value" :value="v.value">{{ v.label }}</option>
        </select>
        <div class="flex gap-2">
            <select v-model="f.sla" class="input" aria-label="SLA">
                <option value="">Semua SLA</option>
                <option value="TERLAMBAT">Terlambat</option>
                <option value="MENDEKATI">Mendekati batas</option>
            </select>
            <button class="btn">Saring</button>
        </div>
    </form>

    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>No. permohonan</th><th>TAWNA</th><th>Varian</th><th>Unor / Unit Kerja</th><th>Jalur</th><th>Status</th><th>SLA</th></tr></thead>
                <tbody>
                    <tr v-for="p in data.data" :key="p.id">
                        <td><Link :href="`/permohonan/${p.id}`" class="font-medium">{{ p.nomor }}</Link></td>
                        <td>{{ p.tawna }}<div class="text-xs text-slate-500">{{ p.negara }}</div></td>
                        <td>{{ p.varian }}<div class="text-xs text-slate-500">{{ p.varian_nama }}</div></td>
                        <td>{{ p.unor }}<div class="text-xs text-slate-500">{{ p.unit_kerja }}</div></td>
                        <td class="text-xs">{{ p.jalur === 'UNOR' ? 'Unor' : 'Unit Kerja' }}</td>
                        <td><StatusBadge :status="p.status" :label="p.status_label" :tahap="p.tahap" /></td>
                        <td><SlaBadge :sla="p.sla" /></td>
                    </tr>
                </tbody>
            </table>
            <Kosong v-if="!data.data.length">Tidak ada permohonan yang cocok.</Kosong>
        </div>
        <Pagination :data="data" />
    </div>
</template>
