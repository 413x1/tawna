<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminTab from '../../Components/AdminTab.vue';

const props = defineProps({ varian: Array, dokumen: Array, sel: Object });
const tab = ref('BARU');
const kolom = computed(() => props.varian.filter((v) => v.jenis === tab.value));
const URUT = ['WAJIB', 'OPSIONAL', 'TIDAK_BERLAKU'];
const LABEL = { WAJIB: 'Wajib', OPSIONAL: 'Opsional', TIDAK_BERLAKU: '—' };
const KELAS = { WAJIB: 'badge-merah', OPSIONAL: 'badge-abu', TIDAK_BERLAKU: 'text-slate-400' };
const nilai = (v, d) => props.sel[`${v.kode}|${d.id}`] ?? 'TIDAK_BERLAKU';
const sibuk = ref('');
function putar(v, d) {
    const berikut = URUT[(URUT.indexOf(nilai(v, d)) + 1) % URUT.length];
    sibuk.value = `${v.kode}|${d.id}`;
    router.put('/admin/matriks', { varian_kode: v.kode, jenis_dokumen_id: d.id, status: berikut }, {
        preserveScroll: true, preserveState: true, onFinish: () => (sibuk.value = ''),
    });
}
</script>

<template>
    <Head title="Matriks syarat dokumen" />
    <AdminTab />
    <h1>Matriks syarat dokumen</h1>
    <p class="mt-1 mb-5 text-slate-600">Data master F-10 dari Lampiran C. Klik sel untuk mengganti Wajib → Opsional → Tidak berlaku. Perubahan langsung berlaku untuk permohonan yang dibuat setelahnya; permohonan berjalan tetap memakai salinan saat dibuat (KF-10.07).</p>

    <div class="mb-4 flex gap-1 border-b border-slate-200">
        <button v-for="[k, l] in [['BARU', 'Baru (A)'], ['PERPANJANGAN', 'Perpanjangan (B)'], ['EPO', 'EPO (C)']]" :key="k" type="button"
            class="-mb-px border-b-2 px-4 py-2 text-sm font-semibold" :class="tab === k ? 'border-primer text-primer' : 'border-transparent text-slate-600'" @click="tab = k">{{ l }}</button>
    </div>

    <div class="kartu overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr><th>Jenis dokumen</th><th v-for="v in kolom" :key="v.kode" class="text-center">{{ v.kode }}<div class="font-normal normal-case">{{ v.skema }}</div></th></tr>
            </thead>
            <tbody>
                <tr v-for="d in dokumen" :key="d.id">
                    <td><span class="font-semibold">{{ d.kode }}</span> {{ d.nama }}<div v-if="d.keterangan" class="text-xs text-slate-500">{{ d.keterangan }}</div></td>
                    <td v-for="v in kolom" :key="v.kode" class="text-center">
                        <button type="button" class="badge cursor-pointer" :class="[KELAS[nilai(v, d)], sibuk === `${v.kode}|${d.id}` ? 'opacity-40' : '']"
                            :aria-label="`${d.nama} pada ${v.kode}: ${LABEL[nilai(v, d)]}. Klik untuk mengganti.`" @click="putar(v, d)">{{ LABEL[nilai(v, d)] }}</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
