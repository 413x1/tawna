<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Pagination from '../../Components/Pagination.vue';
import Kosong from '../../Components/Kosong.vue';
import Modal from '../../Components/Modal.vue';
import { tanggal, waktu } from '../../lib/format';

defineProps({ laporan: Object, kepatuhan: Array, boleh: Object });
const detail = ref(null);
const terima = (l) => router.put(`/laporan/${l.id}/terima`, {}, { preserveScroll: true });
const BAGIAN = { ringkasan_tugas: 'Rincian tugas dan rencana kerja', capaian: 'Capaian', perkembangan_proyek: 'Perkembangan proyek dan hasil kerja sama',
    alih_pengetahuan: 'Alih pengetahuan dan teknologi', saran: 'Saran dan rekomendasi', justifikasi_perpanjangan: 'Justifikasi perpanjangan' };
</script>

<template>
    <Head title="Laporan tahunan" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1>Laporan tahunan</h1>
            <p class="mt-1 text-slate-600">Laporan perkembangan TAWNA dan laporan evaluasi Unit Kerja, minimal 1 kali per tahun (BR-13).</p>
        </div>
        <Link v-if="boleh.unggah" href="/laporan/baru" class="btn btn-primer">+ Unggah laporan</Link>
    </div>

    <section class="kartu mb-6 overflow-hidden">
        <div class="kartu-judul"><h2>Kepatuhan per TAWNA aktif</h2></div>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>TAWNA</th><th>Penugasan</th><th>Unit Kerja</th><th>Masa tugas s.d.</th><th>Perkembangan</th><th>Evaluasi</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="k in kepatuhan" :key="k.penugasan_id">
                        <td class="font-medium">{{ k.tawna }}</td><td>{{ k.kode }}</td><td>{{ k.unit_kerja }}</td><td>{{ tanggal(k.tgl_selesai) }}</td>
                        <td><span class="badge" :class="k.perkembangan ? 'badge-hijau' : 'badge-kuning'">{{ k.perkembangan ? 'Sudah' : 'Belum' }}</span></td>
                        <td><span class="badge" :class="k.evaluasi ? 'badge-hijau' : 'badge-kuning'">{{ k.evaluasi ? 'Sudah' : 'Belum' }}</span></td>
                        <td><Link v-if="boleh.unggah && (!k.perkembangan || !k.evaluasi)" :href="`/laporan/baru?penugasan=${k.penugasan_id}&jenis=${k.evaluasi ? 'PERKEMBANGAN' : 'EVALUASI'}`">Unggah</Link></td>
                    </tr>
                </tbody>
            </table>
            <Kosong v-if="!kepatuhan.length">Tidak ada TAWNA aktif.</Kosong>
        </div>
    </section>

    <section class="kartu overflow-hidden">
        <div class="kartu-judul"><h2>Laporan masuk</h2></div>
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Jenis</th><th>TAWNA</th><th>Periode</th><th>Disahkan</th><th>Rekomendasi</th><th>Diterima Unor</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="l in laporan.data" :key="l.id">
                        <td>{{ l.jenis === 'EVALUASI' ? 'Evaluasi Unit Kerja' : 'Perkembangan TAWNA' }}</td>
                        <td><Link :href="`/tawna/${l.tawna_id}`">{{ l.tawna }}</Link><div class="text-xs text-slate-500">{{ l.unit_kerja }}</div></td>
                        <td>{{ tanggal(l.periode_mulai) }} – {{ tanggal(l.periode_selesai) }}</td>
                        <td>{{ tanggal(l.tgl_pengesahan) }}</td>
                        <td><span v-if="l.rekomendasi" class="badge" :class="l.rekomendasi === 'LANJUT' ? 'badge-hijau' : 'badge-abu'">{{ l.rekomendasi === 'LANJUT' ? 'Perpanjang' : 'Akhiri (EPO)' }}</span><span v-else>—</span></td>
                        <td>
                            <template v-if="l.diterima">{{ waktu(l.diterima) }}<div class="text-xs text-slate-500">{{ l.penerima }}</div></template>
                            <button v-else-if="boleh.terima && l.jenis === 'EVALUASI'" type="button" class="btn btn-kecil" @click="terima(l)">Terima</button>
                            <span v-else>—</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <a :href="`/berkas/${l.berkas_id}`" target="_blank">Berkas</a>
                            <button v-if="l.jenis === 'EVALUASI'" type="button" class="btn-teks ml-3 text-sm" @click="detail = l">Isian</button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <Kosong v-if="!laporan.data.length" />
        </div>
        <Pagination :data="laporan" />
    </section>

    <Modal v-if="detail" :judul="`Laporan evaluasi · ${detail.tawna}`" lebar="max-w-2xl" @tutup="detail = null">
        <dl class="space-y-3 text-sm">
            <template v-for="(label, k) in BAGIAN" :key="k">
                <div v-if="detail.ringkasan[k]"><dt class="font-semibold">{{ label }}</dt><dd class="whitespace-pre-line text-slate-700">{{ detail.ringkasan[k] }}</dd></div>
            </template>
        </dl>
    </Modal>
</template>
