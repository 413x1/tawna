<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';

defineProps({ otpAktif: Boolean });
const page = usePage();
const form = useForm({ email: '', password: '' });
const kirim = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Masuk" />
    <div class="flex min-h-screen items-center justify-center bg-navy-900 p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center text-white">
                <img src="/images/logopu.png" alt="Logo Kementerian Pekerjaan Umum" class="mx-auto mb-3 h-16 w-16 rounded-lg" />
                <div class="text-3xl font-bold">TAWNA</div>
                <div class="text-sm text-slate-300">Penugasan dan Perizinan Tenaga Ahli WNA · Kementerian Pekerjaan Umum</div>
            </div>
            <form class="kartu kartu-isi space-y-4" @submit.prevent="kirim">
                <h1 class="!text-xl">Masuk</h1>
                <p v-if="page.props.flash?.info" class="rounded-lg bg-blue-50 px-3 py-2 text-sm text-blue-800">{{ page.props.flash.info }}</p>
                <p v-if="page.props.flash?.galat" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">{{ page.props.flash.galat }}</p>
                <Field label="Surel" :error="form.errors.email" id="email">
                    <input id="email" v-model="form.email" type="email" class="input" autocomplete="username" required autofocus />
                </Field>
                <Field label="Kata sandi" :error="form.errors.password" id="password">
                    <input id="password" v-model="form.password" type="password" class="input" autocomplete="current-password" required />
                </Field>
                <button class="btn btn-primer w-full" :disabled="form.processing">Masuk</button>
                <p v-if="otpAktif" class="text-xs text-slate-500">Setelah kata sandi benar, kode 6 digit dikirim ke surel Anda.</p>
                <div class="flex items-center gap-3 text-xs text-slate-400">
                    <span class="h-px flex-1 bg-slate-200"></span>atau<span class="h-px flex-1 bg-slate-200"></span>
                </div>
                <a href="/login/sso" class="btn w-full no-underline">Masuk dengan SSO Kementerian PU</a>
            </form>
        </div>
    </div>
</template>
