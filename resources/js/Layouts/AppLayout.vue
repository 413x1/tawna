<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Flash from '../Components/Flash.vue';

const page = usePage();
const auth = computed(() => page.props.auth);
const menu = computed(() => auth.value?.menu ?? []);
const buka = ref(false);
watch(() => page.url, () => (buka.value = false));

function aktif(item) {
    const url = page.url;
    if (item.pola.includes('=')) return url.includes(item.pola);
    const adaAntrian = menu.value.some((m) => m.pola.includes('=') && url.includes(m.pola));
    return url.startsWith('/' + item.pola) && !adaAntrian;
}
const keluar = () => router.post('/logout');
</script>

<template>
    <div class="min-h-screen lg:flex">
        <!-- Bilah atas seluler -->
        <div class="flex items-center justify-between bg-navy-900 px-4 py-3 text-white lg:hidden">
            <div class="flex items-center gap-2"><img src="/images/logopu.png" alt="Logo Kementerian Pekerjaan Umum" class="h-8 w-8 rounded" /><span class="text-lg font-bold">TAWNA</span></div>
            <button type="button" class="rounded border border-white/30 px-3 py-1 text-sm" :aria-expanded="buka" @click="buka = !buka">Menu</button>
        </div>

        <aside class="flex-col bg-navy-900 text-slate-200 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-60 lg:shrink-0"
            :class="buka ? 'flex' : 'hidden'">
            <div class="hidden items-center gap-3 px-6 pt-6 pb-5 lg:flex">
                <img src="/images/logopu.png" alt="Logo Kementerian Pekerjaan Umum" class="h-10 w-10 shrink-0 rounded" />
                <div>
                    <div class="text-xl font-bold leading-tight text-white">TAWNA</div>
                    <div class="text-xs text-slate-400">Kementerian Pekerjaan Umum</div>
                </div>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-2" aria-label="Navigasi utama">
                <Link v-for="item in menu" :key="item.href" :href="item.href"
                    class="block rounded-lg px-3 py-2.5 text-sm font-medium no-underline"
                    :class="aktif(item) ? 'bg-primer text-white' : 'text-slate-200 hover:bg-navy-800'">
                    {{ item.label }}
                </Link>
            </nav>
            <div class="border-t border-white/10 px-4 py-4 text-sm">
                <Link href="/notifikasi" class="mb-3 flex items-center justify-between rounded-lg px-3 py-2 text-slate-200 no-underline hover:bg-navy-800">
                    <span>Notifikasi</span>
                    <span v-if="auth?.notif_belum_dibaca" class="rounded-full bg-red-500 px-2 text-xs font-bold text-white">{{ auth.notif_belum_dibaca }}</span>
                </Link>
                <div class="px-3">
                    <div class="font-semibold text-white">{{ auth?.user.nama }}</div>
                    <div class="text-xs text-slate-400">{{ auth?.user.uraian }}</div>
                    <div class="mt-2 flex gap-3 text-xs">
                        <Link href="/profil" class="text-slate-300">Profil</Link>
                        <button type="button" class="text-slate-300 underline" @click="keluar">Keluar</button>
                    </div>
                </div>
            </div>
        </aside>

        <main class="min-w-0 flex-1 px-4 py-6 sm:px-8 lg:px-10 lg:py-8">
            <Flash />
            <slot />
        </main>
    </div>
</template>
