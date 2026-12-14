<script setup>
defineProps({ aktif: Number });
const LANGKAH = ['Data TAWNA dan penugasan', 'Jenis permohonan', 'Unggah dokumen', 'Tinjau dan kirim'];
</script>

<template>
    <ol class="kartu mb-6 grid gap-3 px-5 py-4 sm:grid-cols-4">
        <li v-for="(l, i) in LANGKAH" :key="i" class="flex items-center gap-3 text-sm font-semibold"
            :class="i + 1 === aktif ? 'text-primer' : i + 1 < aktif ? 'text-slate-800' : 'text-slate-500'">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs"
                :class="i + 1 === aktif ? 'bg-primer text-white' : i + 1 < aktif ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-600'">
                <template v-if="i + 1 < aktif">✓</template><template v-else>{{ i + 1 }}</template>
            </span>
            {{ l }}
        </li>
    </ol>
</template>
