<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}>();
</script>

<template>
    <div v-if="links && links.length > 3" class="flex flex-wrap justify-center gap-1">
        <template v-for="(link, key) in links" :key="key">
            <div
                v-if="link.url === null"
                class="px-4 py-2 text-sm text-gray-400 border rounded"
                v-html="link.label"
            />
            
            <Link
                v-else
                :href="link.url"
                class="px-4 py-2 text-sm border rounded hover:bg-indigo-50"
                :class="{ 'bg-indigo-600 text-white hover:bg-indigo-700': link.active }"
                v-html="link.label"
            />
        </template>
    </div>
</template>