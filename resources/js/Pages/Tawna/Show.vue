<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StatusBadge from '../../Components/StatusBadge.vue';
import Modal from '../../Components/Modal.vue';
import Field from '../../Components/Field.vue';
import { tanggal, LABEL_IZIN } from '../../lib/format';

const props = defineProps({ tawna: Object, penugasan: Array, opsi: Object, boleh: Object });
const page = usePage();
const unor = computed(() => page.props.auth.user.peran === 'VERIFIKATOR_UNOR');

const modal = ref(null); // null | 'baru' | objek penugasan
const form = useForm({ kerja_sama_id: '', unit_kerja_id: '', jabatan: '', lokasi: '', tgl_mulai: '', tgl_selesai: '' });
function buka(p = null) {
    form.clearErrors();
    if (p) {
        Object.assign(form, { kerja_sama_id: p.kerja_sama_id, unit_kerja_id: p.unit_kerja_id,
            jabatan: p.jabatan, lokasi: p.lokasi ?? '', tgl_mulai: p.tgl_mulai, tgl_selesai: p.tgl_selesai });
    } else {
        form.reset();
        if (props.opsi.unit_kerja.length === 1) form.unit_kerja_id = props.opsi.unit_kerja[0].value;
    }
    modal.value = p ?? 'baru';
}
const simpan = () => (modal.value === 'baru'
    ? form.post(`/tawna/${props.tawna.id}/penugasan`, { preserveScroll: true, onSuccess: () => (modal.value = null) })
    : form.put(`/penugasan/${modal.value.id}`, { preserveScroll: true, onSuccess: () => (modal.value = null) }));
const ksPilih = computed(() => props.opsi.kerja_sama.find((k) => k.value === Number(form.kerja_sama_id)));
</script>

