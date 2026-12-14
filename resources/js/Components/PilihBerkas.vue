<script setup>
import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { ukuran } from '../lib/format';

const model = defineModel();
defineProps({ id: String, wajib: Boolean });
const page = usePage();
const seret = ref(false);
const input = ref(null);
const maks = () => (page.props.app?.maks_unggah_kb ?? 10240) * 1024;
const galatLokal = ref('');

function set(file) {
    galatLokal.value = '';
    if (!file) return;
    if (!['application/pdf', 'image/jpeg', 'image/png'].includes(file.type)) {
        galatLokal.value = 'Format harus PDF, JPG, atau PNG.';
        return;
    }
    if (file.size > maks()) {
        galatLokal.value = `Ukuran melebihi ${ukuran(maks())}.`;
        return;
    }
    model.value = file;
}
function jatuhkan(e) {
    seret.value = false;
    set(e.dataTransfer.files[0]);
}
</script>

<template>
    <div>
        <div class="flex cursor-pointer items-center gap-2 rounded-lg border border-dashed px-3 py-2.5 text-sm"
            :class="seret ? 'border-primer bg-blue-50' : 'border-slate-300'"
            @dragover.prevent="seret = true" @dragleave="seret = false" @drop.prevent="jatuhkan" @click="input.click()">
            <template v-if="model">
                <span class="font-medium text-slate-800">{{ model.name }}</span>
                <span class="text-xs text-slate-500">{{ ukuran(model.size) }}</span>
                <button type="button" class="ml-auto text-xs text-red-700" @click.stop="model = null">hapus</button>
            </template>
            <span v-else class="text-slate-500">Tarik berkas ke sini atau <span class="text-primer underline">pilih</span></span>
        </div>
        <input :id="id" ref="input" type="file" class="hidden" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" @change="set($event.target.files[0]); $event.target.value = ''" />
        <p v-if="galatLokal" class="galat">{{ galatLokal }}</p>
    </div>
</template>
