<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { ChevronDown, ChevronRight, Search, X, Plus } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
    permissions: any[];
    title?: string;
}>();

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Users',
        href: '/users',
    },
    {
        title: 'Permissions',
        href: '/permissions',
    },
];

// State untuk pencarian dan filter
const searchQuery = ref('');
const selectedGuard = ref('all');
const expandedGroups = ref<Set<string>>(new Set());

// State untuk notifikasi
const notification = ref<{ show: boolean; type: 'success' | 'error'; message: string }>({
    show: false,
    type: 'success',
    message: ''
});

// Form untuk create/edit permission
const form = useForm({
    name: '',
});

const showCreateDialog = ref(false);
const editingPermission = ref<any>(null);
const selectedPermission = ref<any>(null);
const showDetailDialog = ref(false);

// Get unique guards for filter
const uniqueGuards = computed(() => {
    const guards = props.permissions.map(p => p.guard_name);
    return [...new Set(guards)];
});

// Total permissions
const totalPermissions = computed(() => props.permissions.length);

// Filtered count
const filteredCount = computed(() => {
    let filtered = props.permissions;
    
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(p => 
            p.name.toLowerCase().includes(query) ||
            p.guard_name.toLowerCase().includes(query)
        );
    }

    if (selectedGuard.value !== 'all') {
        filtered = filtered.filter(p => p.guard_name === selectedGuard.value);
    }
    
    return filtered.length;
});

// Group permissions by resource
const groupedPermissions = computed(() => {
    const groups: Record<string, any> = {};
    
    // Filter permissions based on search and guard
    let filtered = props.permissions;
    
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(p => 
            p.name.toLowerCase().includes(query) ||
            p.guard_name.toLowerCase().includes(query)
        );
    }

    if (selectedGuard.value !== 'all') {
        filtered = filtered.filter(p => p.guard_name === selectedGuard.value);
    }
    
    // Group by resource (ambil kata setelah action)
    filtered.forEach(permission => {
        const parts = permission.name.split(' ');
        const resource = parts.length > 1 ? parts.slice(1).join(' ') : 'other';
        const resourceKey = resource.toLowerCase().replace(/\s+/g, '_');
        
        if (!groups[resourceKey]) {
            groups[resourceKey] = {
                name: resource.charAt(0).toUpperCase() + resource.slice(1),
                permissions: [],
                count: 0
            };
        }
        
        groups[resourceKey].permissions.push(permission);
        groups[resourceKey].count++;
    });
    
    // Sort groups by name
    return Object.values(groups).sort((a, b) => a.name.localeCompare(b.name));
});

// Clear filters
const clearFilters = () => {
    searchQuery.value = '';
    selectedGuard.value = 'all';
};

// Toggle group expansion
const toggleGroup = (groupName: string) => {
    if (expandedGroups.value.has(groupName)) {
        expandedGroups.value.delete(groupName);
    } else {
        expandedGroups.value.add(groupName);
    }
    expandedGroups.value = new Set(expandedGroups.value);
};

// Get action from permission name
const getAction = (permissionName: string) => {
    const parts = permissionName.split(' ');
    return parts[0] || permissionName;
};

// Tampilkan notifikasi
const showNotification = (type: 'success' | 'error', message: string) => {
    notification.value = { show: true, type, message };
    setTimeout(() => {
        notification.value.show = false;
    }, 3000);
};

// Open create dialog
const openCreateDialog = (groupName?: string) => {
    editingPermission.value = null;
    form.reset();
    form.clearErrors();
    if (groupName) {
        form.name = groupName.toLowerCase() + ' ';
    }
    showCreateDialog.value = true;
};

// Open edit dialog
const openEditDialog = (permission: any) => {
    editingPermission.value = permission;
    form.name = permission.name;
    showCreateDialog.value = true;
};

// Close dialog
const closeDialog = () => {
    showCreateDialog.value = false;
    editingPermission.value = null;
    form.reset();
    form.clearErrors();
};

// Open detail dialog
const openDetailDialog = (permission: any) => {
    selectedPermission.value = permission;
    showDetailDialog.value = true;
};

// Close detail dialog
const closeDetailDialog = () => {
    showDetailDialog.value = false;
    selectedPermission.value = null;
};

// Submit form
const submitForm = () => {
    if (editingPermission.value) {
        form.put(`/permissions/${editingPermission.value.id}`, {
            onSuccess: () => {
                showNotification('success', 'Permission updated successfully');
                closeDialog();
            },
            onError: () => {
                showNotification('error', 'Failed to update permission');
            }
        });
    } else {
        form.post('/permissions', {
            onSuccess: () => {
                showNotification('success', 'Permission created successfully');
                closeDialog();
            },
            onError: () => {
                showNotification('error', 'Failed to create permission');
            }
        });
    }
};

