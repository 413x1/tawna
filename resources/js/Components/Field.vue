<script setup>
defineProps({ label: String, error: String, bantuan: String, wajib: Boolean, id: String });
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="label">{{ label }}<span v-if="wajib" class="text-red-600"> *</span></label>
        <slot />
        <p v-if="error" class="galat">{{ error }}</p>
        <p v-else-if="bantuan" class="bantuan">{{ bantuan }}</p>
    </div>
</template>
