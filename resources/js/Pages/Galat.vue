<script setup>
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({ kode: Number, pesan: String });
const JUDUL = { 403: 'Akses ditolak', 404: 'Tidak ditemukan', 500: 'Terjadi galat', 503: 'Layanan sedang dipelihara' };
const URAIAN = {
    403: 'Peran Anda tidak berhak membuka halaman atau menjalankan aksi ini.',
    404: 'Data tidak ada atau berada di luar cakupan unit Anda.',
    500: 'Silakan coba lagi beberapa saat. Bila berulang, hubungi admin Biro PAKLN.',
    503: 'Silakan kembali beberapa saat lagi.',
};
</script>

<template>
    <Head :title="JUDUL[kode]" />
    <div class="kartu kartu-isi mx-auto mt-10 max-w-lg text-center">
        <div class="text-5xl font-bold text-slate-300">{{ kode }}</div>
        <h1 class="mt-2 !text-xl">{{ JUDUL[kode] }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ pesan || URAIAN[kode] }}</p>
        <Link href="/dasbor" class="btn mt-5">Ke dasbor</Link>
    </div>
</template>
