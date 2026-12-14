<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminTab from '../../Components/AdminTab.vue';
import Modal from '../../Components/Modal.vue';
import Field from '../../Components/Field.vue';

const props = defineProps({ varian: Array, opsi: Object });
const formVarian = useForm({ nama: '', sla_hk: 0 });
const ubahVarian = ref(null);
function bukaVarian(v) { ubahVarian.value = v; formVarian.clearErrors(); formVarian.nama = v.nama; formVarian.sla_hk = v.sla_hk; }
const simpanVarian = () => formVarian.put(`/admin/varian/${ubahVarian.value.kode}`, { preserveScroll: true, onSuccess: () => (ubahVarian.value = null) });

const formTahap = useForm({ urutan: 1, nama_tahap: '', instansi: 'KEMENSETNEG', jenis_izin: 'SP_SETNEG' });
const tahap = ref(null); // { varian, data|null }
function bukaTahap(v, t = null) {
    tahap.value = { varian: v, data: t };
    formTahap.clearErrors();
    Object.assign(formTahap, t ?? { urutan: v.tahap.length + 1, nama_tahap: '', instansi: 'KEMENSETNEG', jenis_izin: 'SP_SETNEG' });
}
const simpanTahap = () => {
    const url = `/admin/varian/${tahap.value.varian.kode}/tahap${tahap.value.data ? '/' + tahap.value.data.id : ''}`;
    formTahap[tahap.value.data ? 'put' : 'post'](url, { preserveScroll: true, onSuccess: () => (tahap.value = null) });
};
const hapusTahap = (v, t) => confirm(`Hapus tahap ${t.urutan} dari ${v.kode}?`) && router.delete(`/admin/varian/${v.kode}/tahap/${t.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Varian, tahap, SLA" />
    <AdminTab />
    <h1>Varian layanan, tahap K/L, dan SLA</h1>
    <p class="mt-1 mb-5 text-slate-600">Urutan tahap K/L dan SLA hari kerja per varian (KF-10.04). Tahap baru berlaku untuk permohonan yang dinyatakan lengkap setelah perubahan.</p>
    <div class="grid gap-4 lg:grid-cols-2">
        <section v-for="v in varian" :key="v.kode" class="kartu">
            <div class="kartu-judul">
                <div><span class="font-bold">{{ v.kode }}</span> {{ v.nama }}<div class="text-xs text-slate-500">SLA {{ v.sla_hk }} HK sejak lengkap</div></div>
                <button type="button" class="btn btn-kecil" @click="bukaVarian(v)">Ubah</button>
            </div>
            <ol class="divide-y divide-slate-100 text-sm">
                <li v-for="t in v.tahap" :key="t.id" class="flex items-center justify-between gap-3 px-5 py-2.5">
                    <span><strong>{{ t.urutan }}.</strong> {{ t.nama_tahap }} <span class="text-xs text-slate-500">· {{ t.instansi }} · {{ t.jenis_izin }}</span></span>
                    <span class="flex gap-3 text-xs"><button type="button" class="btn-teks" @click="bukaTahap(v, t)">Ubah</button><button type="button" class="btn-teks !text-red-700" @click="hapusTahap(v, t)">Hapus</button></span>
                </li>
                <li class="px-5 py-2.5"><button type="button" class="btn-teks text-sm" @click="bukaTahap(v)">+ Tahap</button></li>
            </ol>
        </section>
    </div>

    <Modal v-if="ubahVarian" :judul="`Varian ${ubahVarian.kode}`" @tutup="ubahVarian = null">
        <form class="space-y-4" @submit.prevent="simpanVarian">
            <Field label="Nama" :error="formVarian.errors.nama" id="vn"><input id="vn" v-model="formVarian.nama" class="input" /></Field>
            <Field label="SLA (hari kerja)" :error="formVarian.errors.sla_hk" id="vs"><input id="vs" v-model="formVarian.sla_hk" type="number" min="1" class="input" /></Field>
            <div class="flex justify-end gap-3"><button type="button" class="btn" @click="ubahVarian = null">Batal</button><button class="btn btn-primer">Simpan</button></div>
        </form>
    </Modal>
    <Modal v-if="tahap" :judul="`${tahap.data ? 'Ubah' : 'Tambah'} tahap · ${tahap.varian.kode}`" @tutup="tahap = null">
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="simpanTahap">
            <Field label="Urutan" :error="formTahap.errors.urutan" id="tu"><input id="tu" v-model="formTahap.urutan" type="number" min="1" class="input" /></Field>
            <Field label="Nama tahap" :error="formTahap.errors.nama_tahap" id="tn"><input id="tn" v-model="formTahap.nama_tahap" class="input" /></Field>
            <Field label="Instansi" :error="formTahap.errors.instansi" id="ti"><select id="ti" v-model="formTahap.instansi" class="input"><option v-for="i in opsi.instansi" :key="i">{{ i }}</option></select></Field>
            <Field label="Jenis izin hasil" :error="formTahap.errors.jenis_izin" id="tj"><select id="tj" v-model="formTahap.jenis_izin" class="input"><option v-for="i in opsi.jenis_izin" :key="i">{{ i }}</option></select></Field>
            <div class="flex justify-end gap-3 sm:col-span-2"><button type="button" class="btn" @click="tahap = null">Batal</button><button class="btn btn-primer">Simpan</button></div>
        </form>
    </Modal>
</template>
