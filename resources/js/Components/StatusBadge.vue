<script setup>
import { computed } from 'vue';

const props = defineProps({ status: String, label: String, tahap: Object });

const WARNA = {
    DRAF: 'badge-abu', MENUNGGU_UNOR: 'badge-biru', DIKEMBALIKAN_UNOR: 'badge-kuning', MENUNGGU_VERIFIKASI: 'badge-biru',
    DIKEMBALIKAN_BIRO: 'badge-kuning', DIPROSES_KL: 'badge-ungu', SELESAI: 'badge-hijau', DITOLAK: 'badge-merah',
    DIBATALKAN: 'badge-abu', AKTIF: 'badge-hijau', BERAKHIR: 'badge-merah', BELUM_DIMULAI: 'badge-abu',
    DIAJUKAN: 'badge-biru', TERBIT: 'badge-hijau', SESUAI: 'badge-hijau', PERLU_PERBAIKAN: 'badge-kuning', BELUM: 'badge-abu',
    WAJIB: 'badge-merah', OPSIONAL: 'badge-abu', TIDAK_BERLAKU: 'badge-abu',
};
const LABEL = {
    BELUM_DIMULAI: 'Belum mulai', DIAJUKAN: 'Berjalan', TERBIT: 'Terbit', DITOLAK: 'Ditolak', SESUAI: 'Sesuai',
    PERLU_PERBAIKAN: 'Perlu perbaikan', BELUM: 'Belum diperiksa', WAJIB: 'Wajib', OPSIONAL: 'Opsional', TIDAK_BERLAKU: '—',
    AKTIF: 'Aktif', SELESAI: 'Selesai', BERAKHIR: 'Berakhir', DRAF: 'Draf',
};

const teks = computed(() => {
    const dasar = props.label ?? LABEL[props.status] ?? props.status;
    return props.tahap ? `${dasar} · Tahap ${props.tahap.aktif}/${props.tahap.total}` : dasar;
});
</script>

<template>
    <span class="badge" :class="WARNA[status] ?? 'badge-abu'">{{ teks }}</span>
</template>
