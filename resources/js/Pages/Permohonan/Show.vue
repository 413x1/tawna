<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import StatusBadge from '../../Components/StatusBadge.vue';
import BerkasLink from '../../Components/BerkasLink.vue';
import Modal from '../../Components/Modal.vue';
import Field from '../../Components/Field.vue';
import Langkah from '../../Components/Langkah.vue';
import PilihBerkas from '../../Components/PilihBerkas.vue';
import { tanggal, waktu, ukuran, LABEL_IZIN } from '../../lib/format';

const props = defineProps({
    permohonan: Object, penugasan: Object, dokumen: Array, tahap: Array, riwayat: Array, aksi: Array, boleh: Object,
});
const p = computed(() => props.permohonan);

// ---------- Kelengkapan dokumen (KF-03.03, KF-03.04) ----------
const wajib = computed(() => props.dokumen.filter((d) => d.sifat === 'WAJIB'));
const wajibTerunggah = computed(() => wajib.value.filter((d) => d.berkas).length);
const opsionalTerunggah = computed(() => props.dokumen.filter((d) => d.sifat === 'OPSIONAL' && d.berkas).length);
const wajibSesuai = computed(() => wajib.value.filter((d) => d.verifikasi === 'SESUAI').length);
const persen = computed(() => (wajib.value.length ? Math.round((wajibTerunggah.value / wajib.value.length) * 100) : 100));
const draf = computed(() => props.boleh.unggah);

const unggah = ref({});
function pilihBerkas(dok, e) {
    const file = e.target.files[0];
    e.target.value = '';
    if (!file) return;
    unggah.value[dok.id] = true;
    router.post(`/permohonan/${p.value.id}/dokumen/${dok.id}`, { berkas: file }, {
        forceFormData: true, preserveScroll: true,
        onFinish: () => (unggah.value[dok.id] = false),
    });
}
const ubahKeluar = (e) => router.put(`/permohonan/${p.value.id}/keluar`, { sudah_keluar_indonesia: e.target.checked }, { preserveScroll: true });

// ---------- Verifikasi Biro (KF-05.03) ----------
const verifikasi = ref(null);
const formVerif = useForm({ hasil: 'PERLU_PERBAIKAN', catatan: '' });
function tandaiSesuai(dok) {
    router.put(`/permohonan/${p.value.id}/dokumen/${dok.id}/verifikasi`, { hasil: 'SESUAI' }, { preserveScroll: true });
}
function bukaPerbaikan(dok) {
    verifikasi.value = dok;
    formVerif.reset();
    formVerif.catatan = dok.catatan ?? '';
}
const simpanPerbaikan = () => formVerif.put(`/permohonan/${p.value.id}/dokumen/${verifikasi.value.id}/verifikasi`, {
    preserveScroll: true, onSuccess: () => (verifikasi.value = null),
});

// ---------- Aksi alur kerja (T1..T14) ----------
const aksiDipilih = ref(null);
const formAksi = useForm({ aksi: '', catatan: '' });
function bukaAksi(a) {
    aksiDipilih.value = a;
    formAksi.reset();
    formAksi.clearErrors();
    formAksi.aksi = a.aksi;
}
const jalankan = () => formAksi.post(`/permohonan/${p.value.id}/transisi`, { preserveScroll: true, onSuccess: () => (aksiDipilih.value = null) });
const URAIAN_AKSI = {
    T1: 'Permohonan dikirim ke Unit Organisasi untuk disetujui. Nomor permohonan terbit.',
    T14: 'Permohonan langsung masuk verifikasi Biro PAKLN. Nomor permohonan terbit; Unit Kerja yang ditugaskan diberi tahu.',
    T2: 'Draf dibatalkan dan tidak dapat dilanjutkan.',
    T3: 'Permohonan diteruskan ke Biro PAKLN untuk verifikasi kelengkapan.',
    T4: 'Permohonan dikembalikan ke Unit Kerja. Tulis apa yang perlu diperbaiki.',
    T5: 'Permohonan dikirim ulang ke Unit Organisasi.',
    T6: 'Permohonan dibatalkan.',
    T7: 'Tanggal hari ini menjadi titik awal SLA dan tahap K/L dibuat sesuai varian.',
    T8: 'Permohonan dikembalikan ke pengaju dengan daftar dokumen yang perlu perbaikan.',
    T9: 'Permohonan dikirim ulang langsung ke verifikasi Biro PAKLN.',
    T10: 'Permohonan dibatalkan.',
    T11: 'Permohonan ditolak. Tulis alasannya.',
    T12: 'Permohonan ditutup. Izin masuk register penugasan dan status penugasan diperbarui.',
    T13: 'Permohonan ditolak karena salah satu tahap ditolak K/L. Tulis alasannya.',
};
const gayaAksi = (a) => (['batalkan', 'tolak'].includes(a.aksi) ? 'btn' : ['kembalikan'].includes(a.aksi) ? 'btn' : 'btn btn-primer');