// Delete permission
const deletePermission = (permission: any) => {
    if (confirm(`Are you sure you want to delete permission "${permission.name}"?`)) {
        router.delete(`/permissions/${permission.id}`, {
            onSuccess: () => {
                showNotification('success', 'Permission deleted successfully');
            },
            onError: () => {
                showNotification('error', 'Failed to delete permission');
            }
        });
    }
};

// Format date
const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Di dalam method getActionBadgeColor
const getActionBadgeColor = (action: string) => {
    const actionLower = action.toLowerCase();
    if (actionLower.includes('view')) return 'bg-blue-50 text-blue-700 border-blue-200 hover:bg-blue-100';
    if (actionLower.includes('create')) return 'bg-green-50 text-green-700 border-green-200 hover:bg-green-100';
    if (actionLower.includes('edit') || actionLower.includes('update')) return 'bg-yellow-50 text-yellow-700 border-yellow-200 hover:bg-yellow-100';
    if (actionLower.includes('delete')) return 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100';
    if (actionLower.includes('manage')) return 'bg-purple-50 text-purple-700 border-purple-200 hover:bg-purple-100';
    return 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100';
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="props.title || 'Permission'" />

        <div class="flex-1 space-y-4 p-4 md:p-8 pt-6">
            <!-- Header dengan Title dan Create Button -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h2 class="text-3xl font-bold tracking-tight">Permissions</h2>
                    <Badge variant="outline" class="px-3 py-1 text-sm">
                        {{ groupedPermissions.length }} Groups
                    </Badge>
                </div>
                
                <Button @click="openCreateDialog()">
                    <Plus class="mr-2 h-4 w-4" />
                    Create Permission
                </Button>
            </div>

            <!-- Search and Filter Section - Ultra Compact -->
            <div class="bg-white border border-gray-200 rounded-lg p-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <!-- Search -->
                    <div class="relative flex-1 min-w-[150px]">
                        <Search class="absolute left-2 top-1/2 transform -translate-y-1/2 h-3 w-3 text-gray-400" />
                        <Input
                            v-model="searchQuery"
                            placeholder="Search..."
                            class="pl-6 h-7 text-[10px] w-full"
                        />
                        <button 
                            v-if="searchQuery" 
                            @click="searchQuery = ''"
                            class="absolute right-1.5 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600"
                        >
                            <X class="h-3 w-3" />
                        </button>
                    </div>

                    <!-- Guard Filter -->
                    <Select v-model="selectedGuard" class="w-28">
                        <SelectTrigger class="h-7 text-[10px]">
                            <SelectValue placeholder="Guard" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all" class="text-[10px]">All</SelectItem>
                            <SelectItem value="web" class="text-[10px]">Web</SelectItem>
                            <SelectItem value="api" class="text-[10px]">API</SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Buttons -->
                    <Button 
                        class="h-7 px-2 text-[10px] bg-blue-600 hover:bg-blue-700 text-white whitespace-nowrap"
                    >
                        <Search class="h-3 w-3 mr-1" />
                        Search
                    </Button>

                    <Button 
                        v-if="searchQuery || selectedGuard !== 'all'"
                        variant="destructive" 
                        size="sm"
                        @click="clearFilters"
                        class="h-7 px-2 text-[10px] whitespace-nowrap"
                    >
                        <X class="h-3 w-3 mr-1" />
                        Clear
                    </Button>

                    <!-- Total Info -->
                    <div class="flex items-center ml-auto">
                        <span class="text-[10px] text-gray-600">
                            {{ filteredCount }}/{{ totalPermissions }}
                        </span>
                    </div>
                </div>

                <!-- Active Filters Tags -->
                <div v-if="searchQuery || selectedGuard !== 'all'" class="flex flex-wrap gap-1 mt-1.5 pt-1.5 border-t border-gray-100">
                    <span v-if="searchQuery" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 bg-blue-100 text-blue-700 rounded text-[8px]">
                        "{{ searchQuery.length > 15 ? searchQuery.substring(0, 15) + '...' : searchQuery }}"
                        <button @click="searchQuery = ''" class="hover:text-red-600 ml-0.5 font-bold">×</button>
                    </span>
                    <span v-if="selectedGuard !== 'all'" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 bg-purple-100 text-purple-700 rounded text-[8px]">
                        {{ selectedGuard }}
                        <button @click="selectedGuard = 'all'" class="hover:text-red-600 ml-0.5 font-bold">×</button>
                    </span>
                </div>
            </div>

            <!-- Notification -->
            <div v-if="notification.show" 
                 class="p-4 rounded-lg"
                 :class="notification.type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200'">
                <div class="flex items-center">
                    <svg v-if="notification.type === 'success'" class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg v-else class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ notification.message }}
                </div>
            </div>

            <!-- Permission Groups - Compact Cards -->
            <div v-if="groupedPermissions.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div 
                    v-for="group in groupedPermissions" 
                    :key="group.name" 
                    class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow transition-all duration-200 overflow-hidden"
                >
                    <!-- Group Header - selalu terlihat -->
                    <div class="p-3 bg-gradient-to-r from-gray-50 to-white border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-1 h-8 bg-blue-500 rounded-full"></div>
                                <div>
                                    <h3 class="font-medium text-gray-900">{{ group.name }}</h3>
                                    <p class="text-[10px] text-gray-500">{{ group.count }} permissions</p>
                                </div>
                            </div>
                            <Button 
                                variant="ghost" 
                                size="sm"
                                @click.stop="openCreateDialog(group.name)"
                                class="h-6 w-6 p-0 rounded-full hover:bg-blue-50 hover:text-blue-600"
                                title="Add permission"
                            >
                                <Plus class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                    </div>

                    <!-- Permissions List - selalu terlihat -->
                    <div class="p-2 bg-white divide-y divide-gray-100">
                        <div 
                            v-for="permission in group.permissions.slice(0, 3)" 
                            :key="permission.id"
                            class="py-2 px-1 hover:bg-gray-50 rounded cursor-pointer transition-colors"
                            @click="openDetailDialog(permission)"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-1.5 mb-0.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="{
                                            'bg-blue-500': getAction(permission.name).toLowerCase().includes('view'),
                                            'bg-green-500': getAction(permission.name).toLowerCase().includes('create'),
                                            'bg-yellow-500': getAction(permission.name).toLowerCase().includes('edit') || getAction(permission.name).toLowerCase().includes('update'),
                                            'bg-red-500': getAction(permission.name).toLowerCase().includes('delete'),
                                            'bg-purple-500': getAction(permission.name).toLowerCase().includes('manage'),
                                            'bg-gray-500': true
                                        }"></span>
                                        <span class="text-[10px] font-medium text-gray-700">{{ getAction(permission.name) }}</span>
                                        <span class="text-[8px] text-gray-400 bg-gray-100 px-1 py-0.5 rounded">
                                            {{ permission.guard_name }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-600 truncate">{{ permission.name }}</p>
                                </div>
                                <div class="flex gap-0.5 ml-1">
                                    <button 
                                        class="p-1 rounded hover:bg-blue-50 text-gray-400 hover:text-blue-600"
                                        @click.stop="openEditDialog(permission)"
                                        title="Edit"
                                    >
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button 
                                        class="p-1 rounded hover:bg-red-50 text-gray-400 hover:text-red-600"
                                        @click.stop="deletePermission(permission)"
                                        title="Delete"
                                    >
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Show more indicator -->
                        <div v-if="group.permissions.length > 3" class="pt-2 text-center">
                            <button 
                                @click="toggleGroup(group.name)"
                                class="text-[9px] text-blue-600 hover:text-blue-800 font-medium flex items-center justify-center gap-1 w-full py-1"
                            >
                                <span>+{{ group.permissions.length - 3 }} more permissions</span>
                                <ChevronDown class="h-3 w-3" :class="{ 'rotate-180': expandedGroups.has(group.name) }" />
                            </button>
                        </div>

                        <!-- Expanded permissions (if any) -->
                        <div v-if="expandedGroups.has(group.name) && group.permissions.length > 3" class="pt-1 space-y-2 border-t border-gray-100 mt-2">
                            <div 
                                v-for="permission in group.permissions.slice(3)" 
                                :key="permission.id"
                                class="py-2 px-1 hover:bg-gray-50 rounded cursor-pointer"
                                @click="openDetailDialog(permission)"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5 mb-0.5">
                                            <span class="w-1.5 h-1.5 rounded-full" :class="{
                                                'bg-blue-500': getAction(permission.name).toLowerCase().includes('view'),
                                                'bg-green-500': getAction(permission.name).toLowerCase().includes('create'),
                                                'bg-yellow-500': getAction(permission.name).toLowerCase().includes('edit') || getAction(permission.name).toLowerCase().includes('update'),
                                                'bg-red-500': getAction(permission.name).toLowerCase().includes('delete'),
                                                'bg-purple-500': getAction(permission.name).toLowerCase().includes('manage'),
                                                'bg-gray-500': true
                                            }"></span>
                                            <span class="text-[10px] font-medium text-gray-700">{{ getAction(permission.name) }}</span>
                                            <span class="text-[8px] text-gray-400 bg-gray-100 px-1 py-0.5 rounded">
                                                {{ permission.guard_name }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-gray-600 truncate">{{ permission.name }}</p>
                                    </div>
                                    <div class="flex gap-0.5 ml-1">
                                        <button 
                                            class="p-1 rounded hover:bg-blue-50 text-gray-400 hover:text-blue-600"
                                            @click.stop="openEditDialog(permission)"
                                        >
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                        <button 
                                            class="p-1 rounded hover:bg-red-50 text-gray-400 hover:text-red-600"
                                            @click.stop="deletePermission(permission)"
                                        >
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="text-center py-12">
                <Card>
                    <CardContent class="pt-12 pb-12">
                        <div class="flex flex-col items-center justify-center">
                            <div class="p-3 bg-gray-100 rounded-full mb-4">
                                <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">
                                {{ searchQuery || selectedGuard !== 'all' ? 'No matching permissions' : 'No permissions found' }}
                            </h3>
                            <p class="text-sm text-gray-500 mb-4">
                                {{ searchQuery || selectedGuard !== 'all' 
                                    ? 'Try adjusting your search or filter to find what you\'re looking for.' 
                                    : 'Get started by creating your first permission.' }}
                            </p>
                            <div class="flex gap-3">
                                <Button 
                                    v-if="searchQuery || selectedGuard !== 'all'"
                                    variant="outline" 
                                    @click="clearFilters"
                                >
                                    <X class="w-4 h-4 mr-2" />
                                    Clear Filters
                                </Button>
                                <Button 
                                    v-else
                                    @click="openCreateDialog()"
                                >
                                    <Plus class="w-4 h-4 mr-2" />
                                    Create First Permission
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Create/Edit Dialog -->
        <Dialog :open="showCreateDialog" @update:open="closeDialog">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ editingPermission ? 'Edit Permission' : 'Create New Permission' }}</DialogTitle>
                    <DialogDescription>
                        {{ editingPermission ? 'Update permission name' : 'Add a new permission to the system' }}
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitForm" class="space-y-4">
                    <div class="space-y-2">
                        <Label for="name">Permission Name</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            placeholder="e.g., view users, create posts, edit articles"
                            required
                        />
                        <p class="text-xs text-gray-500">
                            Format: "action resource" (e.g., view users, create posts, delete comments)
                        </p>
                        <p v-if="form.errors.name" class="text-sm text-red-500">
                            {{ form.errors.name }}
                        </p>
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
                            {{ form.processing ? 'Saving...' : (editingPermission ? 'Update Permission' : 'Create Permission') }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Detail Dialog -->
        <Dialog :open="showDetailDialog" @update:open="closeDetailDialog">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader v-if="selectedPermission">
                    <DialogTitle>Permission Details</DialogTitle>
                    <DialogDescription>Complete information about this permission</DialogDescription>
                </DialogHeader>

                <div v-if="selectedPermission" class="space-y-4">
                    <div class="space-y-3">
                        <div class="grid grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <span class="text-sm font-medium text-gray-500">ID:</span>
                            <span class="text-sm col-span-2 font-mono">{{ selectedPermission.id }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <span class="text-sm font-medium text-gray-500">Name:</span>
                            <span class="text-sm col-span-2 font-semibold">{{ selectedPermission.name }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <span class="text-sm font-medium text-gray-500">Guard:</span>
                            <span class="text-sm col-span-2">
                                <Badge variant="outline">{{ selectedPermission.guard_name }}</Badge>
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <span class="text-sm font-medium text-gray-500">Action:</span>
                            <span class="text-sm col-span-2">
                                <Badge :class="getActionBadgeColor(getAction(selectedPermission.name))">
                                    {{ getAction(selectedPermission.name) }}
                                </Badge>
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <span class="text-sm font-medium text-gray-500">Resource:</span>
                            <span class="text-sm col-span-2">
                                {{ selectedPermission.name.split(' ').slice(1).join(' ') || '-' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-2 border-b border-gray-100">
                            <span class="text-sm font-medium text-gray-500">Created:</span>
                            <span class="text-sm col-span-2">{{ formatDate(selectedPermission.created_at) }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 py-2">
                            <span class="text-sm font-medium text-gray-500">Updated:</span>
                            <span class="text-sm col-span-2">{{ formatDate(selectedPermission.updated_at) }}</span>
                        </div>
                    </div>

                    <DialogFooter class="gap-2">
                        <Button variant="outline" @click="openEditDialog(selectedPermission); closeDetailDialog()">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit
                        </Button>
                        <Button variant="destructive" @click="deletePermission(selectedPermission); closeDetailDialog()">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Delete
                        </Button>
                        <Button variant="ghost" @click="closeDetailDialog">
                            Close
                        </Button>
                    </DialogFooter>
                </div>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>