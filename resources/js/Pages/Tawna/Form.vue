<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';

const props = defineProps({ tawna: Object, opsi: Object });
const form = useForm({
    nama_lengkap: '', jenis_kelamin: '', tempat_lahir: '', tgl_lahir: '', kewarganegaraan: '', no_paspor: '', jenis_paspor: 'DINAS',
    paspor_berlaku_sampai: '', pendidikan_terakhir: '', keahlian: '', email: '', telepon: '', ...(props.tawna ?? {}),
});
const simpan = () => (props.tawna ? form.put(`/tawna/${props.tawna.id}`) : form.post('/tawna'));
</script>

<template>
    <Head :title="tawna ? 'Ubah TAWNA' : 'TAWNA baru'" />
    <Link :href="tawna ? `/tawna/${tawna.id}` : '/tawna'" class="text-sm font-semibold no-underline">← Kembali</Link>
    <h1 class="mt-2 mb-6">{{ tawna ? 'Ubah data TAWNA' : 'TAWNA baru' }}</h1>

    <form class="kartu kartu-isi grid max-w-4xl gap-4 sm:grid-cols-2" @submit.prevent="simpan">
        <Field label="Nama lengkap (sesuai paspor)" wajib :error="form.errors.nama_lengkap" id="nama" class="sm:col-span-2">
            <input id="nama" v-model="form.nama_lengkap" class="input" required />
        </Field>
        <Field label="Kewarganegaraan" wajib :error="form.errors.kewarganegaraan" id="negara">
            <select id="negara" v-model="form.kewarganegaraan" class="input" required>
                <option value="" disabled>Pilih negara</option>
                <option v-for="n in opsi.negara" :key="n.value" :value="n.value">{{ n.label }}</option>
            </select>
        </Field>
        <Field label="Jenis kelamin" :error="form.errors.jenis_kelamin" id="jk">
            <select id="jk" v-model="form.jenis_kelamin" class="input"><option value="">—</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
        </Field>
        <Field label="Tempat lahir" :error="form.errors.tempat_lahir" id="tempat"><input id="tempat" v-model="form.tempat_lahir" class="input" /></Field>
        <Field label="Tanggal lahir" wajib :error="form.errors.tgl_lahir" id="lahir"><input id="lahir" v-model="form.tgl_lahir" type="date" class="input" required /></Field>

        <Field label="Nomor paspor" wajib :error="form.errors.no_paspor" id="paspor" bantuan="Disimpan terenkripsi. Duplikasi dicek dari nomor paspor + kewarganegaraan.">
            <input id="paspor" v-model="form.no_paspor" class="input uppercase" required autocomplete="off" />
        </Field>
        <Field label="Jenis paspor" wajib :error="form.errors.jenis_paspor" id="jenis">
            <select id="jenis" v-model="form.jenis_paspor" class="input"><option value="DINAS">Dinas</option><option value="UMUM">Umum</option></select>
        </Field>
        <Field label="Paspor berlaku sampai" wajib :error="form.errors.paspor_berlaku_sampai" id="berlaku">
            <input id="berlaku" v-model="form.paspor_berlaku_sampai" type="date" class="input" required />
        </Field>
        <Field label="Pendidikan terakhir" :error="form.errors.pendidikan_terakhir" id="pend"><input id="pend" v-model="form.pendidikan_terakhir" class="input" /></Field>
        <Field label="Keahlian" :error="form.errors.keahlian" id="ahli" class="sm:col-span-2"><input id="ahli" v-model="form.keahlian" class="input" /></Field>
        <Field label="Surel" :error="form.errors.email" id="email"><input id="email" v-model="form.email" type="email" class="input" /></Field>
        <Field label="Telepon" :error="form.errors.telepon" id="telp"><input id="telp" v-model="form.telepon" class="input" /></Field>

        <div class="flex justify-end gap-3 sm:col-span-2">
            <Link :href="tawna ? `/tawna/${tawna.id}` : '/tawna'" class="btn">Batal</Link>
            <button class="btn btn-primer" :disabled="form.processing">Simpan</button>
        </div>
    </form>
</template>