// ---------- Tahap K/L (KF-06.02, KF-06.03) ----------
const tahapAktif = computed(() => props.tahap.find((t) => t.status !== 'TERBIT'));
const tahapDipilih = ref(null);
const formTahap = useForm({ status: 'DIAJUKAN', tgl_ajuan: '', no_registrasi: '', tgl_terbit: '', no_dokumen: '', berlaku_mulai: '', berlaku_sampai: '', catatan: '', berkas: null });
function bukaTahap(t) {
    tahapDipilih.value = t;
    formTahap.clearErrors();
    Object.assign(formTahap, {
        status: t.status === 'BELUM_DIMULAI' ? 'DIAJUKAN' : t.status === 'DIAJUKAN' ? 'TERBIT' : t.status,
        tgl_ajuan: t.tgl_ajuan ?? '', no_registrasi: t.no_registrasi ?? '', tgl_terbit: t.tgl_terbit ?? '', no_dokumen: t.no_dokumen ?? '',
        berlaku_mulai: t.berlaku_mulai ?? '', berlaku_sampai: t.berlaku_sampai ?? '', catatan: t.catatan ?? '', berkas: null,
    });
}
const simpanTahap = () => formTahap.post(`/permohonan/${p.value.id}/tahap/${tahapDipilih.value.id}`, {
    forceFormData: true, preserveScroll: true, onSuccess: () => (tahapDipilih.value = null),
});
const bisaCatat = (t) => props.boleh.catat_tahap && (t.urutan === 1 || props.tahap[t.urutan - 2]?.status === 'TERBIT');

// ---------- Tampilan ----------
const SLA = computed(() => p.value.sla);
const kartuSla = computed(() => {
    const s = SLA.value;
    if (!s?.mulai) return { judul: 'Belum mulai', sub: `SLA ${p.value.varian.sla_hk} HK dihitung sejak dinyatakan lengkap`, nada: 'netral' };
    if (s.indikator === 'TERLAMBAT') return { judul: `Terlambat ${-s.sisa} HK`, sub: `${s.terpakai} dari ${s.sla_hk} hari kerja terpakai`, nada: 'merah' };
    if (s.selesai) return { judul: `Selesai dalam ${s.terpakai} HK`, sub: `dari batas ${s.sla_hk} hari kerja`, nada: 'hijau' };
    return { judul: `Sisa ${s.sisa} HK`, sub: `${s.terpakai} dari ${s.sla_hk} hari kerja terpakai · batas ${tanggal(s.batas)}`, nada: s.indikator === 'MENDEKATI' ? 'kuning' : 'netral' };
});
const catatanTerakhir = computed(() => {
    if (!['DIKEMBALIKAN_UNOR', 'DIKEMBALIKAN_BIRO', 'DITOLAK'].includes(p.value.status)) return null;
    return [...props.riwayat].reverse().find((r) => r.catatan);
});
const WARNA_RIWAYAT = { DIKEMBALIKAN_UNOR: 'bg-orange-600', DIKEMBALIKAN_BIRO: 'bg-orange-600', DITOLAK: 'bg-red-600', DIBATALKAN: 'bg-slate-400', DIPROSES_KL: 'bg-primer' };
const langkahDraf = computed(() => (wajibTerunggah.value === wajib.value.length ? 4 : 3));
const alurSetelah = computed(() => (p.value.jalur === 'UNOR'
    ? ['Verifikasi kelengkapan Biro PAKLN']
    : ['Persetujuan Unit Organisasi', 'Verifikasi kelengkapan Biro PAKLN']));
</script>

