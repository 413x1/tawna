<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ data: Object });
</script>

<template>
    <div v-if="data && data.last_page > 1" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3 text-sm">
        <span class="text-slate-500">{{ data.from }}–{{ data.to }} dari {{ data.total }}</span>
        <div class="flex flex-wrap gap-1">
            <template v-for="(l, i) in data.links" :key="i">
                <Link v-if="l.url" :href="l.url" preserve-scroll
                    class="rounded-md border px-3 py-1 no-underline"
                    :class="l.active ? 'border-primer bg-primer text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50'">
                    <span v-html="l.label.replace('Previous', 'Sebelumnya').replace('Next', 'Berikutnya')" />
                </Link>
                <span v-else class="rounded-md border border-slate-200 px-3 py-1 text-slate-400" v-html="l.label.replace('Previous', 'Sebelumnya').replace('Next', 'Berikutnya')" />
            </template>
        </div>
    </div>
</template>
