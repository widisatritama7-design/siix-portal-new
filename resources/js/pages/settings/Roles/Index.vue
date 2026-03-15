<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    roles: any[];
    permissions: any[];
    title?: string;
}>();

// Breadcrumbs - langsung Roles saja
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/Dashboard',
    },
    {
        title: 'Users',
        href: '/users',
    },
    {
        title: 'Roles',
        href: '/roles',
    },
];

// State untuk pencarian
const searchQuery = ref('');
const permissionFilter = ref('all');

// State untuk notifikasi
const notification = ref<{ show: boolean; type: 'success' | 'error'; message: string }>({
    show: false,
    type: 'success',
    message: ''
});

// Form untuk create/edit role
const form = useForm({
    name: '',
    permissions: [] as string[],
});

// State untuk dialog
const showCreateDialog = ref(false);
const editingRole = ref<any>(null);

// Computed properties untuk filtered roles
const filteredRoles = computed(() => {
    let filtered = props.roles;

    // Filter by search query
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(role => 
            role.name.toLowerCase().includes(query)
        );
    }

    // Filter by permission count
    if (permissionFilter.value === 'has-permissions') {
        filtered = filtered.filter(role => role.permissions.length > 0);
    } else if (permissionFilter.value === 'no-permissions') {
        filtered = filtered.filter(role => role.permissions.length === 0);
    }

    return filtered;
});

// Tampilkan notifikasi
const showNotification = (type: 'success' | 'error', message: string) => {
    notification.value = { show: true, type, message };
    setTimeout(() => {
        notification.value.show = false;
    }, 3000);
};

// Open create dialog
const openCreateDialog = () => {
    editingRole.value = null;
    form.reset();
    form.clearErrors();
    showCreateDialog.value = true;
};

// Open edit dialog
const openEditDialog = (role: any) => {
    console.log('Opening edit dialog for role:', role);
    console.log('Role permissions:', role.permissions);
    
    editingRole.value = role;
    form.name = role.name;
    
    // Map permissions ke array of names - gunakan spread untuk buat array baru
    const permissionNames = [...role.permissions.map((p: any) => p.name)];
    form.permissions = permissionNames;
    
    console.log('Form permissions set to:', form.permissions);
    
    showCreateDialog.value = true;
};

// Close dialog
const closeDialog = () => {
    showCreateDialog.value = false;
    editingRole.value = null;
    form.reset();
    form.clearErrors();
};

// Submit form
const submitForm = () => {
    console.log('=== SUBMITTING FORM ===');
    console.log('Form data being sent:', {
        name: form.name,
        permissions: form.permissions,
        permissions_count: form.permissions.length
    });
    
    if (editingRole.value) {
        form.put(`/roles/${editingRole.value.id}`, {
            onSuccess: () => {
                console.log('Update success');
                showNotification('success', 'Role updated successfully');
                closeDialog();
            },
            onError: (errors) => {
                console.log('Update error:', errors);
                showNotification('error', 'Failed to update role');
            }
        });
    } else {
        form.post('/roles', {
            onSuccess: () => {
                console.log('Create success');
                showNotification('success', 'Role created successfully');
                closeDialog();
            },
            onError: (errors) => {
                console.log('Create error:', errors);
                showNotification('error', 'Failed to create role');
            }
        });
    }
};

// Delete role
const deleteRole = (role: any) => {
    if (role.name === 'super_admin') {
        showNotification('error', 'Cannot delete super admin role');
        return;
    }
    
    if (confirm(`Are you sure you want to delete role "${role.name}"?`)) {
        router.delete(`/roles/${role.id}`, {
            onSuccess: () => {
                showNotification('success', 'Role deleted successfully');
            },
            onError: () => {
                showNotification('error', 'Failed to delete role');
            }
        });
    }
};

// Select all permissions
const selectAllPermissions = () => {
    console.log('Select all clicked. Current:', form.permissions.length);
    
    if (form.permissions.length === props.permissions.length) {
        form.permissions = []; // Deselect all
        console.log('Deselected all permissions');
    } else {
        // Select all - gunakan spread operator untuk buat array baru
        form.permissions = [...props.permissions.map(p => p.name)];
        console.log('Selected all permissions:', form.permissions);
    }
};

