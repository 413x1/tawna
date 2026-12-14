<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import Langkah from '../../Components/Langkah.vue';
import Field from '../../Components/Field.vue';
import { tanggal } from '../../lib/format';

const props = defineProps({ penugasan: Array, varian: Object, pilih: Number, jalur: String });
const page = usePage();
const form = useForm({ penugasan_id: props.pilih ?? '', jenis: '', sudah_keluar_indonesia: false });
const cari = ref('');

const daftar = computed(() => {
    const q = cari.value.toLowerCase();
    return props.penugasan.filter((p) => !q || p.label.toLowerCase().includes(q));
});
const p = computed(() => props.penugasan.find((x) => x.id === Number(form.penugasan_id)));

const JENIS = [
    { value: 'BARU', label: 'Baru (A)', ket: 'Penugasan pertama TAWNA', status: ['DRAF'] },
    { value: 'PERPANJANGAN', label: 'Perpanjangan (B)', ket: 'Masa tugas berikutnya, perlu laporan evaluasi', status: ['AKTIF'] },
    { value: 'EPO', label: 'EPO (C)', ket: 'Pengakhiran penugasan dan izin tinggal', status: ['AKTIF', 'BERAKHIR'] },
];
const alasanTidakBisa = (j) => {
    if (!p.value) return 'Pilih penugasan dulu';
    if (!j.status.includes(p.value.status)) return `Tidak untuk penugasan berstatus ${p.value.status.toLowerCase()}`;
    if (j.value === 'PERPANJANGAN' && !p.value.ada_evaluasi_lanjut) return 'Belum ada laporan evaluasi dengan rekomendasi lanjut';
    return null;
};
const v = computed(() => (p.value && form.jenis ? props.varian[p.value.varian[form.jenis]] : null));
const jumlahWajib = computed(() => v.value?.dokumen.filter((d) => d.status === 'WAJIB').length ?? 0);
const pasporKurang = computed(() => p.value && p.value.paspor_berlaku_sampai < p.value.tgl_selesai);
const simpan = () => form.post('/permohonan');
</script>

