<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Pagination from '@/components/Pagination.vue';
import type { BreadcrumbItem } from '@/types';

// Import komponen dari ui folder
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';

const page = usePage();

// Define props dengan TypeScript
const props = defineProps<{
    users: {
        data: Array<{
            id: number;
            name: string;
            email: string;
            is_active: boolean;
            created_at: string;
            roles: Array<{ name: string }>;
        }>;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
        meta?: {
            current_page: number;
            last_page: number;
            total: number;
            per_page: number;
            from?: number;
            to?: number;
        };
    };
    title?: string;
    filters?: {
        search?: string;
    };
    can?: {
        create?: boolean;
        edit?: boolean;
        delete?: boolean;
    };
}>();

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
    { 
        title: 'Dashboard', 
        href: '/dashboard' 
    },
    {
        title: 'Users',
        href: '/users',
    },
];

// State untuk search
const searchTerm = ref(props.filters?.search || '');
const isSearching = ref(false);

// Debug props
onMounted(() => {
    console.log('Users Index mounted');
    console.log('Props can:', props.can);
    console.log('Page props auth:', page.props.auth);
    console.log('Page props auth permissions:', page.props.auth?.permissions);
});

// Cek permission dari berbagai sumber
const canCreate = () => {
    // Cek dari props.can
    if (props.can?.create === true) return true;
    
    // Cek dari page.props.auth.permissions
    const permissions = page.props.auth?.permissions as string[] || [];
    if (permissions.includes('create users')) return true;
    
    return false;
};

const canEdit = () => {
    // Cek dari props.can
    if (props.can?.edit === true) return true;
    
    // Cek dari page.props.auth.permissions
    const permissions = page.props.auth?.permissions as string[] || [];
    if (permissions.includes('edit users')) return true;
    
    return false;
};

// Debounced search function
const performSearch = debounce((value: string) => {
    isSearching.value = true;
    router.get(
        '/users',
        { search: value },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                isSearching.value = false;
            },
        }
    );
}, 500);

// Watch search term
watch(searchTerm, (newValue) => {
    performSearch(newValue);
});

// Format date
const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

// Get initial avatar
const getInitials = (name: string) => {
    return name
        .split(' ')
        .map(word => word[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
};

// Generate random color based on name
const getAvatarColor = (name: string) => {
    const colors = [
        'bg-blue-500',
        'bg-green-500',
        'bg-yellow-500',
        'bg-purple-500',
        'bg-pink-500',
        'bg-indigo-500',
        'bg-red-500',
        'bg-orange-500',
    ];
    
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    
    const index = Math.abs(hash) % colors.length;
    return colors[index];
};

// Reset search
const resetSearch = () => {
    searchTerm.value = '';
};

// Get user role name
const getUserRole = (user: any) => {
    return user.roles && user.roles.length > 0 ? user.roles[0].name : 'No Role';
};
</script>

<template>
    <AppLayout 
        :title="props.title || 'Daftar Users'" 
        :breadcrumbs="breadcrumbs"
    >
        <Head :title="props.title || 'Department'" />
        <div class="bg-white min-h-screen">
            <div class="px-6 py-6">
                <!-- Header dengan Search dan Actions -->
                <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
                    <div class="flex items-center gap-4">
                        <h1 class="text-2xl font-bold text-gray-900">
                            Users Management
                        </h1>
                        <Badge variant="secondary" class="px-3 py-1">
                            {{ users.meta?.total || users.data.length }} Total
                        </Badge>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-3">
                        <!-- Search Box -->
                        <div class="relative">
                            <Input
                                v-model="searchTerm"
                                type="text"
                                placeholder="Cari user..."
                                class="w-full sm:w-80 pl-10 pr-10"
                            />
                            <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            
                            <!-- Loading indicator -->
                            <div v-if="isSearching" class="absolute right-3 top-1/2 -translate-y-1/2">
                                <svg class="animate-spin h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </div>
                            
                            <!-- Clear search button -->
                            <button 
                                v-if="searchTerm && !isSearching"
                                @click="resetSearch"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        
                        <!-- Tombol Add User -->
                        <Button v-if="canCreate()" asChild>
                            <Link href="/users/create">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah User
                            </Link>
                        </Button>
                    </div>
                </div>

                <!-- Users Table Card -->
                <Card>
                    <CardHeader class="border-b border-gray-200 bg-gray-50/50">
                        <CardTitle>Daftar Users</CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <!-- Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            User
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Email
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Role
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Terdaftar
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <!-- Loading State -->
                                    <tr v-if="isSearching && users.data.length === 0">
                                        <td colspan="6" class="px-6 py-8">
                                            <div class="space-y-3">
                                                <Skeleton v-for="i in 3" :key="i" class="h-12 w-full" />
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Data Rows -->
                                    <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div :class="[getAvatarColor(user.name), 'flex-shrink-0 h-10 w-10 rounded-full flex items-center justify-center']">
                                                    <span class="text-white font-medium text-sm">{{ getInitials(user.name) }}</span>
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-sm font-medium text-gray-900">
                                                        {{ user.name }}
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        ID: #{{ user.id }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">{{ user.email }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <Badge variant="outline">
                                                {{ getUserRole(user) }}
                                            </Badge>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <Badge :variant="user.is_active ? 'success' : 'secondary'">
                                                {{ user.is_active ? 'Active' : 'Inactive' }}
                                            </Badge>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ formatDate(user.created_at) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex items-center space-x-2">
                                                <!-- Tombol Edit -->
                                                <Button v-if="canEdit()" variant="ghost" size="icon" asChild>
                                                    <Link :href="`/users/${user.id}/edit`" title="Edit User">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </Link>
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Empty State -->
                                    <tr v-if="users.data.length === 0 && !isSearching">
                                        <td colspan="6" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center">
                                                <div class="p-3 bg-gray-100 rounded-full mb-4">
                                                    <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                                    </svg>
                                                </div>
                                                <h3 class="text-sm font-medium text-gray-900 mb-1">Tidak ada user</h3>
                                                <p class="text-sm text-gray-500 mb-4">
                                                    {{ searchTerm ? 'Tidak ditemukan user dengan kata kunci tersebut.' : 'Belum ada user yang terdaftar.' }}
                                                </p>
                                                <div v-if="!searchTerm && canCreate()">
                                                    <Button asChild>
                                                        <Link href="/users/create">
                                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                                            </svg>
                                                            Tambah User Pertama
                                                        </Link>
                                                    </Button>
                                                </div>
                                                <div v-else>
                                                    <Button variant="outline" @click="resetSearch">
                                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                        Reset Pencarian
                                                    </Button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div v-if="users.data.length > 0" class="border-t border-gray-200 px-6 py-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="text-sm text-gray-700">
                                    Menampilkan 
                                    <span class="font-medium">{{ users.meta?.from || 1 }}</span>
                                    sampai 
                                    <span class="font-medium">{{ users.meta?.to || users.data.length }}</span>
                                    dari 
                                    <span class="font-medium">{{ users.meta?.total || users.data.length }}</span>
                                    data
                                </div>
                                <Pagination :links="users.links" />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Animasi loading */
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.animate-spin {
    animation: spin 1s linear infinite;
}

/* Custom scrollbar untuk table */
.overflow-x-auto::-webkit-scrollbar {
    height: 6px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: #999;
}
</style>