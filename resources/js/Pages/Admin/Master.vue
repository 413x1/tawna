<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { tanggal } from '../../lib/format';
import AdminTab from '../../Components/AdminTab.vue';
import Modal from '../../Components/Modal.vue';
import Field from '../../Components/Field.vue';
import Pagination from '../../Components/Pagination.vue';
import Kosong from '../../Components/Kosong.vue';

const props = defineProps({ entitas: String, judul: String, daftarEntitas: Array, kolom: Array, data: Object, filter: Object });
const q = ref(props.filter.q ?? '');
const cari = () => router.get(`/admin/master/${props.entitas}`, q.value ? { q: q.value } : {}, { preserveState: true });

const kosong = () => Object.fromEntries(props.kolom.map((k) => [k.nama, k.tipe === 'bool' ? true : '']));
const form = useForm(kosong());
const modal = ref(null);
function buka(r = null) {
    form.clearErrors();
    const nilai = kosong();
    if (r) props.kolom.forEach((k) => (nilai[k.nama] = r[k.nama] ?? (k.tipe === 'bool' ? false : '')));
    Object.assign(form, nilai);
    modal.value = r ?? 'baru';
}
const simpan = () => (modal.value === 'baru'
    ? form.post(`/admin/master/${props.entitas}`, { preserveScroll: true, onSuccess: () => (modal.value = null) })
    : form.put(`/admin/master/${props.entitas}/${encodeURIComponent(modal.value._kunci)}`, { preserveScroll: true, onSuccess: () => (modal.value = null) }));
const tampil = (r, k) => {
    if (k.tampil) return r[`_tampil_${k.nama}`] ?? '—';
    if (k.tipe === 'bool') return r[k.nama] ? 'Ya' : 'Tidak';
    if (k.tipe === 'date') return tanggal(r[k.nama]);
    if (k.tipe === 'select') return k.opsi?.find((o) => String(o.value) === String(r[k.nama]))?.label ?? r[k.nama] ?? '—';
    return r[k.nama] ?? '—';
};
</script>

<template>
    <Head :title="judul" />
    <AdminTab />
    <div class="mb-4 flex flex-wrap gap-2">
        <Link v-for="e in daftarEntitas" :key="e.key" :href="`/admin/master/${e.key}`" class="badge no-underline" :class="e.key === entitas ? 'badge-biru' : 'badge-abu'">{{ e.judul }}</Link>
    </div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <h1>{{ judul }}</h1>
        <div class="flex gap-3">
            <form @submit.prevent="cari"><input v-model="q" class="input !w-64" placeholder="Cari" aria-label="Cari" /></form>
            <button type="button" class="btn btn-primer" @click="buka()">+ Tambah</button>
        </div>
    </div>
    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th v-for="k in kolom" :key="k.nama">{{ k.label }}</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="r in data.data" :key="r._kunci">
                        <td v-for="k in kolom" :key="k.nama" class="max-w-xs" :class="{ 'whitespace-nowrap': k.tipe === 'date' }">{{ tampil(r, k) }}</td>
                        <td><button type="button" class="btn-teks text-sm" @click="buka(r)">Ubah</button></td>
                    </tr>
                </tbody>
            </table>
            <Kosong v-if="!data.data.length" />
        </div>
        <Pagination :data="data" />
    </div>

    <Modal v-if="modal" :judul="modal === 'baru' ? `Tambah ${judul.toLowerCase()}` : `Ubah ${judul.toLowerCase()}`" lebar="max-w-2xl" @tutup="modal = null">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="simpan">
            <template v-for="k in kolom" :key="k.nama">
                <label v-if="k.tipe === 'bool'" class="flex items-center gap-2 text-sm"><input v-model="form[k.nama]" type="checkbox" /> {{ k.label }}</label>
                <Field v-else :label="k.label" :error="form.errors[k.nama]" :id="`m-${k.nama}`" :class="{ 'sm:col-span-2': k.tipe === 'textarea' }">
                    <select v-if="k.tipe === 'select'" :id="`m-${k.nama}`" v-model="form[k.nama]" class="input">
                        <option value="">—</option><option v-for="o in k.opsi" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                    <textarea v-else-if="k.tipe === 'textarea'" :id="`m-${k.nama}`" v-model="form[k.nama]" rows="3" class="input" />
                    <input v-else :id="`m-${k.nama}`" v-model="form[k.nama]" :type="k.tipe === 'date' ? 'date' : 'text'" class="input" />
                </Field>
            </template>
            <div class="flex justify-end gap-3 sm:col-span-2">
                <button type="button" class="btn" @click="modal = null">Batal</button>
                <button class="btn btn-primer" :disabled="form.processing">Simpan</button>
            </div>
        </form>
    </Modal>
</template>