<template>
    <Head :title="p.nomor" />
    <Link href="/permohonan" class="text-sm font-semibold no-underline">← Kembali ke permohonan</Link>
    <div class="mt-2 mb-4">
        <h1>{{ p.nomor }} · {{ penugasan.tawna }}</h1>
        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600">
            <StatusBadge :status="p.status" :label="p.status_label"
                :tahap="p.status === 'DIPROSES_KL' && tahap.length ? { aktif: tahapAktif?.urutan ?? tahap.length, total: tahap.length } : null" />
            <span>{{ p.varian.kode }} {{ p.jenis_label }} · {{ p.varian.skema }} · {{ penugasan.unor }} · jalur pengajuan: {{ p.jalur === 'UNOR' ? 'Unit Organisasi' : 'Unit Kerja' }}</span>
        </div>
    </div>

    <div v-if="aksi.length" class="mb-6 flex flex-wrap gap-3">
        <button v-for="a in aksi" :key="a.kode" type="button" :class="gayaAksi(a)"
            :disabled="(a.aksi === 'kirim' && wajibTerunggah < wajib.length) || (a.aksi === 'lengkap' && wajibSesuai < wajib.length)"
            :title="a.aksi === 'kirim' && wajibTerunggah < wajib.length ? 'Lengkapi dulu dokumen wajib' : ''" @click="bukaAksi(a)">
            {{ a.label }}
        </button>
    </div>

    <div v-if="catatanTerakhir" class="mb-6 rounded-lg border px-4 py-3 text-sm"
        :class="p.status === 'DITOLAK' ? 'border-red-200 bg-red-50 text-red-900' : 'border-amber-200 bg-amber-50 text-amber-900'">
        <strong>{{ catatanTerakhir.ke }}</strong> oleh {{ catatanTerakhir.oleh }} · {{ waktu(catatanTerakhir.waktu) }}<br />{{ catatanTerakhir.catatan }}
    </div>

    <Langkah v-if="draf" :aktif="langkahDraf" />

    <div v-else class="mb-6 grid gap-4 md:grid-cols-3">
        <div class="kartu kartu-isi" :class="{ 'border-red-300': kartuSla.nada === 'merah', 'border-amber-300': kartuSla.nada === 'kuning' }">
            <div class="text-sm font-medium" :class="kartuSla.nada === 'merah' ? 'text-red-700' : 'text-slate-600'">Status SLA</div>
            <div class="mt-1 text-2xl font-bold" :class="{ 'text-red-700': kartuSla.nada === 'merah', 'text-amber-700': kartuSla.nada === 'kuning', 'text-emerald-700': kartuSla.nada === 'hijau' }">{{ kartuSla.judul }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ kartuSla.sub }}</div>
        </div>
        <div class="kartu kartu-isi">
            <div class="text-sm font-medium text-slate-600">Dokumen lengkap sejak</div>
            <div class="mt-1 text-2xl font-bold">{{ p.tgl_lengkap ? tanggal(p.tgl_lengkap) : '—' }}</div>
            <div class="mt-1 text-xs text-slate-500">titik mulai hitung SLA</div>
        </div>
        <div class="kartu kartu-isi">
            <div class="text-sm font-medium text-slate-600">Penanggung jawab Biro</div>
            <div class="mt-1 text-2xl font-bold">{{ p.penanggung_jawab ?? '—' }}</div>
            <div class="mt-1 text-xs text-slate-500">Operator Biro PAKLN</div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="min-w-0 space-y-6">
            <!-- Tahap K/L -->
            <section v-if="tahap.length" class="kartu overflow-hidden">
                <div class="kartu-judul"><h2>Tahap K/L</h2></div>
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Tahap</th><th>Instansi</th><th>No. registrasi / hasil</th><th>Periode</th><th>Durasi</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <tr v-for="t in tahap" :key="t.id">
                                <td class="font-semibold">{{ t.urutan }}. {{ t.nama }}</td>
                                <td>{{ t.instansi }}</td>
                                <td>
                                    <div v-if="t.no_registrasi" class="text-xs text-slate-500">Reg. {{ t.no_registrasi }}</div>
                                    <div>{{ t.no_dokumen ?? '—' }}</div>
                                    <BerkasLink v-if="t.berkas" :berkas="t.berkas" teks="Berkas hasil" />
                                </td>
                                <td class="text-sm">
                                    <template v-if="t.tgl_ajuan">{{ tanggal(t.tgl_ajuan) }} – {{ t.tgl_terbit ? tanggal(t.tgl_terbit) : 'berjalan' }}</template>
                                    <template v-else>—</template>
                                    <div v-if="t.berlaku_sampai" class="text-xs text-slate-500">berlaku s.d. {{ tanggal(t.berlaku_sampai) }}</div>
                                </td>
                                <td>{{ t.durasi_hk != null ? `${t.durasi_hk} HK` : '—' }}</td>
                                <td><StatusBadge :status="t.status" /></td>
                                <td><button v-if="bisaCatat(t)" type="button" class="btn-teks text-sm" @click="bukaTahap(t)">Catat</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Dokumen -->
            <section class="kartu overflow-hidden">
                <div class="kartu-judul">
                    <div>
                        <h2>{{ draf ? 'Dokumen kelengkapan' : 'Hasil verifikasi dokumen' }}</h2>
                        <p v-if="draf" class="mt-1 text-sm text-slate-600">Daftar dibentuk otomatis dari matriks syarat varian <strong>{{ p.varian.kode }} {{ p.varian.nama }}</strong>. Format PDF, JPG, atau PNG, maksimal {{ ukuran($page.props.app.maks_unggah_kb * 1024) }} per berkas.</p>
                    </div>
                    <span v-if="!draf" class="text-sm whitespace-nowrap text-slate-600">{{ wajibSesuai }}/{{ wajib.length }} wajib sesuai · {{ opsionalTerunggah }} opsional</span>
                </div>
                <div v-if="p.jenis === 'EPO' && draf" class="border-b border-slate-200 px-5 py-3 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" :checked="p.sudah_keluar_indonesia" @change="ubahKeluar" /> TAWNA sudah keluar Indonesia (boarding pass dan stempel imigrasi wajib)</label>
                </div>
                <div class="overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Dokumen</th><th>Sifat</th><th>Berkas</th><th>{{ draf ? 'Aksi' : 'Hasil' }}</th></tr></thead>
                        <tbody>
                            <tr v-for="d in dokumen" :key="d.id">
                                <td>
                                    <div class="font-medium">{{ d.nama }}</div>
                                    <div v-if="d.keterangan" class="text-xs text-slate-500">{{ d.keterangan }}</div>
                                    <div v-if="d.verifikasi === 'PERLU_PERBAIKAN' && d.catatan" class="mt-1 text-xs font-medium text-amber-800">Perlu perbaikan: {{ d.catatan }}</div>
                                </td>
                                <td><StatusBadge :status="d.sifat" /></td>
                                <td>
                                    <div v-if="d.berkas"><span class="font-medium text-emerald-700">Terunggah</span><br /><BerkasLink :berkas="d.berkas" /></div>
                                    <span v-else-if="d.sifat === 'WAJIB'" class="font-medium text-red-700">Belum diunggah</span>
                                    <span v-else class="text-slate-500">Tidak diunggah</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <template v-if="draf">
                                        <label class="btn btn-kecil cursor-pointer" :class="{ 'opacity-50': unggah[d.id] }">
                                            {{ unggah[d.id] ? 'Mengunggah…' : d.berkas ? 'Ganti' : 'Unggah' }}
                                            <input type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png" :disabled="unggah[d.id]" @change="pilihBerkas(d, $event)" />
                                        </label>
                                        <StatusBadge v-if="d.verifikasi !== 'BELUM'" :status="d.verifikasi" class="ml-2" />
                                    </template>
                                    <template v-else-if="boleh.verifikasi && d.berkas">
                                        <div class="flex items-center gap-2">
                                            <button type="button" class="btn btn-kecil" :class="d.verifikasi === 'SESUAI' ? '!border-emerald-600 !bg-emerald-50 !text-emerald-800' : ''" @click="tandaiSesuai(d)">Sesuai</button>
                                            <button type="button" class="btn btn-kecil" :class="d.verifikasi === 'PERLU_PERBAIKAN' ? '!border-amber-500 !bg-amber-50 !text-amber-800' : ''" @click="bukaPerbaikan(d)">Perlu perbaikan</button>
                                        </div>
                                    </template>
                                    <StatusBadge v-else-if="d.berkas" :status="d.verifikasi" :label="d.verifikasi === 'SESUAI' && d.berkas.versi > 1 ? `Sesuai, versi ${d.berkas.versi}` : null" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="draf" class="border-t border-slate-200 px-5 py-4 text-sm">
                    <p v-if="wajibTerunggah < wajib.length" class="font-medium text-red-700">{{ wajib.length - wajibTerunggah }} dokumen wajib belum diunggah. Tombol kirim aktif setelah semua dokumen wajib lengkap.</p>
                    <p v-else class="font-medium text-emerald-700">Semua dokumen wajib sudah diunggah. Tinjau lalu tekan tombol kirim di atas.</p>
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section v-if="draf" class="kartu kartu-isi">
                <h2 class="mb-3">Kelengkapan</h2>
                <div class="text-sm"><strong>{{ wajibTerunggah }} dari {{ wajib.length }}</strong> dokumen wajib</div>
                <div class="mt-2 h-2 rounded-full bg-slate-200"><div class="h-2 rounded-full bg-primer" :style="{ width: persen + '%' }" /></div>
                <div class="mt-2 text-xs text-slate-500">{{ opsionalTerunggah }} dokumen opsional terunggah</div>
            </section>
            <section v-if="draf" class="rounded-xl border border-blue-200 bg-blue-50 p-5 text-sm text-blue-900">
                <h2 class="mb-2 !text-base">Alur setelah dikirim</h2>
                <ol class="list-decimal space-y-1 pl-5">
                    <li v-for="l in alurSetelah" :key="l">{{ l }}</li>
                    <li>{{ p.varian.skema }}: tahap K/L sesuai varian {{ p.varian.kode }}</li>
                </ol>
                <p class="mt-2 text-xs">SLA {{ p.varian.sla_hk }} hari kerja sejak dokumen dinyatakan lengkap.</p>
            </section>

            <section class="kartu kartu-isi">
                <h2 class="mb-3">Ringkasan</h2>
                <dl class="grid grid-cols-[7rem_1fr] gap-y-1.5 text-sm">
                    <dt class="text-slate-500">TAWNA</dt><dd class="font-semibold"><Link :href="`/tawna/${penugasan.tawna_id}`">{{ penugasan.tawna }}</Link></dd>
                    <dt class="text-slate-500">Negara</dt><dd>{{ penugasan.negara }}</dd>
                    <dt class="text-slate-500">Paspor</dt><dd>{{ penugasan.jenis_paspor === 'DINAS' ? 'Dinas' : 'Umum' }} · {{ penugasan.paspor }}</dd>
                    <dt class="text-slate-500">Skema</dt><dd>{{ p.varian.skema }}</dd>
                    <dt class="text-slate-500">Jenis</dt><dd>{{ p.jenis_label }}</dd>
                    <dt class="text-slate-500">Unit Kerja</dt><dd>{{ penugasan.unit_kerja }}</dd>
                    <dt class="text-slate-500">Jabatan</dt><dd>{{ penugasan.jabatan }}</dd>
                    <dt class="text-slate-500">Masa tugas</dt><dd>{{ tanggal(penugasan.tgl_mulai) }} – {{ tanggal(penugasan.tgl_selesai) }}</dd>
                    <dt class="text-slate-500">Kerja sama</dt><dd>{{ penugasan.kerja_sama }} · {{ penugasan.mitra }}</dd>
                    <dt class="text-slate-500">Pengaju</dt><dd>{{ p.pembuat }}</dd>
                </dl>
            </section>

            <section class="kartu kartu-isi">
                <h2 class="mb-3">Riwayat status</h2>
                <ol class="space-y-3 text-sm">
                    <li class="flex gap-3">
                        <span class="mt-1.5 h-3 w-3 shrink-0 rounded-full bg-emerald-700" />
                        <div><div class="font-semibold">Draf dibuat</div><div class="text-xs text-slate-500">{{ p.pembuat }}</div></div>
                    </li>
                    <li v-for="(r, i) in riwayat" :key="i" class="flex gap-3">
                        <span class="mt-1.5 h-3 w-3 shrink-0 rounded-full" :class="WARNA_RIWAYAT[r.status_ke] ?? 'bg-emerald-700'" />
                        <div>
                            <div class="font-semibold">{{ r.ke }} <span class="text-xs font-normal text-slate-400">{{ r.kode }}</span></div>
                            <div class="text-xs text-slate-500">{{ r.oleh }} · {{ waktu(r.waktu) }}</div>
                            <div v-if="r.catatan" class="mt-0.5 text-xs text-slate-700">“{{ r.catatan }}”</div>
                        </div>
                    </li>
                </ol>
            </section>
        </aside>
    </div>

    <!-- Modal aksi -->
    <Modal v-if="aksiDipilih" :judul="aksiDipilih.label" @tutup="aksiDipilih = null">
        <form class="space-y-4" @submit.prevent="jalankan">
            <p class="text-sm text-slate-700">{{ URAIAN_AKSI[aksiDipilih.kode] }}</p>
            <Field :label="aksiDipilih.catatan_wajib ? 'Catatan / alasan' : 'Catatan (opsional)'" :wajib="aksiDipilih.catatan_wajib" :error="formAksi.errors.catatan || formAksi.errors.aksi" id="catatan-aksi">
                <textarea id="catatan-aksi" v-model="formAksi.catatan" rows="4" class="input" :required="aksiDipilih.catatan_wajib" />
            </Field>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn" @click="aksiDipilih = null">Batal</button>
                <button class="btn" :class="['tolak', 'batalkan'].includes(aksiDipilih.aksi) ? 'btn-bahaya' : 'btn-primer'" :disabled="formAksi.processing">{{ aksiDipilih.label }}</button>
            </div>
        </form>
    </Modal>

    <!-- Modal perlu perbaikan -->
    <Modal v-if="verifikasi" :judul="`Perlu perbaikan · ${verifikasi.nama}`" @tutup="verifikasi = null">
        <form class="space-y-4" @submit.prevent="simpanPerbaikan">
            <Field label="Catatan untuk pengaju" wajib :error="formVerif.errors.catatan || formVerif.errors.hasil" id="catatan-verif">
                <textarea id="catatan-verif" v-model="formVerif.catatan" rows="3" class="input" required />
            </Field>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn" @click="verifikasi = null">Batal</button>
                <button class="btn btn-primer" :disabled="formVerif.processing">Simpan</button>
            </div>
        </form>
    </Modal>

    <!-- Modal catat tahap -->
    <Modal v-if="tahapDipilih" :judul="`Catat hasil tahap ${tahapDipilih.urutan} · ${tahapDipilih.nama}`" lebar="max-w-2xl" @tutup="tahapDipilih = null">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="simpanTahap">
            <Field label="Status" wajib :error="formTahap.errors.status" id="t-status">
                <select id="t-status" v-model="formTahap.status" class="input">
                    <option value="BELUM_DIMULAI">Belum mulai</option>
                    <option value="DIAJUKAN">Diajukan ke {{ tahapDipilih.instansi }}</option>
                    <option value="TERBIT">Terbit</option>
                    <option value="DITOLAK">Ditolak K/L</option>
                </select>
            </Field>
            <Field label="Tanggal ajuan" :wajib="formTahap.status !== 'BELUM_DIMULAI' && formTahap.status !== 'DITOLAK'" :error="formTahap.errors.tgl_ajuan" id="t-ajuan">
                <input id="t-ajuan" v-model="formTahap.tgl_ajuan" type="date" class="input" />
            </Field>
            <Field label="Nomor registrasi di sistem K/L" :error="formTahap.errors.no_registrasi" id="t-reg" bantuan="Misal nomor pendaftaran online Kemensetneg (BR-15)">
                <input id="t-reg" v-model="formTahap.no_registrasi" class="input" />
            </Field>
            <template v-if="formTahap.status === 'TERBIT'">
                <Field label="Nomor dokumen hasil" wajib :error="formTahap.errors.no_dokumen" id="t-nomor">
                    <input id="t-nomor" v-model="formTahap.no_dokumen" class="input" :placeholder="`Nomor ${LABEL_IZIN[tahapDipilih.jenis_izin] ?? ''}`" />
                </Field>
                <Field label="Tanggal terbit" wajib :error="formTahap.errors.tgl_terbit" id="t-terbit">
                    <input id="t-terbit" v-model="formTahap.tgl_terbit" type="date" class="input" />
                </Field>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="Berlaku mulai" :error="formTahap.errors.berlaku_mulai" id="t-mulai"><input id="t-mulai" v-model="formTahap.berlaku_mulai" type="date" class="input" /></Field>
                    <Field label="Berlaku sampai" :error="formTahap.errors.berlaku_sampai" id="t-sampai"><input id="t-sampai" v-model="formTahap.berlaku_sampai" type="date" class="input" /></Field>
                </div>
                <Field label="Berkas hasil" :wajib="!tahapDipilih.berkas" :error="formTahap.errors.berkas" id="t-berkas" class="sm:col-span-2"
                    :bantuan="tahapDipilih.berkas ? 'Kosongkan untuk mempertahankan berkas yang ada' : null">
                    <PilihBerkas id="t-berkas" v-model="formTahap.berkas" />
                </Field>
            </template>
            <Field label="Catatan" :wajib="formTahap.status === 'DITOLAK'" :error="formTahap.errors.catatan" id="t-catatan" class="sm:col-span-2">
                <textarea id="t-catatan" v-model="formTahap.catatan" rows="2" class="input" />
            </Field>
            <div class="flex justify-end gap-3 sm:col-span-2">
                <button type="button" class="btn" @click="tahapDipilih = null">Batal</button>
                <button class="btn btn-primer" :disabled="formTahap.processing">Simpan</button>
            </div>
        </form>
    </Modal>
</template>
