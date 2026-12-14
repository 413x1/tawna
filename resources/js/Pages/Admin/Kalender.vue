<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminTab from '../../Components/AdminTab.vue';
import Field from '../../Components/Field.vue';
import { tanggal } from '../../lib/format';

const props = defineProps({ tahun: Number, libur: Array, pengingat: Array });
const formLibur = useForm({ tanggal: '', keterangan: '' });
const simpanLibur = () => formLibur.post('/admin/kalender/libur', { preserveScroll: true, onSuccess: () => formLibur.reset() });
const hapusLibur = (h) => confirm(`Hapus ${h.keterangan}?`) && router.delete(`/admin/kalender/libur/${h.tanggal}`, { preserveScroll: true });
const gantiTahun = (d) => router.get('/admin/kalender', { tahun: props.tahun + d });

const formPengingat = useForm({ jenis: 'MASA_TUGAS', hari_sebelum: 30, aktif: true });
const simpanPengingat = () => formPengingat.post('/admin/kalender/pengingat', { preserveScroll: true, onSuccess: () => formPengingat.reset() });
const togglePengingat = (p) => router.put(`/admin/kalender/pengingat/${p.id}`, { jenis: p.jenis, hari_sebelum: p.hari_sebelum, aktif: !p.aktif }, { preserveScroll: true });
const hapusPengingat = (p) => router.delete(`/admin/kalender/pengingat/${p.id}`, { preserveScroll: true });
const JENIS = { MASA_TUGAS: 'Masa tugas', IZIN: 'Masa berlaku izin', LAPORAN: 'Laporan tahunan' };
</script>

<template>
    <Head title="Hari libur dan pengingat" />
    <AdminTab />
    <h1 class="mb-6">Hari libur dan pengingat</h1>
    <div class="grid gap-6 lg:grid-cols-[3fr_2fr]">
        <section class="kartu overflow-hidden">
            <div class="kartu-judul">
                <div><h2>Libur nasional dan cuti bersama {{ tahun }}</h2><p class="text-xs text-slate-500">Dipakai menghitung hari kerja SLA (BR-12). Isi sesuai SKB 3 Menteri.</p></div>
                <div class="flex gap-1"><button type="button" class="btn btn-kecil" @click="gantiTahun(-1)">‹</button><button type="button" class="btn btn-kecil" @click="gantiTahun(1)">›</button></div>
            </div>
            <form class="grid gap-3 border-b border-slate-200 p-5 sm:grid-cols-[10rem_1fr_auto]" @submit.prevent="simpanLibur">
                <Field :error="formLibur.errors.tanggal" id="lt"><input id="lt" v-model="formLibur.tanggal" type="date" class="input" required aria-label="Tanggal" /></Field>
                <Field :error="formLibur.errors.keterangan" id="lk"><input id="lk" v-model="formLibur.keterangan" class="input" placeholder="Keterangan, misal Cuti bersama Idul Fitri" required aria-label="Keterangan" /></Field>
                <button class="btn btn-primer self-start">Tambah</button>
            </form>
            <table class="tabel">
                <tbody>
                    <tr v-for="h in libur" :key="h.tanggal"><td class="w-40">{{ tanggal(h.tanggal, { weekday: 'short' }) }}</td><td>{{ h.keterangan }}</td><td class="text-right"><button type="button" class="btn-teks text-sm !text-red-700" @click="hapusLibur(h)">Hapus</button></td></tr>
                    <tr v-if="!libur.length"><td colspan="3" class="text-center text-slate-500">Belum ada hari libur untuk {{ tahun }}.</td></tr>
                </tbody>
            </table>
        </section>

        <section class="kartu overflow-hidden">
            <div class="kartu-judul"><div><h2>Jarak hari pengingat</h2><p class="text-xs text-slate-500">Dikirim penjadwal harian 06.00 WIB (KF-07.04, KF-07.05).</p></div></div>
            <table class="tabel">
                <tbody>
                    <tr v-for="p in pengingat" :key="p.id">
                        <td>{{ JENIS[p.jenis] }}</td><td>H-{{ p.hari_sebelum }}</td>
                        <td><button type="button" class="badge" :class="p.aktif ? 'badge-hijau' : 'badge-abu'" @click="togglePengingat(p)">{{ p.aktif ? 'Aktif' : 'Nonaktif' }}</button></td>
                        <td class="text-right"><button type="button" class="btn-teks text-sm !text-red-700" @click="hapusPengingat(p)">Hapus</button></td>
                    </tr>
                </tbody>
            </table>
            <form class="grid gap-3 border-t border-slate-200 p-5 sm:grid-cols-[1fr_6rem_auto]" @submit.prevent="simpanPengingat">
                <select v-model="formPengingat.jenis" class="input" aria-label="Jenis"><option v-for="(l, k) in JENIS" :key="k" :value="k">{{ l }}</option></select>
                <input v-model="formPengingat.hari_sebelum" type="number" min="1" max="365" class="input" aria-label="Hari sebelum" />
                <button class="btn btn-primer">Tambah</button>
                <p v-if="formPengingat.errors.hari_sebelum" class="galat sm:col-span-3">{{ formPengingat.errors.hari_sebelum }}</p>
            </form>
        </section>
    </div>
</template>