<template>
    <Head :title="tawna.nama_lengkap" />
    <Link href="/tawna" class="text-sm font-semibold no-underline">← Register TAWNA</Link>
    <div class="mt-2 mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1>{{ tawna.nama_lengkap }}</h1>
            <p class="mt-1 text-slate-600">{{ tawna.negara }} · Paspor {{ tawna.jenis_paspor === 'DINAS' ? 'dinas' : 'umum' }} {{ tawna.no_paspor }} · berlaku s.d. {{ tanggal(tawna.paspor_berlaku_sampai) }}</p>
        </div>
        <div class="flex gap-3">
            <Link v-if="boleh.ubah" :href="`/tawna/${tawna.id}/ubah`" class="btn">Ubah data</Link>
            <button v-if="boleh.tambah_penugasan" type="button" class="btn btn-primer" @click="buka()">+ Catat penugasan</button>
        </div>
    </div>

    <section class="kartu kartu-isi mb-6">
        <dl class="grid gap-4 text-sm sm:grid-cols-4">
            <div><dt class="text-slate-500">Jenis kelamin</dt><dd>{{ { L: 'Laki-laki', P: 'Perempuan' }[tawna.jenis_kelamin] ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Tempat, tanggal lahir</dt><dd>{{ tawna.tempat_lahir ?? '—' }}, {{ tanggal(tawna.tgl_lahir) }}</dd></div>
            <div><dt class="text-slate-500">Pendidikan / keahlian</dt><dd>{{ tawna.pendidikan_terakhir ?? '—' }} · {{ tawna.keahlian ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Kontak</dt><dd>{{ tawna.email ?? '—' }} · {{ tawna.telepon ?? '—' }}</dd></div>
        </dl>
    </section>

    <h2 class="mb-3">Riwayat penugasan</h2>
    <p v-if="!penugasan.length" class="kartu kartu-isi text-sm text-slate-600">Belum ada penugasan. Catat penugasan untuk dapat membuat permohonan Baru.</p>

    <section v-for="p in penugasan" :key="p.id" class="kartu mb-6 overflow-hidden">
        <div class="kartu-judul flex-wrap">
            <div>
                <div class="flex items-center gap-2"><span class="font-semibold">{{ p.kode }}</span><StatusBadge :status="p.status" /></div>
                <div class="mt-1 text-sm text-slate-600">{{ p.jabatan }} · {{ p.unit_kerja }} ({{ p.unor }}) · {{ tanggal(p.tgl_mulai) }} – {{ tanggal(p.tgl_selesai) }}</div>
                <div class="text-xs text-slate-500">{{ p.kerja_sama }} · {{ p.mitra }} · {{ p.skema }}<template v-if="p.sebelumnya"> · perpanjangan dari {{ p.sebelumnya }}</template></div>
                <div v-if="p.peringatan_paspor && ['DRAF', 'AKTIF'].includes(p.status)" class="mt-1 text-xs font-medium text-amber-700">Paspor berakhir sebelum masa tugas selesai.</div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button v-if="p.bisa_diubah && boleh.buat_permohonan" type="button" class="btn btn-kecil" @click="buka(p)">Ubah</button>
                <Link v-if="boleh.buat_permohonan && ['DRAF', 'AKTIF', 'BERAKHIR'].includes(p.status) && !p.permohonan.some((r) => !['SELESAI', 'DITOLAK', 'DIBATALKAN'].includes(r.status))"
                    :href="`/permohonan/baru?penugasan=${p.id}`" class="btn btn-kecil btn-primer">Buat permohonan</Link>
                <Link v-if="$page.props.auth.user.peran === 'OPERATOR_UK' && ['AKTIF', 'BERAKHIR'].includes(p.status)" :href="`/laporan/baru?penugasan=${p.id}`" class="btn btn-kecil">Unggah laporan</Link>
            </div>
        </div>
        <div class="grid gap-0 lg:grid-cols-3">
            <div class="border-slate-200 p-5 lg:border-r">
                <h3 class="mb-2 text-sm font-semibold">Register izin</h3>
                <ul class="space-y-2 text-sm">
                    <li v-for="i in p.izin" :key="i.id">
                        <div class="font-medium">{{ LABEL_IZIN[i.jenis] ?? i.jenis }}</div>
                        <div class="text-xs text-slate-500">{{ i.nomor }} · terbit {{ tanggal(i.tgl_terbit) }}<template v-if="i.berlaku_sampai"> · s.d. {{ tanggal(i.berlaku_sampai) }}</template>
                            <a v-if="i.berkas_id" :href="`/berkas/${i.berkas_id}`" target="_blank" class="ml-1">berkas</a></div>
                    </li>
                    <li v-if="!p.izin.length" class="text-slate-500">Belum ada izin tercatat.</li>
                </ul>
            </div>
            <div class="border-t border-slate-200 p-5 lg:border-t-0 lg:border-r">
                <h3 class="mb-2 text-sm font-semibold">Permohonan</h3>
                <ul class="space-y-2 text-sm">
                    <li v-for="r in p.permohonan" :key="r.id" class="flex items-center justify-between gap-2">
                        <Link :href="`/permohonan/${r.id}`">{{ r.nomor }} · {{ r.varian }} {{ r.jenis }}</Link>
                        <StatusBadge :status="r.status" :label="r.status_label" />
                    </li>
                    <li v-if="!p.permohonan.length" class="text-slate-500">Belum ada permohonan.</li>
                </ul>
            </div>
            <div class="border-t border-slate-200 p-5 lg:border-t-0">
                <h3 class="mb-2 text-sm font-semibold">Laporan tahunan</h3>
                <ul class="space-y-2 text-sm">
                    <li v-for="l in p.laporan" :key="l.id">
                        <a :href="`/berkas/${l.berkas_id}`" target="_blank">{{ l.jenis === 'EVALUASI' ? 'Evaluasi Unit Kerja' : 'Perkembangan TAWNA' }}</a>
                        <span v-if="l.rekomendasi" class="badge ml-1" :class="l.rekomendasi === 'LANJUT' ? 'badge-hijau' : 'badge-abu'">{{ l.rekomendasi === 'LANJUT' ? 'Lanjut' : 'Akhiri' }}</span>
                        <div class="text-xs text-slate-500">{{ l.periode }}</div>
                    </li>
                    <li v-if="!p.laporan.length" class="text-slate-500">Belum ada laporan.</li>
                </ul>
            </div>
        </div>
    </section>

    <Modal v-if="modal" :judul="modal === 'baru' ? 'Catat penugasan' : `Ubah ${modal.kode}`" lebar="max-w-2xl" @tutup="modal = null">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="simpan">
            <Field label="Kerja sama / mitra" wajib :error="form.errors.kerja_sama_id" id="ks" class="sm:col-span-2"
                :bantuan="ksPilih ? `Skema ${ksPilih.skema}${ksPilih.colombo_plan_jica ? ' · Colombo Plan-JICA' : ''}` : 'Daftar kerja sama dikelola admin di Data master'">
                <select id="ks" v-model="form.kerja_sama_id" class="input" required>
                    <option value="" disabled>Pilih kerja sama</option>
                    <option v-for="k in opsi.kerja_sama" :key="k.value" :value="k.value">{{ k.label }}</option>
                </select>
            </Field>
            <Field :label="unor ? 'Tugaskan ke Unit Kerja' : 'Unit Kerja'" wajib :error="form.errors.unit_kerja_id" id="uk"
                :bantuan="unor ? 'Unit Kerja ini mengelola TAWNA dan laporan tahunannya' : null" class="sm:col-span-2">
                <select id="uk" v-model="form.unit_kerja_id" class="input" :disabled="!unor" required>
                    <option v-for="u in opsi.unit_kerja" :key="u.value" :value="u.value">{{ u.label }}</option>
                </select>
            </Field>
            <Field label="Jabatan (sesuai RPTKA)" wajib :error="form.errors.jabatan" id="jabatan"><input id="jabatan" v-model="form.jabatan" class="input" required /></Field>
            <Field label="Lokasi" :error="form.errors.lokasi" id="lokasi"><input id="lokasi" v-model="form.lokasi" class="input" /></Field>
            <Field label="Tanggal mulai" wajib :error="form.errors.tgl_mulai" id="mulai"><input id="mulai" v-model="form.tgl_mulai" type="date" class="input" required /></Field>
            <Field label="Tanggal selesai" :error="form.errors.tgl_selesai" id="selesai" bantuan="Kosongkan untuk default 1 tahun"><input id="selesai" v-model="form.tgl_selesai" type="date" class="input" /></Field>
            <div class="flex justify-end gap-3 sm:col-span-2">
                <button type="button" class="btn" @click="modal = null">Batal</button>
                <button class="btn btn-primer" :disabled="form.processing">Simpan</button>
            </div>
        </form>
    </Modal>
</template>
