<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const TAB = [
    ['Pengguna', '/admin/pengguna'], ['Matriks syarat', '/admin/matriks'], ['Varian, tahap, SLA', '/admin/varian'],
    ['Data master', '/admin/master/unit-organisasi'], ['Hari libur & pengingat', '/admin/kalender'], ['Log audit', '/admin/audit'],
];
const aktif = (href) => page.url.startsWith(href.split('/').slice(0, 3).join('/'));
</script>

<template>
    <nav v-if="$page.props.auth.user.peran === 'ADMIN'" class="mb-6 flex flex-wrap gap-1 border-b border-slate-200" aria-label="Menu admin">
        <Link v-for="[l, h] in TAB" :key="h" :href="h" class="-mb-px border-b-2 px-3 py-2 text-sm font-medium no-underline"
            :class="aktif(h) ? 'border-primer text-primer' : 'border-transparent text-slate-600 hover:text-slate-900'">{{ l }}</Link>
    </nav>
</template>
