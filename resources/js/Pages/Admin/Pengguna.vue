<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminTab from '../../Components/AdminTab.vue';
import Modal from '../../Components/Modal.vue';
import Field from '../../Components/Field.vue';
import Pagination from '../../Components/Pagination.vue';
import { waktu } from '../../lib/format';

const props = defineProps({ data: Object, filter: Object, opsi: Object });
const f = reactive({ q: '', peran: '', ...props.filter });
const saring = () => router.get('/admin/pengguna', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true });

const modal = ref(null);
const form = useForm({ nip: '', nama: '', email: '', peran: 'OPERATOR_UK', unit_organisasi_id: '', unit_kerja_id: '', aktif: true, password: '' });
function buka(u = null) {
    form.clearErrors();
    if (u) Object.assign(form, { ...u, unit_organisasi_id: u.unit_organisasi_id ?? '', unit_kerja_id: u.unit_kerja_id ?? '', nip: u.nip ?? '', password: '' });
    else form.reset();
    modal.value = u ?? 'baru';
}
const simpan = () => (modal.value === 'baru'
    ? form.post('/admin/pengguna', { preserveScroll: true, onSuccess: () => (modal.value = null) })
    : form.put(`/admin/pengguna/${modal.value.id}`, { preserveScroll: true, onSuccess: () => (modal.value = null) }));
const perluUnor = computed(() => ['VERIFIKATOR_UNOR', 'PIMPINAN'].includes(form.peran));
</script>

<template>
    <Head title="Pengguna" />
    <AdminTab />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1>Pengguna dan peran</h1>
        <button type="button" class="btn btn-primer" @click="buka()">+ Pengguna</button>
    </div>
    <form class="mb-4 flex flex-wrap gap-3" @submit.prevent="saring">
        <input v-model="f.q" class="input !w-72" placeholder="Nama, surel, atau NIP" aria-label="Cari" />
        <select v-model="f.peran" class="input !w-56" aria-label="Peran"><option value="">Semua peran</option><option v-for="p in opsi.peran" :key="p.value" :value="p.value">{{ p.label }}</option></select>
        <button class="btn">Saring</button>
    </form>
    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Nama</th><th>Surel</th><th>Peran</th><th>Unit</th><th>Masuk terakhir</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="u in data.data" :key="u.id">
                        <td class="font-medium">{{ u.nama }}<div class="text-xs text-slate-500">{{ u.nip }}</div></td>
                        <td>{{ u.email }}</td><td>{{ u.peran_label }}</td><td>{{ u.unit ?? '—' }}</td><td>{{ waktu(u.last_login_at) }}</td>
                        <td><span class="badge" :class="u.aktif ? 'badge-hijau' : 'badge-abu'">{{ u.aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td><button type="button" class="btn-teks text-sm" @click="buka(u)">Ubah</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="data" />
    </div>

    <Modal v-if="modal" :judul="modal === 'baru' ? 'Pengguna baru' : `Ubah ${modal.nama}`" lebar="max-w-2xl" @tutup="modal = null">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="simpan">
            <Field label="Nama" wajib :error="form.errors.nama" id="nama"><input id="nama" v-model="form.nama" class="input" required /></Field>
            <Field label="NIP" :error="form.errors.nip" id="nip"><input id="nip" v-model="form.nip" class="input" inputmode="numeric" /></Field>
            <Field label="Surel" wajib :error="form.errors.email" id="email" class="sm:col-span-2"><input id="email" v-model="form.email" type="email" class="input" required /></Field>
            <Field label="Peran" wajib :error="form.errors.peran" id="peran">
                <select id="peran" v-model="form.peran" class="input"><option v-for="p in opsi.peran" :key="p.value" :value="p.value">{{ p.label }}</option></select>
            </Field>
            <Field v-if="form.peran === 'OPERATOR_UK'" label="Unit Kerja" wajib :error="form.errors.unit_kerja_id" id="uk">
                <select id="uk" v-model="form.unit_kerja_id" class="input"><option value="">Pilih</option><option v-for="u in opsi.unit_kerja" :key="u.value" :value="u.value">{{ u.label }} ({{ u.unor }})</option></select>
            </Field>
            <Field v-else-if="perluUnor" label="Unit Organisasi" :wajib="form.peran === 'VERIFIKATOR_UNOR'" :error="form.errors.unit_organisasi_id" id="unor">
                <select id="unor" v-model="form.unit_organisasi_id" class="input"><option value="">—</option><option v-for="u in opsi.unor" :key="u.value" :value="u.value">{{ u.label }}</option></select>
            </Field>
            <div v-else />
            <Field :label="modal === 'baru' ? 'Kata sandi awal' : 'Kata sandi baru'" :wajib="modal === 'baru'" :error="form.errors.password" id="pw"
                :bantuan="modal === 'baru' ? 'Minimal 12 karakter, huruf dan angka' : 'Kosongkan bila tidak diubah'">
                <input id="pw" v-model="form.password" type="password" class="input" autocomplete="new-password" />
            </Field>
            <label class="flex items-center gap-2 self-end pb-2 text-sm"><input v-model="form.aktif" type="checkbox" /> Akun aktif</label>
            <div class="flex justify-end gap-3 sm:col-span-2">
                <button type="button" class="btn" @click="modal = null">Batal</button>
                <button class="btn btn-primer" :disabled="form.processing">Simpan</button>
            </div>
        </form>
    </Modal>
</template>
