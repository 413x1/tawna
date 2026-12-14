<script setup>
import { ukuran } from '../lib/format';

defineProps({ berkas: Object, teks: String });
</script>

<template>
    <span v-if="berkas">
        <a :href="`/berkas/${berkas.id}`" target="_blank" rel="noopener">{{ teks ?? berkas.nama }}</a>
        <span v-if="!teks" class="text-xs text-slate-500 whitespace-nowrap"> ·{{ ukuran(berkas.ukuran) }}<template v-if="berkas.versi > 1"> · versi {{ berkas.versi }}</template></span>
        <span v-if="berkas.status_pindai === 'TERINFEKSI'" class="badge badge-merah ml-1">Malware</span>
    </span>
    <span v-else class="text-slate-400">—</span>
</template>