// Format date
const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

// Clear filters
const clearFilters = () => {
    searchQuery.value = '';
    permissionFilter.value = 'all';
};

</script>

<template>
    <AppLayout 
        :title="props.title || 'Role Management'" 
        :breadcrumbs="breadcrumbs"
    >
    <Head :title="props.title || 'Roles'" />
        <template #header>
            <div class="bg-white border-b border-gray-200">
                <div class="px-6 py-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                                {{ props.title || 'Role Management' }}
                            </h2>
                            <p class="text-sm text-gray-600 mt-1">
                                Kelola roles dan permissions untuk user
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <div class="bg-white min-h-screen">
            <div class="px-6 py-6">
                <!-- Header dengan Total Badge dan Create Button sejajar -->
                <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
                    <div class="flex items-center gap-4">
                        <h1 class="text-2xl font-bold text-gray-900">
                            Roles
                        </h1>
                        <Badge variant="secondary" class="px-3 py-1">
                            {{ filteredRoles.length }} dari {{ roles.length }} Total
                        </Badge>
                    </div>
                    
                    <!-- Tombol Create dipindah ke sini -->
                    <Button @click="openCreateDialog">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Create Role
                    </Button>
                </div>

                <!-- Search and Filter Section - Ultra Compact -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-3 mb-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Search -->
                        <div class="relative flex-1 min-w-[180px]">
                            <svg class="absolute left-2 top-1/2 transform -translate-y-1/2 h-3.5 w-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <Input
                                v-model="searchQuery"
                                placeholder="Search roles..."
                                class="pl-7 h-8 text-xs w-full"
                            />
                        </div>

                        <!-- Filter -->
                        <Select v-model="permissionFilter" class="w-[140px]">
                            <SelectTrigger class="h-8 text-xs">
                                <SelectValue placeholder="All Roles" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all" class="text-xs">All Roles</SelectItem>
                                <SelectItem value="has-permissions" class="text-xs">With Permissions</SelectItem>
                                <SelectItem value="no-permissions" class="text-xs">No Permissions</SelectItem>
                            </SelectContent>
                        </Select>

                        <!-- Action Buttons -->
                        <Button 
                            variant="default" 
                            size="sm"
                            class="h-8 px-3 text-xs bg-blue-600 hover:bg-blue-700 text-white whitespace-nowrap"
                        >
                            Apply
                        </Button>

                        <Button 
                            v-if="searchQuery || permissionFilter !== 'all'"
                            variant="destructive" 
                            size="sm"
                            @click="clearFilters"
                            class="h-8 px-3 text-xs bg-red-600 hover:bg-red-700 text-white whitespace-nowrap"
                        >
                            <svg class="h-3.5 w-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Clear
                        </Button>
                    </div>

                    <!-- Active Filters Tags (inline dengan flex wrap) -->
                    <div v-if="searchQuery || permissionFilter !== 'all'" class="flex flex-wrap items-center gap-1 mt-2 pt-2 border-t border-gray-100">
                        <span class="text-[10px] text-gray-500">Active:</span>
                        <span v-if="searchQuery" class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 text-blue-700 rounded text-[10px]">
                            "{{ searchQuery }}"
                            <button @click="searchQuery = ''" class="hover:text-red-600">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </span>
                        <span v-if="permissionFilter !== 'all'" class="inline-flex items-center gap-1 px-2 py-0.5 bg-purple-50 text-purple-700 rounded text-[10px]">
                            {{ permissionFilter === 'has-permissions' ? 'With Permissions' : 'No Permissions' }}
                            <button @click="permissionFilter = 'all'" class="hover:text-red-600">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </span>
                    </div>
                </div>

                <!-- Notification -->
                <div v-if="notification.show" 
                     class="mb-4 p-4 rounded-lg"
                     :class="notification.type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'">
                    {{ notification.message }}
                </div>

                <!-- Roles List -->
                <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                    <!-- Header -->
                    <div class="px-4 py-3 border-b bg-gradient-to-r from-gray-50 to-white flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <h3 class="text-base font-semibold text-gray-800">All Roles</h3>
                            <Badge variant="outline" class="text-xs bg-gray-50">
                                {{ filteredRoles.length }} total
                            </Badge>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-4">
                        <div v-if="filteredRoles.length > 0" class="space-y-3">
                            <div 
                                v-for="role in filteredRoles" 
                                :key="role.id" 
                                class="group border border-gray-200 rounded-lg hover:border-blue-200 hover:shadow-sm transition-all duration-200"
                                :class="{ 'border-blue-200 bg-blue-50/20': role.name === 'super_admin' }"
                            >
                                <!-- Role Header -->
                                <div class="p-4">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-2">
                                                <h4 class="font-semibold text-gray-900">{{ role.name }}</h4>
                                                <Badge 
                                                    variant="outline" 
                                                    class="text-[10px] px-2 py-0.5 bg-gray-50"
                                                >
                                                    {{ role.permissions.length }} permissions
                                                </Badge>
                                                <Badge 
                                                    v-if="role.name === 'super_admin'" 
                                                    variant="destructive" 
                                                    class="text-[10px] px-2 py-0.5"
                                                >
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                    </svg>
                                                    System Role
                                                </Badge>
                                            </div>
                                            
                                            <!-- Created Info -->
                                            <div class="flex items-center gap-3 text-[10px] text-gray-400 mb-3">
                                                <span class="flex items-center gap-1">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    {{ formatDate(role.created_at) }}
                                                </span>
                                                <span class="flex items-center gap-1">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                    </svg>
                                                    {{ role.users_count || 0 }} users
                                                </span>
                                            </div>

                                            <!-- Permissions Section -->
                                            <div class="space-y-2">
                                                <div class="flex items-center justify-between">
                                                    <p class="text-xs font-medium text-gray-700">Permissions</p>
                                                    <span class="text-[10px] text-gray-400">
                                                        {{ role.permissions.length }} of {{ totalPermissions }} assigned
                                                    </span>
                                                </div>
                                                
                                                <!-- Permissions Grid -->
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template v-if="role.permissions.length > 0">
                                                        <Badge 
                                                            v-for="perm in role.permissions.slice(0, 5)" 
                                                            :key="perm.id"
                                                            variant="secondary"
                                                            class="px-2 py-0.5 text-[10px] bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors"
                                                        >
                                                            {{ perm.name }}
                                                        </Badge>
                                                        
                                                        <!-- More permissions indicator -->
                                                        <Badge 
                                                            v-if="role.permissions.length > 5"
                                                            variant="outline"
                                                            class="px-2 py-0.5 text-[10px] border-dashed"
                                                        >
                                                            +{{ role.permissions.length - 5 }} more
                                                        </Badge>
                                                    </template>
                                                    
                                                    <!-- No permissions state -->
                                                    <div v-else class="flex items-center gap-2 w-full">
                                                        <span class="text-xs text-gray-400 italic">No permissions assigned</span>
                                                        <Button 
                                                            v-if="role.name !== 'super_admin'"
                                                            variant="ghost" 
                                                            size="sm" 
                                                            @click="openEditDialog(role)"
                                                            class="h-6 px-2 text-[10px] text-blue-600 hover:text-blue-700 hover:bg-blue-50"
                                                        >
                                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                                            </svg>
                                                            Add permissions
                                                        </Button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="flex gap-1 ml-4">
                                            <!-- Edit Button - Bisa untuk semua role termasuk super_admin -->
                                            <Button 
                                                variant="ghost" 
                                                size="sm"
                                                @click="openEditDialog(role)"
                                                class="h-8 w-8 p-0 rounded-full hover:bg-blue-50 hover:text-blue-600"
                                                :title="'Edit role'"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </Button>
                                            
                                            <!-- Delete Button - Tidak bisa untuk super_admin -->
                                            <Button 
                                                v-if="role.name !== 'super_admin'"
                                                variant="ghost" 
                                                size="sm"
                                                @click="deleteRole(role)"
                                                class="h-8 w-8 p-0 rounded-full hover:bg-red-50 hover:text-red-600"
                                                title="Delete role"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </Button>

                                            <!-- Disabled Delete Button untuk super_admin (tooltip only) -->
                                            <div 
                                                v-else
                                                class="relative group"
                                            >
                                                <Button 
                                                    variant="ghost" 
                                                    size="sm"
                                                    disabled
                                                    class="h-8 w-8 p-0 rounded-full opacity-30 cursor-not-allowed"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </Button>
                                                <!-- Tooltip -->
                                                <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-[10px] rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none">
                                                    System role cannot be deleted
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Progress Bar (optional) -->
                                    <div v-if="role.permissions.length > 0" class="mt-3">
                                        <div class="w-full h-1 bg-gray-100 rounded-full overflow-hidden">
                                            <div 
                                                class="h-full bg-blue-500 rounded-full transition-all duration-300"
                                                :style="{ width: `${(role.permissions.length / totalPermissions) * 100}%` }"
                                            ></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-else class="text-center py-16">
                            <div class="relative">
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <div class="w-24 h-24 bg-gray-100 rounded-full"></div>
                                </div>
                                <div class="relative">
                                    <svg class="w-16 h-16 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                </div>
                            </div>
                            
                            <h3 class="text-lg font-semibold text-gray-900 mt-4 mb-2">
                                {{ searchQuery || permissionFilter !== 'all' ? 'No matching roles' : 'No roles yet' }}
                            </h3>
                            
                            <p class="text-sm text-gray-500 max-w-sm mx-auto mb-6">
                                {{ searchQuery || permissionFilter !== 'all' 
                                    ? 'Try adjusting your search or filter criteria to find what you\'re looking for.' 
                                    : 'Get started by creating your first role and assigning permissions.' }}
                            </p>
                            
                            <div class="flex gap-3 justify-center">
                                <Button 
                                    v-if="searchQuery || permissionFilter !== 'all'"
                                    variant="outline" 
                                    @click="clearFilters"
                                    class="border-gray-300"
                                >
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    Clear Filters
                                </Button>
                                <Button 
                                    v-else
                                    @click="openCreateDialog"
                                    class="bg-blue-600 hover:bg-blue-700 text-white"
                                >
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Create First Role
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Dialog -->
        <Dialog :open="showCreateDialog" @update:open="closeDialog">
            <DialogContent class="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{ editingRole ? 'Edit Role' : 'Create New Role' }}</DialogTitle>
                    <DialogDescription>
                        {{ editingRole ? 'Update role name and permissions' : 'Add a new role and assign permissions' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <!-- Role Name -->
                    <div class="space-y-2">
                        <Label for="name">Role Name</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="e.g., editor, manager"
                            required
                        />
                        <p v-if="form.errors.name" class="text-sm text-red-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Permissions -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <Label>Permissions</Label>
                            <Button 
                                type="button" 
                                variant="ghost" 
                                size="sm"
                                @click="selectAllPermissions"
                            >
                                {{ form.permissions.length === permissions.length ? 'Deselect All' : 'Select All' }}
                            </Button>
                        </div>
                        <div class="border rounded-lg p-4 max-h-80 overflow-y-auto">
                            <div v-if="permissions.length === 0" class="text-center py-4 text-gray-500">
                                No permissions available. 
                                <Link href="/permissions" class="text-blue-600 hover:underline">Create permissions first</Link>.
                            </div>
                            <!-- Ganti bagian checkbox dengan ini -->
                            <div v-for="permission in permissions" :key="permission.id" class="flex items-center gap-2 py-2 hover:bg-gray-50 px-2 rounded">
                                <input
                                    type="checkbox"
                                    :id="`perm-${permission.id}`"
                                    :value="permission.name"
                                    :checked="form.permissions.includes(permission.name)"
                                    @change="(e) => {
                                        console.log('Checkbox changed:', permission.name, e.target.checked);
                                        if (e.target.checked) {
                                            // Jika dicentang, tambahkan permission
                                            form.permissions = [...form.permissions, permission.name];
                                        } else {
                                            // Jika tidak dicentang, hapus permission
                                            form.permissions = form.permissions.filter(p => p !== permission.name);
                                        }
                                        console.log('New permissions:', form.permissions);
                                    }"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <Label :for="`perm-${permission.id}`" class="text-sm cursor-pointer flex-1">
                                    {{ permission.name }}
                                </Label>
                                <Badge variant="outline" class="text-xs">guard: {{ permission.guard_name }}</Badge>
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeDialog">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            {{ form.processing ? 'Saving...' : (editingRole ? 'Update Role' : 'Create Role') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>