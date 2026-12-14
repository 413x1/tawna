<script setup>
import { onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({ judul: String, lebar: { type: String, default: 'max-w-lg' } });
const emit = defineEmits(['tutup']);
const esc = (e) => e.key === 'Escape' && emit('tutup');
onMounted(() => document.addEventListener('keydown', esc));
onBeforeUnmount(() => document.removeEventListener('keydown', esc));
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/40 p-4 sm:pt-20" @click.self="emit('tutup')">
            <div class="kartu w-full shadow-xl" :class="lebar" role="dialog" aria-modal="true" :aria-label="judul">
                <div class="kartu-judul">
                    <h2>{{ judul }}</h2>
                    <button type="button" class="text-2xl leading-none text-slate-400 hover:text-slate-700" aria-label="Tutup" @click="emit('tutup')">&times;</button>
                </div>
                <div class="kartu-isi"><slot /></div>
            </div>
        </div>
    </Teleport>
</template>
