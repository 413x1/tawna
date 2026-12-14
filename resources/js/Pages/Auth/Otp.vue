<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';

defineProps({ email: String });
const form = useForm({ kode: '' });
const kirim = () => form.post('/login/otp');
</script>

<template>
    <Head title="Kode masuk" />
    <div class="flex min-h-screen items-center justify-center bg-navy-900 p-4">
        <div class="w-full max-w-md">
        <div class="mb-6 text-center text-white">
            <img src="/images/logopu.png" alt="Logo Kementerian Pekerjaan Umum" class="mx-auto mb-3 h-16 w-16 rounded-lg" />
            <div class="text-3xl font-bold">TAWNA</div>
        </div>
        <form class="kartu kartu-isi space-y-4" @submit.prevent="kirim">
            <h1 class="!text-xl">Masukkan kode</h1>
            <p class="text-sm text-slate-600">Kode 6 digit telah dikirim ke <strong>{{ email }}</strong>. Berlaku 10 menit.</p>
            <Field label="Kode" :error="form.errors.kode" id="kode">
                <input id="kode" v-model="form.kode" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}"
                    class="input text-center text-2xl tracking-[0.5em]" required autofocus />
            </Field>
            <button class="btn btn-primer w-full" :disabled="form.processing">Verifikasi</button>
            <Link href="/login" class="block text-center text-sm">Kembali</Link>
        </form>
        </div>
    </div>
</template>