<template>
    <Head title="Buat permohonan" />
    <Link href="/permohonan" class="text-sm font-semibold no-underline">← Kembali ke permohonan</Link>
    <div class="mt-2 mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1>Buat permohonan</h1>
            <p class="mt-1 text-slate-600">Draf baru · {{ page.props.auth.user.uraian }}</p>
        </div>
        <button class="btn btn-primer" :disabled="!v || form.processing" @click="simpan">Simpan draf dan lanjut unggah dokumen</button>
    </div>

    <Langkah :aktif="form.jenis ? 2 : 1" />

    <section class="kartu kartu-isi mb-6">
        <h2 class="mb-4">Pengaju dan penugasan</h2>
        <div v-if="jalur === 'UNOR'" class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <strong>Diajukan oleh Unit Organisasi.</strong> Setelah dikirim, permohonan langsung masuk verifikasi Biro PAKLN tanpa tahap persetujuan Unor.
            Unit Kerja penugasan ditetapkan pada data penugasan di Register TAWNA.
        </div>
        <div v-else class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Diajukan oleh Unit Kerja. Setelah dikirim, permohonan menunggu persetujuan Unit Organisasi lalu verifikasi Biro PAKLN.
        </div>

        <Field label="Cari penugasan TAWNA" wajib :error="form.errors.penugasan_id" bantuan="Ketik nama TAWNA. Penugasan yang masih punya permohonan berjalan tidak ditampilkan." id="cari">
            <div class="flex gap-3">
                <input id="cari" v-model="cari" class="input" placeholder="Nama TAWNA atau kode penugasan" />
                <Link href="/tawna/baru" class="btn whitespace-nowrap">+ TAWNA baru</Link>
            </div>
            <select v-model="form.penugasan_id" class="input mt-2" size="5" aria-label="Penugasan" @change="form.jenis = ''">
                <option v-for="x in daftar" :key="x.id" :value="x.id">{{ x.label }} · {{ x.status }}</option>
            </select>
        </Field>
        <p v-if="!penugasan.length" class="mt-3 text-sm text-amber-700">Belum ada penugasan yang dapat diajukan. Tambah TAWNA dan catat penugasannya di Register TAWNA.</p>

        <dl v-if="p" class="mt-5 grid gap-4 rounded-lg border border-slate-200 p-4 text-sm sm:grid-cols-3">
            <div><dt class="text-slate-500">Nama lengkap</dt><dd class="font-semibold">{{ p.tawna }}</dd></div>
            <div><dt class="text-slate-500">Kewarganegaraan</dt><dd>{{ p.negara }}</dd></div>
            <div><dt class="text-slate-500">Jenis paspor</dt><dd>{{ p.jenis_paspor === 'DINAS' ? 'Dinas' : 'Umum' }} · berlaku s.d. {{ tanggal(p.paspor_berlaku_sampai) }}</dd></div>
            <div><dt class="text-slate-500">Unit Kerja</dt><dd>{{ p.unit_kerja }}</dd></div>
            <div><dt class="text-slate-500">Kerja sama</dt><dd>{{ p.kerja_sama }} · {{ p.mitra }}</dd></div>
            <div><dt class="text-slate-500">Penugasan</dt><dd>{{ p.kode }} · s.d. {{ tanggal(p.tgl_selesai) }} · {{ p.status }}</dd></div>
            <p v-if="pasporKurang" class="text-amber-700 sm:col-span-3">Paspor berakhir sebelum tanggal selesai penugasan. Perbarui data paspor bila sudah diperpanjang.</p>
        </dl>
    </section>

    <section class="kartu kartu-isi">
        <h2 class="mb-4">Jenis permohonan</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <label v-for="j in JENIS" :key="j.value" class="flex cursor-pointer gap-3 rounded-lg border p-4"
                :class="[form.jenis === j.value ? 'border-primer ring-1 ring-primer' : 'border-slate-300', alasanTidakBisa(j) ? 'cursor-not-allowed opacity-50' : '']">
                <input v-model="form.jenis" type="radio" :value="j.value" :disabled="!!alasanTidakBisa(j)" class="mt-1" />
                <span>
                    <span class="block font-semibold">{{ j.label }}</span>
                    <span class="block text-xs text-slate-500">{{ alasanTidakBisa(j) ?? j.ket }}</span>
                </span>
            </label>
        </div>
        <p v-if="form.errors.jenis" class="galat">{{ form.errors.jenis }}</p>

        <label v-if="form.jenis === 'EPO'" class="mt-4 flex items-center gap-2 text-sm">
            <input v-model="form.sudah_keluar_indonesia" type="checkbox" /> TAWNA sudah keluar Indonesia (boarding pass dan stempel imigrasi menjadi wajib)
        </label>

        <div v-if="v" class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="text-xs text-slate-500">Varian ditentukan sistem dari skema kerja sama dan jenis paspor</div>
                    <div class="text-lg font-bold">{{ v.kode }} {{ v.nama }}</div>
                </div>
                <div class="flex flex-wrap gap-5 text-sm text-slate-700">
                    <span><strong>{{ v.dokumen.length }}</strong> dokumen ({{ jumlahWajib }} wajib)</span>
                    <span>SLA <strong>{{ v.sla_hk }} hari kerja</strong></span>
                </div>
            </div>
            <div class="mt-3 text-sm text-slate-700">Tahap K/L: {{ v.tahap.join(' → ') }}</div>
            <details class="mt-3 text-sm">
                <summary class="cursor-pointer text-primer">Lihat daftar dokumen</summary>
                <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                    <li v-for="d in v.dokumen" :key="d.kode"><span class="badge mr-2" :class="d.status === 'WAJIB' ? 'badge-merah' : 'badge-abu'">{{ d.status === 'WAJIB' ? 'Wajib' : 'Opsional' }}</span>{{ d.nama }}</li>
                </ul>
            </details>
        </div>
    </section>
</template>
