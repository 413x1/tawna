<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import StatCard from '../../Components/StatCard.vue';
import { tanggal } from '../../lib/format';

const props = defineProps({ agregat: Object, perStatus: Array, kinerja: Object, akanBerakhir: Array, ringkasan: Object, tahun: Number });
const maks = (arr) => Math.max(1, ...arr.map((x) => x.jumlah));
const tahunIni = new Date().getFullYear();
const opsiTahun = [tahunIni - 1, tahunIni, tahunIni + 1];
const ubahTahun = (e) => router.get('/rekap', e.target.value ? { tahun: e.target.value } : {}, { preserveScroll: true });
const statusAda = computed(() => props.perStatus.filter((s) => s.jumlah > 0));
</script>

<template>
    <Head title="Rekap dan laporan" />
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1>Rekap dan laporan</h1>
            <p class="mt-1 text-slate-600">Sesuai cakupan data akun Anda.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="/rekap/ekspor?jenis=tawna&format=xlsx" class="btn">Rekap TAWNA (Excel)</a>
            <a href="/rekap/ekspor?jenis=permohonan&format=xlsx" class="btn">Rekap permohonan (Excel)</a>
            <a href="/rekap/ekspor?jenis=tawna&format=pdf" class="btn">Cetak TAWNA (PDF)</a>
            <a href="/rekap/ekspor?jenis=permohonan&format=pdf" class="btn btn-primer">Cetak permohonan (PDF)</a>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="TAWNA aktif" :nilai="ringkasan.tawna_aktif" :sub="`di ${ringkasan.unor_aktif} Unit Organisasi`" />
        <StatCard label="Permohonan berjalan" :nilai="ringkasan.permohonan_berjalan" />
        <StatCard label="Selesai dalam SLA" :nilai="kinerja.persen_tepat != null ? `${String(kinerja.persen_tepat).replace('.', ',')}%` : '—'" :sub="`dari ${kinerja.total} permohonan yang sudah lengkap · target 90%`" />
        <StatCard label="Terlambat SLA" :nilai="ringkasan.terlambat_sla" :nada="ringkasan.terlambat_sla ? 'merah' : 'netral'" />
    </div>

    <h2 class="mb-3">TAWNA aktif</h2>
    <div class="mb-8 grid gap-4 lg:grid-cols-3">
        <section v-for="(judul, k) in { unor: 'Per Unit Organisasi', skema: 'Per skema', negara: 'Per negara' }" :key="k" class="kartu kartu-isi">
            <h3 class="mb-3 text-sm font-semibold">{{ judul }}</h3>
            <ul class="space-y-2 text-sm">
                <li v-for="r in agregat[k]" :key="r.label">
                    <div class="flex justify-between gap-2"><span>{{ r.label }}</span><strong>{{ r.jumlah }}</strong></div>
                    <div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-primer" :style="{ width: (r.jumlah / maks(agregat[k])) * 100 + '%' }" /></div>
                </li>
                <li v-if="!agregat[k].length" class="text-slate-500">Belum ada.</li>
            </ul>
        </section>
    </div>

    <div class="mb-3 flex items-center justify-between gap-3">
        <h2>Kinerja SLA</h2>
        <label class="flex items-center gap-2 text-sm">Tahun lengkap
            <select class="input !w-28" :value="tahun ?? ''" @change="ubahTahun"><option value="">Semua</option><option v-for="t in opsiTahun" :key="t" :value="t">{{ t }}</option></select>
        </label>
    </div>
    <div class="mb-8 grid gap-4 lg:grid-cols-[2fr_1fr]">
        <section class="kartu overflow-hidden">
            <table class="tabel">
                <thead><tr><th>Varian</th><th>Permohonan</th><th>Selesai</th><th>Tepat waktu</th><th>Rata-rata HK</th><th>SLA</th></tr></thead>
                <tbody>
                    <tr v-for="v in kinerja.per_varian" :key="v.varian">
                        <td class="font-semibold">{{ v.varian }}</td><td>{{ v.jumlah }}</td><td>{{ v.selesai }}</td><td>{{ v.tepat_waktu }}</td>
                        <td :class="v.rata_hk > v.sla_hk ? 'font-semibold text-red-700' : ''">{{ String(v.rata_hk).replace('.', ',') }}</td><td>{{ v.sla_hk }} HK</td>
                    </tr>
                    <tr v-if="!kinerja.per_varian.length"><td colspan="6" class="text-center text-slate-500">Belum ada permohonan yang dinyatakan lengkap.</td></tr>
                </tbody>
            </table>
        </section>
        <section class="kartu kartu-isi">
            <h3 class="mb-3 text-sm font-semibold">Rata-rata durasi per instansi K/L</h3>
            <ul class="space-y-2 text-sm">
                <li v-for="i in kinerja.per_instansi" :key="i.instansi" class="flex justify-between"><span>{{ i.instansi }} <span class="text-xs text-slate-500">({{ i.jumlah }} tahap)</span></span><strong>{{ String(i.rata_hk).replace('.', ',') }} HK</strong></li>
                <li v-if="!kinerja.per_instansi.length" class="text-slate-500">Belum ada tahap terbit.</li>
            </ul>
            <h3 class="mt-6 mb-3 text-sm font-semibold">Permohonan per status</h3>
            <ul class="space-y-1 text-sm">
                <li v-for="s in statusAda" :key="s.status" class="flex justify-between"><Link :href="`/permohonan?status=${s.status}`">{{ s.label }}</Link><strong>{{ s.jumlah }}</strong></li>
            </ul>
        </section>
    </div>

    <h2 id="berakhir" class="mb-3">Izin dan masa tugas berakhir dalam 90 hari</h2>
    <section class="kartu overflow-hidden">
        <table class="tabel">
            <thead><tr><th>TAWNA</th><th>Jenis</th><th>Unor</th><th>Berakhir</th><th>Sisa</th><th>Permohonan lanjutan</th></tr></thead>
            <tbody>
                <tr v-for="(i, k) in akanBerakhir" :key="k">
                    <td><Link :href="`/tawna/${i.tawna_id}`">{{ i.tawna }}</Link></td><td>{{ i.jenis }}</td><td>{{ i.unor }}</td><td>{{ tanggal(i.tanggal) }}</td>
                    <td :class="i.sisa_hari <= 30 ? 'font-semibold text-red-700' : 'font-semibold text-amber-700'">{{ i.sisa_hari }} hari</td>
                    <td><span class="badge" :class="i.ada_permohonan ? 'badge-hijau' : 'badge-kuning'">{{ i.ada_permohonan ? 'Sudah diajukan' : 'Belum ada' }}</span></td>
                </tr>
                <tr v-if="!akanBerakhir.length"><td colspan="6" class="text-center text-slate-500">Tidak ada.</td></tr>
            </tbody>
        </table>
    </section>
</template>
