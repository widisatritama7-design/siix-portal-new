<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue'
import type { BreadcrumbItem } from '@/types'
import { Toaster } from '@/components/ui/sonner';

type Props = {
    breadcrumbs?: BreadcrumbItem[]
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
})
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        
        <!-- HEADER SLOT -->
        <template #header>
            <slot name="header" />
        </template>

        <!-- DEFAULT CONTENT -->
        <slot />

        <Toaster richColors position="top-right" />

    </AppLayout>
</template>