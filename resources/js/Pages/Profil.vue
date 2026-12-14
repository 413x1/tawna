<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Field from '../Components/Field.vue';

const props = defineProps({ pengguna: Object });
const profil = useForm({ nama: props.pengguna.nama });
const sandi = useForm({ sandi_lama: '', sandi_baru: '', sandi_baru_confirmation: '' });
</script>

<template>
    <Head title="Profil" />
    <h1 class="mb-6">Profil</h1>
    <div class="grid max-w-4xl gap-6 md:grid-cols-2">
        <form class="kartu kartu-isi space-y-4" @submit.prevent="profil.put('/profil')">
            <h2>Data akun</h2>
            <Field label="Nama" :error="profil.errors.nama" id="nama"><input id="nama" v-model="profil.nama" class="input" /></Field>
            <Field label="Surel" bantuan="Diubah oleh admin" id="email"><input id="email" :value="pengguna.email" class="input" disabled /></Field>
            <Field label="NIP" id="nip"><input id="nip" :value="pengguna.nip" class="input" disabled /></Field>
            <button class="btn btn-primer" :disabled="profil.processing">Simpan</button>
        </form>
        <form class="kartu kartu-isi space-y-4" @submit.prevent="sandi.put('/profil/sandi', { onSuccess: () => sandi.reset() })">
            <h2>Ubah kata sandi</h2>
            <Field label="Kata sandi lama" :error="sandi.errors.sandi_lama" id="lama"><input id="lama" v-model="sandi.sandi_lama" type="password" class="input" autocomplete="current-password" /></Field>
            <Field label="Kata sandi baru" :error="sandi.errors.sandi_baru" bantuan="Minimal 12 karakter, huruf dan angka" id="baru"><input id="baru" v-model="sandi.sandi_baru" type="password" class="input" autocomplete="new-password" /></Field>
            <Field label="Ulangi kata sandi baru" id="ulang"><input id="ulang" v-model="sandi.sandi_baru_confirmation" type="password" class="input" autocomplete="new-password" /></Field>
            <button class="btn btn-primer" :disabled="sandi.processing">Ubah kata sandi</button>
        </form>
    </div>
</template>
