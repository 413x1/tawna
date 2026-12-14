<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import Pagination from '../Components/Pagination.vue';
import Kosong from '../Components/Kosong.vue';
import { waktu } from '../lib/format';

defineProps({ data: Object });
const bacaSemua = () => router.post('/notifikasi/baca-semua', {}, { preserveScroll: true });
</script>

<template>
    <Head title="Notifikasi" />
    <div class="mb-6 flex items-center justify-between gap-4">
        <h1>Notifikasi</h1>
        <button type="button" class="btn" @click="bacaSemua">Tandai semua dibaca</button>
    </div>
    <div class="kartu overflow-hidden">
        <ul>
            <li v-for="n in data.data" :key="n.id" class="border-b border-slate-100 px-5 py-4" :class="n.dibaca ? '' : 'bg-blue-50/50'">
                <Link :href="`/notifikasi/${n.id}/buka`" class="block text-slate-900 no-underline">
                    <div class="flex items-start justify-between gap-4">
                        <div class="font-semibold"><span v-if="!n.dibaca" class="mr-2 inline-block h-2 w-2 rounded-full bg-primer" />{{ n.judul }}</div>
                        <span class="text-xs whitespace-nowrap text-slate-500">{{ waktu(n.waktu) }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-600">{{ n.isi }}</p>
                </Link>
            </li>
        </ul>
        <Kosong v-if="!data.data.length">Belum ada notifikasi.</Kosong>
        <Pagination :data="data" />
    </div>
</template>
