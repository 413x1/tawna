<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import PilihBerkas from '../../Components/PilihBerkas.vue';

const props = defineProps({ penugasan: Array, pilih: Number, jenis: String });
const form = useForm({
    penugasan_id: props.pilih ?? '', jenis: props.jenis ?? 'EVALUASI', periode_mulai: '', periode_selesai: '', tgl_pengesahan: '',
    ringkasan_tugas: '', capaian: '', perkembangan_proyek: '', alih_pengetahuan: '', saran: '', rekomendasi: '', justifikasi_perpanjangan: '', berkas: null,
});
const p = computed(() => props.penugasan.find((x) => x.value === Number(form.penugasan_id)));
watch(p, (v) => { if (v && !form.periode_mulai) { form.periode_mulai = v.tgl_mulai; form.periode_selesai = v.tgl_selesai; } }, { immediate: true });
const evaluasi = computed(() => form.jenis === 'EVALUASI');
const simpan = () => form.post('/laporan', { forceFormData: true });
</script>

<template>
    <Head title="Unggah laporan" />
    <Link href="/laporan" class="text-sm font-semibold no-underline">← Laporan tahunan</Link>
    <h1 class="mt-2 mb-6">Unggah laporan tahunan</h1>

    <form class="kartu kartu-isi max-w-4xl space-y-5" @submit.prevent="simpan">
        <div class="grid gap-4 sm:grid-cols-2">
            <Field label="Penugasan TAWNA" wajib :error="form.errors.penugasan_id" id="penugasan">
                <select id="penugasan" v-model="form.penugasan_id" class="input" required>
                    <option value="" disabled>Pilih</option>
                    <option v-for="x in penugasan" :key="x.value" :value="x.value">{{ x.label }}</option>
                </select>
            </Field>
            <Field label="Jenis laporan" wajib :error="form.errors.jenis" id="jenis">
                <select id="jenis" v-model="form.jenis" class="input">
                    <option value="EVALUASI">Laporan evaluasi Unit Kerja (format SE F.3)</option>
                    <option value="PERKEMBANGAN">Laporan perkembangan TAWNA</option>
                </select>
            </Field>
            <Field label="Periode mulai" wajib :error="form.errors.periode_mulai" id="pm"><input id="pm" v-model="form.periode_mulai" type="date" class="input" required /></Field>
            <Field label="Periode selesai" wajib :error="form.errors.periode_selesai" id="ps"><input id="ps" v-model="form.periode_selesai" type="date" class="input" required /></Field>
            <Field label="Tanggal pengesahan pimpinan Unit Kerja" wajib :error="form.errors.tgl_pengesahan" id="sah"><input id="sah" v-model="form.tgl_pengesahan" type="date" class="input" required /></Field>
        </div>

        <template v-if="evaluasi">
            <h2 class="border-t border-slate-200 pt-5">Isi laporan evaluasi</h2>
            <Field label="Rincian tugas dan rencana kerja" wajib :error="form.errors.ringkasan_tugas" id="tugas"><textarea id="tugas" v-model="form.ringkasan_tugas" rows="3" class="input" /></Field>
            <Field label="Capaian" wajib :error="form.errors.capaian" id="capaian"><textarea id="capaian" v-model="form.capaian" rows="3" class="input" /></Field>
            <Field label="Perkembangan proyek dan hasil kerja sama" wajib :error="form.errors.perkembangan_proyek" id="proyek"><textarea id="proyek" v-model="form.perkembangan_proyek" rows="3" class="input" /></Field>
            <Field label="Alih pengetahuan dan teknologi" wajib :error="form.errors.alih_pengetahuan" id="alih"><textarea id="alih" v-model="form.alih_pengetahuan" rows="3" class="input" /></Field>
            <Field label="Saran dan rekomendasi" :error="form.errors.saran" id="saran"><textarea id="saran" v-model="form.saran" rows="2" class="input" /></Field>
            <Field label="Rekomendasi" wajib :error="form.errors.rekomendasi" id="rek">
                <div class="flex gap-6 text-sm">
                    <label class="flex items-center gap-2"><input v-model="form.rekomendasi" type="radio" value="LANJUT" /> Perpanjang penugasan</label>
                    <label class="flex items-center gap-2"><input v-model="form.rekomendasi" type="radio" value="AKHIRI" /> Akhiri (EPO)</label>
                </div>
            </Field>
            <Field v-if="form.rekomendasi === 'LANJUT'" label="Justifikasi perpanjangan" wajib :error="form.errors.justifikasi_perpanjangan" id="just"
                bantuan="Wajib untuk mengajukan Perpanjangan (BR-06).">
                <textarea id="just" v-model="form.justifikasi_perpanjangan" rows="3" class="input" />
            </Field>
        </template>

        <Field label="Berkas laporan bertanda tangan" wajib :error="form.errors.berkas" id="berkas">
            <PilihBerkas id="berkas" v-model="form.berkas" />
        </Field>

        <div class="flex justify-end gap-3">
            <Link href="/laporan" class="btn">Batal</Link>
            <button class="btn btn-primer" :disabled="form.processing">Simpan laporan</button>
        </div>
    </form>
</template>
