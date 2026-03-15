<script setup lang="ts">
import { Head, usePage, Link } from '@inertiajs/vue3';
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

const page = usePage();

// Helper function untuk cek permission
const hasPermission = (permission: string): boolean => {
    const permissions = page.props.auth?.permissions || [];
    return permissions.includes(permission);
};

// Get current user
const currentUser = computed(() => page.props.auth?.user || null);

// Realtime clock
const currentTime = ref(new Date());

let interval: ReturnType<typeof setInterval>;

onMounted(() => {
    // Update time every second
    interval = setInterval(() => {
        currentTime.value = new Date();
    }, 1000);
});

onBeforeUnmount(() => {
    // Cleanup interval
    if (interval) {
        clearInterval(interval);
    }
});

// Format tanggal untuk welcome message
const getWelcomeMessage = () => {
    const hour = currentTime.value.getHours();
    if (hour < 12) return 'Good Morning';
    if (hour < 17) return 'Good Afternoon';
    return 'Good Evening';
};

// Format waktu dengan detik
const formatTime = (date: Date) => {
    return date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    });
};

// Format tanggal lengkap
const formatDate = (date: Date) => {
    return date.toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

// Cek apakah user memiliki akses ke dashboard
const canAccessDashboard = computed(() => {
    return hasPermission('view dashboard');
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Tampilkan konten jika memiliki akses -->
        <div v-if="canAccessDashboard" class="flex h-full flex-1 flex-col gap-4 p-4">
            <!-- Page Title -->
            <div class="mb-2">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
                <p class="text-sm text-gray-900 dark:text-white">
                    {{ getWelcomeMessage() }}, {{ currentUser?.name || 'User' }}!
                </p>
            </div>
        </div>

        <!-- Tampilkan pesan akses ditolak jika tidak memiliki akses -->
        <div v-else class="flex h-full flex-1 flex-col items-center justify-center gap-4 p-4">
            <!-- ... (konten access denied tetap sama) ... -->
            <div class="text-center">
                <div class="mb-4 inline-flex h-20 w-20 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/20">
                    <svg class="h-10 w-10 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h1 class="mb-2 text-2xl font-bold text-gray-900 dark:text-white">Access Denied</h1>
                <p class="mb-6 text-gray-600 dark:text-gray-400">
                    You don't have permission to view the dashboard.
                </p>
                <Link 
                    href="/" 
                    class="inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition duration-150 ease-in-out hover:bg-gray-700 focus:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:bg-gray-900 dark:bg-gray-700 dark:hover:bg-gray-600 dark:focus:bg-gray-600 dark:focus:ring-offset-gray-800"
                >
                    Back to Home
                </Link>
            </div>
        </div>
    </AppLayout>
</template>