<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const tutup = ref(false);
const sukses = computed(() => page.props.flash?.sukses);
const galat = computed(() => page.props.flash?.galat || page.props.errors?.aksi);
watch(() => page.url + (sukses.value ?? '') + (galat.value ?? ''), () => (tutup.value = false));
</script>

<template>
    <div v-if="!tutup && (sukses || galat)" class="mb-5 flex items-start justify-between gap-4 rounded-lg border px-4 py-3 text-sm"
        :class="galat ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'" role="status">
        <span>{{ galat || sukses }}</span>
        <button type="button" class="font-bold" aria-label="Tutup" @click="tutup = true">&times;</button>
    </div>
</template>
