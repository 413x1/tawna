<script setup>
defineProps({ sla: Object, besar: Boolean });
</script>

<template>
    <span v-if="!sla || !sla.mulai" class="text-slate-500">Belum mulai</span>
    <span v-else-if="sla.indikator === 'TERLAMBAT'" class="font-semibold text-red-700">Terlambat {{ -sla.sisa }} HK</span>
    <span v-else-if="sla.selesai" class="font-semibold text-emerald-700">Selesai {{ sla.terpakai }} HK</span>
    <span v-else-if="sla.indikator === 'MENDEKATI'" class="font-semibold text-amber-700">{{ sla.sisa }} HK</span>
    <span v-else class="font-semibold text-emerald-700">{{ sla.sisa }} HK</span>
</template>
