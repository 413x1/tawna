<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import StatusBadge from '../../Components/StatusBadge.vue';
import Pagination from '../../Components/Pagination.vue';
import Kosong from '../../Components/Kosong.vue';
import { tanggal } from '../../lib/format';

const props = defineProps({ data: Object, filter: Object, opsi: Object, bolehTambah: Boolean });
const f = reactive({ q: '', negara: '', unor: '', skema: '', status: '', ...props.filter });
const terapkan = () => router.get('/tawna', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true });
</script>

<template>
    <Head title="Register TAWNA" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1>Register TAWNA</h1>
        <Link v-if="bolehTambah" href="/tawna/baru" class="btn btn-primer">+ TAWNA baru</Link>
    </div>

    <form class="kartu kartu-isi mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" @submit.prevent="terapkan">
        <input v-model="f.q" class="input lg:col-span-2" placeholder="Nama, atau nomor paspor lengkap" aria-label="Cari" />
        <select v-model="f.negara" class="input" aria-label="Negara"><option value="">Semua negara</option><option v-for="n in opsi.negara" :key="n.value" :value="n.value">{{ n.label }}</option></select>
        <select v-model="f.unor" class="input" aria-label="Unor"><option value="">Semua Unor</option><option v-for="n in opsi.unor" :key="n.value" :value="n.value">{{ n.label }}</option></select>
        <select v-model="f.skema" class="input" aria-label="Skema"><option value="">Semua skema</option><option value="G2G">G to G</option><option value="B2G">B to G</option></select>
        <div class="flex gap-2">
            <select v-model="f.status" class="input" aria-label="Status penugasan">
                <option value="">Semua status</option><option value="AKTIF">Aktif</option><option value="DRAF">Draf</option>
                <option value="BERAKHIR">Berakhir</option><option value="SELESAI">Selesai</option><option value="TANPA">Tanpa penugasan</option>
            </select>
            <button class="btn">Saring</button>
        </div>
    </form>

    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Nama</th><th>Negara</th><th>Paspor</th><th>Unit Kerja / Unor</th><th>Skema</th><th>Masa tugas s.d.</th><th>Status</th></tr></thead>
                <tbody>
                    <tr v-for="t in data.data" :key="t.id">
                        <td><Link :href="`/tawna/${t.id}`" class="font-medium">{{ t.nama }}</Link></td>
                        <td>{{ t.negara }}</td>
                        <td>{{ t.paspor }}<div class="text-xs text-slate-500">{{ t.jenis_paspor === 'DINAS' ? 'Dinas' : 'Umum' }}</div></td>
                        <td><template v-if="t.penugasan">{{ t.penugasan.unit_kerja }}<div class="text-xs text-slate-500">{{ t.penugasan.unor }}</div></template><span v-else class="text-slate-400">—</span></td>
                        <td>{{ t.penugasan?.skema ?? '—' }}</td>
                        <td>
                            {{ t.penugasan ? tanggal(t.penugasan.tgl_selesai) : '—' }}
                            <div v-if="t.peringatan_paspor" class="text-xs font-medium text-amber-700">Paspor berakhir lebih dulu</div>
                        </td>
                        <td><StatusBadge v-if="t.penugasan" :status="t.penugasan.status" /><span v-else class="badge badge-abu">Tanpa penugasan</span></td>
                    </tr>
                </tbody>
            </table>
            <Kosong v-if="!data.data.length" />
        </div>
        <Pagination :data="data" />
    </div>
</template>
