<script setup>
defineProps({ label: String, nilai: [Number, String], sub: String, nada: { type: String, default: 'netral' }, href: String });
const NADA = {
    netral: 'border-slate-200 text-slate-600',
    merah: 'border-red-300 text-red-700',
    kuning: 'border-amber-300 text-amber-700',
};
</script>

<template>
    <component :is="href ? 'a' : 'div'" :href="href" class="kartu kartu-isi block no-underline" :class="NADA[nada]">
        <div class="text-sm font-medium">{{ label }}</div>
        <div class="mt-1 text-4xl font-bold text-slate-900" :class="{ '!text-red-700': nada === 'merah', '!text-amber-700': nada === 'kuning' }">{{ nilai }}</div>
        <div v-if="sub" class="mt-2 text-xs text-slate-500">{{ sub }}</div>
    </component>
</template>
