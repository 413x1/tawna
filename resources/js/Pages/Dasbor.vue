<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import StatCard from '../Components/StatCard.vue';
import StatusBadge from '../Components/StatusBadge.vue';
import SlaBadge from '../Components/SlaBadge.vue';
import Kosong from '../Components/Kosong.vue';

const props = defineProps({ ringkasan: Object, perluTindakan: Array, akanBerakhir: Array, perStatus: Array, filterStatus: String });
const page = usePage();
const peran = computed(() => page.props.auth.user.peran);
const pengaju = computed(() => ['OPERATOR_UK', 'VERIFIKATOR_UNOR'].includes(peran.value));
const cakupan = computed(() => ({
    OPERATOR_UK: 'Permohonan dan izin TAWNA di unit kerja Anda.',
    VERIFIKATOR_UNOR: 'Permohonan dan izin TAWNA di Unit Organisasi Anda.',
    ADMIN: 'Ringkasan data. Kelola master dan pengguna lewat menu samping.',
}[peran.value] ?? 'Permohonan dan izin TAWNA seluruh Unit Organisasi.'));

const tautanAksi = (s) => ({
    MENUNGGU_VERIFIKASI: peran.value === 'OPERATOR_BIRO' ? 'Periksa' : 'Lihat',
    DIPROSES_KL: peran.value === 'OPERATOR_BIRO' ? 'Catat' : 'Lihat',
    MENUNGGU_UNOR: peran.value === 'VERIFIKATOR_UNOR' ? 'Tinjau' : 'Lihat',
    DRAF: 'Lanjutkan', DIKEMBALIKAN_UNOR: 'Perbaiki', DIKEMBALIKAN_BIRO: 'Perbaiki',
}[s] ?? 'Lihat');

const saring = (e) => router.get('/dasbor', e.target.value ? { status: e.target.value } : {}, { preserveState: true, preserveScroll: true, only: ['perluTindakan', 'filterStatus'] });
</script>

<template>
    <Head title="Dasbor" />
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1>Dasbor</h1>
            <p class="mt-1 text-slate-600">{{ cakupan }}</p>
        </div>
        <div v-if="peran !== 'ADMIN'" class="flex gap-3">
            <Link href="/rekap" class="btn">Ekspor rekap</Link>
            <Link v-if="pengaju" href="/permohonan/baru" class="btn btn-primer">+ Buat permohonan</Link>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="TAWNA aktif" :nilai="ringkasan.tawna_aktif" :sub="`di ${ringkasan.unor_aktif} Unit Organisasi`" href="/tawna?status=AKTIF" />
        <StatCard label="Permohonan berjalan" :nilai="ringkasan.permohonan_berjalan"
            :sub="`${ringkasan.menunggu_verifikasi} menunggu verifikasi Biro · ${ringkasan.menunggu_unor} menunggu Unor`" href="/permohonan?status=BERJALAN" />
        <StatCard label="Terlambat SLA" :nilai="ringkasan.terlambat_sla" sub="lewat batas hari kerja" :nada="ringkasan.terlambat_sla ? 'merah' : 'netral'" href="/permohonan?sla=TERLAMBAT" />
        <StatCard label="Izin berakhir ≤ 90 hari" :nilai="ringkasan.berakhir_90" :sub="`${ringkasan.berakhir_90_tanpa_permohonan} belum ada permohonan`"
            :nada="ringkasan.berakhir_90_tanpa_permohonan ? 'kuning' : 'netral'" href="/rekap#berakhir" />
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
        <section v-if="peran !== 'ADMIN'" class="kartu overflow-hidden">
            <div class="kartu-judul">
                <h2>Permohonan perlu tindakan</h2>
                <label class="flex items-center gap-2 text-sm text-slate-600">Status
                    <select class="input !w-48" :value="filterStatus ?? ''" @change="saring">
                        <option value="">Sesuai peran saya</option>
                        <option v-for="s in perStatus" :key="s.status" :value="s.status">{{ s.label }} ({{ s.jumlah }})</option>
                    </select>
                </label>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead><tr><th>No. permohonan</th><th>TAWNA</th><th>Varian</th><th>Unor</th><th>Status</th><th>Sisa SLA</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="p in perluTindakan" :key="p.id">
                            <td><Link :href="`/permohonan/${p.id}`" class="font-medium">{{ p.nomor }}</Link></td>
                            <td>
                                <div>{{ p.tawna }}</div>
                                <div class="text-xs text-slate-500">{{ p.negara }} · Paspor {{ p.jenis_paspor === 'DINAS' ? 'dinas' : 'umum' }}</div>
                            </td>
                            <td>{{ p.varian }}</td>
                            <td>{{ p.unor }}</td>
                            <td><StatusBadge :status="p.status" :label="p.status_label" :tahap="p.tahap" /></td>
                            <td><SlaBadge :sla="p.sla" /></td>
                            <td><Link :href="`/permohonan/${p.id}`">{{ tautanAksi(p.status) }}</Link></td>
                        </tr>
                    </tbody>
                </table>
                <Kosong v-if="!perluTindakan.length">Tidak ada permohonan yang perlu tindakan.</Kosong>
            </div>
        </section>

        <div class="space-y-6">
            <section class="kartu kartu-isi">
                <h2 class="mb-3">Izin akan berakhir</h2>
                <ul class="space-y-3">
                    <li v-for="(i, k) in akanBerakhir" :key="k" class="flex items-start justify-between gap-3">
                        <div>
                            <Link :href="`/tawna/${i.tawna_id}`" class="font-semibold text-slate-900 no-underline hover:underline">{{ i.tawna }}</Link>
                            <div class="text-xs text-slate-500">{{ i.jenis }} · {{ i.unor }}</div>
                        </div>
                        <span class="font-semibold whitespace-nowrap" :class="i.sisa_hari <= 30 ? 'text-red-700' : 'text-amber-700'">{{ i.sisa_hari }} hari</span>
                    </li>
                </ul>
                <p v-if="!akanBerakhir.length" class="text-sm text-slate-500">Tidak ada dalam 90 hari ke depan.</p>
                <Link v-else href="/rekap#berakhir" class="mt-3 inline-block text-sm">Lihat semua ({{ ringkasan.berakhir_90 }})</Link>
            </section>
            <section v-if="peran !== 'ADMIN'" class="kartu kartu-isi">
                <h2 class="mb-2">Laporan tahunan belum masuk</h2>
                <p class="text-sm text-slate-600">{{ ringkasan.laporan_belum }} TAWNA aktif (masa tugas lebih dari 10 bulan) belum memiliki laporan evaluasi periode berjalan.</p>
                <Link href="/laporan" class="mt-3 inline-block text-sm">Buka daftar laporan</Link>
            </section>
        </div>
    </div>
</template>
