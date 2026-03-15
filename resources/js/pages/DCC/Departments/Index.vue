<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { usePage } from '@inertiajs/vue3';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
    DropdownMenuCheckboxItem,
} from '@/components/ui/dropdown-menu';
import { 
    Search, 
    Plus, 
    Pencil, 
    Trash2, 
    X, 
    Eye,
    Filter,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Loader2
} from 'lucide-vue-next';
import { toast } from 'sonner';

interface Department {
    id: number;
    dept_name: string;
    emails: string[];
    created_by: number;
    updated_by: number | null;
    created_at: string;
    updated_at: string;
    creator?: {
        id: number;
        name: string;
    };
    updater?: {
        id: number;
        name: string;
    };
}

interface Props {
    departments: {
        data: Department[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
        links: any[];
        prev_page_url?: string | null;
        next_page_url?: string | null;
    };
    filters: {
        search?: string;
        trashed?: string;
    };
    flash?: {
        success?: string;
        error?: string;
    };
}

const props = defineProps<Props>();

// Tampilkan flash messages
if (props.flash?.success) {
    toast.success(props.flash.success);
}
if (props.flash?.error) {
    toast.error(props.flash.error);
}

// Form untuk create/edit
const form = useForm({
    dept_name: '',
    emails: [] as string[],
});

// State untuk dialog
const isCreateDialogOpen = ref(false);
const isEditDialogOpen = ref(false);
const isDeleteDialogOpen = ref(false);
const isViewDialogOpen = ref(false);
const selectedDepartment = ref<Department | null>(null);
const emailInput = ref('');
const emails = ref<string[]>([]);

// State untuk search dan filter
const searchInput = ref(props.filters.search || '');
const trashedFilter = ref(props.filters.trashed || '');
const isFilterMenuOpen = ref(false);

// State untuk column toggle
const visibleColumns = ref({
    no: true,
    dept_name: true,
    emails: true,
    created_by: true,
    updated_by: false,
    created_at: false,
    updated_at: true,
});

let searchTimeout: any = null;

// Breadcrumbs
const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Departments', href: '/dcc/departments' },
];

// Handle search
const handleSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            '/dcc/departments',
            { 
                search: searchInput.value,
                trashed: trashedFilter.value 
            },
            { preserveState: true, replace: true }
        );
    }, 500);
};

const clearSearch = () => {
    searchInput.value = '';
    handleSearch();
};

// Handle filter
const applyFilter = (value: string) => {
    trashedFilter.value = value;
    router.get(
        '/dcc/departments',
        { 
            search: searchInput.value,
            trashed: value 
        },
        { preserveState: true, replace: true }
    );
    isFilterMenuOpen.value = false;
};

const clearFilters = () => {
    searchInput.value = '';
    trashedFilter.value = '';
    router.get('/dcc/departments', {}, { preserveState: true, replace: true });
    isFilterMenuOpen.value = false;
};

// Handle dialog close
const handleDialogClose = (open: boolean) => {
    if (!open) {
        isCreateDialogOpen.value = false;
        isEditDialogOpen.value = false;
        setTimeout(() => {
            if (!isCreateDialogOpen.value && !isEditDialogOpen.value) {
                form.reset();
                emails.value = [];
                emailInput.value = '';
                form.clearErrors();
            }
        }, 200);
    }
};

// Handle create
const openCreateDialog = () => {
    form.reset();
    emails.value = [];
    emailInput.value = '';
    form.clearErrors();
    isCreateDialogOpen.value = true;
};

const handleCreate = () => {
    if (emails.value.length === 0) {
        toast.error('Please add at least one email');
        return;
    }
    
    form.emails = emails.value;
    form.post('/dcc/departments', {
        onSuccess: () => {
            toast.success('Department created successfully');
            isCreateDialogOpen.value = false;
            form.reset();
            emails.value = [];
            emailInput.value = '';
        },
        onError: (errors) => {
            toast.error(Object.values(errors).join('\n'));
        },
        preserveScroll: true,
    });
};

// Handle view
const openViewDialog = (department: Department) => {
    selectedDepartment.value = department;
    isViewDialogOpen.value = true;
};

// Handle edit
const openEditDialog = (department: Department) => {
    selectedDepartment.value = department;
    form.dept_name = department.dept_name;
    form.clearErrors();
    
    // Handle emails - konversi ke array
    if (department.emails) {
        if (Array.isArray(department.emails)) {
            emails.value = [...department.emails];
        } else if (typeof department.emails === 'string') {
            const emailStr = department.emails as string;
            if (emailStr.startsWith('[') && emailStr.endsWith(']')) {
                try {
                    const parsed = JSON.parse(emailStr);
                    emails.value = Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    emails.value = emailStr
                        .replace(/[\[\]"]/g, '')
                        .split(',')
                        .map(e => e.trim())
                        .filter(e => e);
                }
            } else {
                emails.value = emailStr
                    .split(',')
                    .map(email => email.trim())
                    .filter(email => email);
            }
        } else {
            emails.value = [];
        }
    } else {
        emails.value = [];
    }
    
    emailInput.value = '';
    isEditDialogOpen.value = true;
};

const handleUpdate = () => {
    if (!selectedDepartment.value) return;
    
    if (emails.value.length === 0) {
        toast.error('Please add at least one email');
        return;
    }
    
    form.emails = emails.value;
    form.put(`/dcc/departments/${selectedDepartment.value.id}`, {
        onSuccess: () => {
            toast.success('Department updated successfully');
            isEditDialogOpen.value = false;
            selectedDepartment.value = null;
            form.reset();
            emails.value = [];
            emailInput.value = '';
        },
        onError: (errors) => {
            toast.error(Object.values(errors).join('\n'));
        },
        preserveScroll: true,
    });
};

// Handle delete
const openDeleteDialog = (department: Department) => {
    selectedDepartment.value = department;
    isDeleteDialogOpen.value = true;
};

const handleDelete = () => {
    if (!selectedDepartment.value) return;
    
    router.delete(`/dcc/departments/${selectedDepartment.value.id}`, {
        onSuccess: () => {
            toast.success('Department deleted successfully');
            isDeleteDialogOpen.value = false;
            selectedDepartment.value = null;
        },
        onError: (errors: any) => {
            toast.error(errors.error || 'Failed to delete department');
        },
        preserveScroll: true,
    });
};

// Handle emails
const addEmail = () => {
    const email = emailInput.value?.trim();
    
    if (!email) {
        toast.error('Please enter an email address');
        return;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        toast.error('Please enter a valid email address');
        return;
    }
    
    if (emails.value.includes(email)) {
        toast.error('Email already exists');
        return;
    }
    
    emails.value.push(email);
    emailInput.value = '';
};

const removeEmail = (index: number) => {
    if (index >= 0 && index < emails.value.length) {
        emails.value.splice(index, 1);
        emails.value = [...emails.value];
    }
};

// Format date
const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

// Pagination - handle both string URL and number page
const goToPage = (page: number | string) => {
    if (typeof page === 'number') {
        router.get(`/dcc/departments?page=${page}`, {
            search: searchInput.value,
            trashed: trashedFilter.value
        }, { preserveState: true, preserveScroll: true });
    } else if (page) {
        router.get(page, {}, { preserveState: true, preserveScroll: true });
    }
};

// Generate page numbers untuk pagination
const pageNumbers = computed(() => {
    const current = props.departments.current_page;
    const last = props.departments.last_page;
    const delta = 2;
    const range = [];
    const rangeWithDots = [];
    let l;

    for (let i = 1; i <= last; i++) {
        if (i === 1 || i === last || (i >= current - delta && i <= current + delta)) {
            range.push(i);
        }
    }

    range.forEach((i) => {
        if (l) {
            if (i - l === 2) {
                rangeWithDots.push(l + 1);
            } else if (i - l !== 1) {
                rangeWithDots.push('...');
            }
        }
        rangeWithDots.push(i);
        l = i;
    });

    return rangeWithDots;
});

const page = usePage();

// Computed untuk cek apakah ada filter aktif
const hasActiveFilters = computed(() => {
    return searchInput.value !== '' || trashedFilter.value !== '';
});

// Cek permissions dari props atau page
const permissions = computed(() => {
    return (page.props.auth?.permissions as string[]) || [];
});

const canCreate = computed(() => {
    return permissions.value.includes('create departments');
});

const canEdit = computed(() => {
    return permissions.value.includes('edit departments');
});

const canDelete = computed(() => {
    return permissions.value.includes('delete departments');
});

const canView = computed(() => {
    return permissions.value.includes('view departments');
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="props.title || 'Department'" />

        <div class="flex-1 space-y-4 p-4 md:p-8 pt-6">
            <!-- Header dengan Title dan Actions -->
            <div class="flex items-center justify-between">
                <h2 class="text-3xl font-bold tracking-tight">Departments</h2>
                <div class="flex items-center gap-2">
                    <Button v-if="canCreate" @click="openCreateDialog">
                        <Plus class="mr-2 h-4 w-4" />
                        Add Department
                    </Button>
                </div>
            </div>

            <!-- Filter Card Custom -->
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm">
                
                <!-- Filter Content -->
                <div class="p-3">
                    <div class="flex flex-wrap items-center gap-2 w-full">
                        <!-- Search - Full width on mobile, flexible on desktop -->
                        <div class="relative flex-1 min-w-[200px]">
                            <Search class="absolute left-2 top-1/2 transform -translate-y-1/2 h-3.5 w-3.5 text-gray-400" />
                            <Input
                                v-model="searchInput"
                                placeholder="Search by department name..."
                                class="pl-7 pr-7 h-8 text-xs w-full"
                                @input="handleSearch"
                            />
                            <X
                                v-if="searchInput"
                                class="absolute right-2 top-1/2 transform -translate-y-1/2 h-3.5 w-3.5 cursor-pointer text-gray-400 hover:text-gray-600"
                                @click="clearSearch"
                            />
                        </div>

                        <!-- Filter Dropdown - Trashed Status -->
                        <DropdownMenu v-model:open="isFilterMenuOpen">
                            <DropdownMenuTrigger as-child>
                                <Button variant="outline" class="h-8 px-3 text-xs gap-1.5">
                                    <Filter class="h-3.5 w-3.5" />
                                    <span class="hidden sm:inline">Filter</span>
                                    <span class="sm:hidden">Filter</span>
                                    <ChevronDown class="h-3.5 w-3.5 ml-1" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" class="w-48">
                                <DropdownMenuLabel class="text-xs">Filter by Status</DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem @click="applyFilter('')" class="text-xs">
                                    <div class="flex items-center gap-2">
                                        <div class="w-1.5 h-1.5 rounded-full bg-green-500"></div>
                                        All Departments
                                    </div>
                                </DropdownMenuItem>
                                <DropdownMenuItem @click="applyFilter('with_trashed')" class="text-xs">
                                    <div class="flex items-center gap-2">
                                        <div class="w-1.5 h-1.5 rounded-full bg-yellow-500"></div>
                                        With Trashed
                                    </div>
                                </DropdownMenuItem>
                                <DropdownMenuItem @click="applyFilter('only_trashed')" class="text-xs">
                                    <div class="flex items-center gap-2">
                                        <div class="w-1.5 h-1.5 rounded-full bg-red-500"></div>
                                        Only Trashed
                                    </div>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <!-- Columns Toggle -->
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button variant="outline" class="h-8 px-3 text-xs gap-1.5">
                                    <Eye class="h-3.5 w-3.5" />
                                    <span class="hidden sm:inline">Columns</span>
                                    <span class="sm:hidden">Col</span>
                                    <ChevronDown class="h-3.5 w-3.5 ml-1" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" class="w-48">
                                <DropdownMenuLabel class="text-xs">Show/Hide Columns</DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.no"
                                    class="text-xs"
                                >
                                    No
                                </DropdownMenuCheckboxItem>
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.dept_name"
                                    class="text-xs"
                                >
                                    Department Name
                                </DropdownMenuCheckboxItem>
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.emails"
                                    class="text-xs"
                                >
                                    Emails
                                </DropdownMenuCheckboxItem>
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.created_by"
                                    class="text-xs"
                                >
                                    Created By
                                </DropdownMenuCheckboxItem>
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.updated_by"
                                    class="text-xs"
                                >
                                    Updated By
                                </DropdownMenuCheckboxItem>
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.created_at"
                                    class="text-xs"
                                >
                                    Created At
                                </DropdownMenuCheckboxItem>
                                <DropdownMenuCheckboxItem
                                    v-model:checked="visibleColumns.updated_at"
                                    class="text-xs"
                                >
                                    Updated At
                                </DropdownMenuCheckboxItem>
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <!-- Active Filters Display -->
                        <div class="flex items-center gap-1 ml-auto">
                            <!-- Active filter count badge -->
                            <template v-if="hasActiveFilters">
                                <div class="flex items-center gap-1 text-[10px] bg-blue-50 text-blue-700 px-2 py-1 rounded-md border border-blue-200">
                                    <span class="font-medium">{{ 
                                        (searchInput ? 1 : 0) + 
                                        (trashedFilter ? 1 : 0) 
                                    }} active</span>
                                </div>
                                
                                <!-- Clear All Button -->
                                <Button 
                                    variant="ghost" 
                                    size="sm"
                                    @click="clearFilters"
                                    class="h-7 px-2 text-xs text-red-600 hover:text-red-700 hover:bg-red-50"
                                >
                                    <X class="h-3.5 w-3.5 mr-1" />
                                    Clear
                                </Button>
                            </template>

                            <!-- Apply/Search Button (optional) -->
                            <Button 
                                variant="default" 
                                size="sm"
                                @click="handleSearch"
                                class="h-7 px-3 text-xs bg-blue-600 hover:bg-blue-700 text-white"
                            >
                                <Search class="h-3.5 w-3.5 mr-1" />
                                Search
                            </Button>
                        </div>
                    </div>

                    <!-- Active Filters Tags -->
                    <div v-if="hasActiveFilters" class="flex flex-wrap items-center gap-1.5 mt-2 pt-2 border-t border-gray-100">
                        <span class="text-[10px] text-gray-500 mr-1">Active:</span>
                        
                        <!-- Search filter badge -->
                        <span v-if="searchInput" class="inline-flex items-center gap-1 px-2 py-0.5 bg-gray-100 text-gray-700 rounded-md text-[10px]">
                            <Search class="h-3 w-3" />
                            "{{ searchInput }}"
                            <X class="h-3 w-3 cursor-pointer hover:text-red-600" @click="clearSearch" />
                        </span>

                        <!-- Trashed filter badge -->
                        <span v-if="trashedFilter" class="inline-flex items-center gap-1 px-2 py-0.5 bg-gray-100 text-gray-700 rounded-md text-[10px]">
                            <span class="w-1.5 h-1.5 rounded-full" :class="{
                                'bg-yellow-500': trashedFilter === 'with_trashed',
                                'bg-red-500': trashedFilter === 'only_trashed'
                            }"></span>
                            {{ trashedFilter === 'with_trashed' ? 'With Trashed' : 'Only Trashed' }}
                            <X class="h-3 w-3 cursor-pointer hover:text-red-600" @click="trashedFilter = ''; handleSearch()" />
                        </span>
                    </div>
                </div>
            </div>

            <!-- Table Card dengan Pagination Terintegrasi -->
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                <!-- Header -->
                <div class="px-4 py-3 border-b bg-gradient-to-r from-gray-50 to-white flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-800">Departments List</h3>
                    <span class="text-xs text-gray-500">Total: {{ departments.total }} departments</span>
                </div>
                
                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px]">
                        <thead class="bg-gray-50 border-y border-gray-200">
                            <tr>
                                <th v-if="visibleColumns.no" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider w-[50px]">No</th>
                                <th v-if="visibleColumns.dept_name" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Department Name</th>
                                <th v-if="visibleColumns.emails" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Emails</th>
                                <th v-if="visibleColumns.created_by" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Created By</th>
                                <th v-if="visibleColumns.updated_by" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Updated By</th>
                                <th v-if="visibleColumns.created_at" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Created At</th>
                                <th v-if="visibleColumns.updated_at" class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Updated At</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-if="departments.data.length === 0">
                                <td :colspan="8" class="px-4 py-10 text-center">
                                    <div v-if="canCreate" class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 21v-4H7v4" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9h6" />
                                        </svg>
                                        <h3 class="text-sm font-medium text-gray-900 mb-1">No departments found</h3>
                                        <p class="text-xs text-gray-500 mb-3">Get started by creating a new department.</p>
                                        <button @click="openCreateDialog" class="px-3 py-1.5 text-xs border border-blue-600 text-blue-600 rounded-md hover:bg-blue-50 transition-colors">
                                            Create New Department
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-for="(department, index) in departments.data" :key="department.id" class="hover:bg-gray-50 transition-colors">
                                <td v-if="visibleColumns.no" class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ departments.from + index }}
                                </td>
                                <td v-if="visibleColumns.dept_name" class="px-4 py-3">
                                    <div class="text-xs font-medium text-gray-800">{{ department.dept_name }}</div>
                                </td>
                                <td v-if="visibleColumns.emails" class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1 max-w-[250px]">
                                        <template v-if="department.emails && department.emails.length">
                                            <template v-if="Array.isArray(department.emails)">
                                                <span v-for="email in department.emails" :key="email" 
                                                    class="px-1.5 py-0.5 bg-gray-100 text-gray-800 rounded text-[10px] truncate max-w-[150px]" 
                                                    :title="email">
                                                    {{ email }}
                                                </span>
                                            </template>
                                            <template v-else-if="typeof department.emails === 'string'">
                                                <template v-if="department.emails.startsWith('[')">
                                                    <span v-for="email in JSON.parse(department.emails)" :key="email" 
                                                        class="px-1.5 py-0.5 bg-gray-100 text-gray-800 rounded text-[10px] truncate max-w-[150px]"
                                                        :title="email">
                                                        {{ email }}
                                                    </span>
                                                </template>
                                                <template v-else>
                                                    <span v-for="email in department.emails.split(',')" :key="email" 
                                                        class="px-1.5 py-0.5 bg-gray-100 text-gray-800 rounded text-[10px] truncate max-w-[150px]"
                                                        :title="email.trim()">
                                                        {{ email.trim() }}
                                                    </span>
                                                </template>
                                            </template>
                                        </template>
                                        <span v-else class="text-xs text-gray-400">-</span>
                                    </div>
                                </td>
                                <td v-if="visibleColumns.created_by" class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ department.creator?.name || '-' }}
                                </td>
                                <td v-if="visibleColumns.updated_by" class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ department.updater?.name || '-' }}
                                </td>
                                <td v-if="visibleColumns.created_at" class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ formatDate(department.created_at) }}
                                </td>
                                <td v-if="visibleColumns.updated_at" class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">
                                    {{ formatDate(department.updated_at) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        <button 
                                            class="h-7 w-7 rounded-md hover:bg-blue-50 hover:text-blue-600 flex items-center justify-center" 
                                            @click="openViewDialog(department)" 
                                            title="View"
                                        >
                                            <Eye class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- Tombol Edit hanya muncul jika user punya permission edit -->
                                        <button 
                                            v-if="canEdit"
                                            class="h-7 w-7 rounded-md hover:bg-green-50 hover:text-green-600 flex items-center justify-center" 
                                            @click="openEditDialog(department)" 
                                            title="Edit"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- Tombol Delete hanya muncul jika user punya permission delete -->
                                        <button 
                                            v-if="canDelete"
                                            class="h-7 w-7 rounded-md hover:bg-red-50 hover:text-red-600 flex items-center justify-center" 
                                            @click="openDeleteDialog(department)" 
                                            title="Delete"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination - Terintegrasi dalam Card -->
                <div v-if="departments.last_page > 1" class="px-4 py-3 border-t border-gray-200 bg-gray-50">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="text-xs text-gray-600">
                            Showing <span class="font-medium">{{ departments.from }}</span> to <span class="font-medium">{{ departments.to }}</span> of <span class="font-medium">{{ departments.total }}</span> entries
                        </div>
                        
                        <div class="flex items-center gap-1">
                            <!-- Previous Button -->
                            <button 
                                :disabled="!departments.prev_page_url"
                                @click="goToPage(departments.current_page - 1)"
                                class="h-7 px-2.5 text-xs border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed flex items-center"
                            >
                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                </svg>
                                Prev
                            </button>

                            <!-- Page Numbers -->
                            <div class="flex items-center gap-1">
                                <template v-for="(page, index) in pageNumbers" :key="index">
                                    <button 
                                        v-if="page !== '...'"
                                        :class="{
                                            'bg-blue-600 text-white hover:bg-blue-700': page === departments.current_page,
                                            'border border-gray-300 hover:bg-gray-50': page !== departments.current_page
                                        }"
                                        @click="goToPage(page as number)"
                                        class="h-7 w-7 rounded-md text-xs font-medium transition-colors"
                                    >
                                        {{ page }}
                                    </button>
                                    <span v-else class="px-1.5 text-gray-500 text-xs">...</span>
                                </template>
                            </div>

                            <!-- Next Button -->
                            <button 
                                :disabled="!departments.next_page_url"
                                @click="goToPage(departments.current_page + 1)"
                                class="h-7 px-2.5 text-xs border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed flex items-center"
                            >
                                Next
                                <svg class="w-3.5 h-3.5 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Dialog -->
        <Dialog :open="isCreateDialogOpen || isEditDialogOpen" @update:open="handleDialogClose">
            <DialogContent class="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle>{{ isEditDialogOpen ? 'Edit' : 'Create' }} Department</DialogTitle>
                    <DialogDescription>
                        {{ isEditDialogOpen ? 'Update department information' : 'Add a new department to the system' }}
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="isEditDialogOpen ? handleUpdate() : handleCreate()">
                    <div class="grid gap-4 py-4">
                        <!-- Department Name -->
                        <div class="grid gap-2">
                            <label class="text-sm font-medium">Dept Name</label>
                            <Input
                                id="dept_name"
                                v-model="form.dept_name"
                                placeholder="Enter department name"
                                :disabled="form.processing"
                                autocomplete="off"
                            />
                            <span v-if="form.errors.dept_name" class="text-sm text-red-600">
                                {{ form.errors.dept_name }}
                            </span>
                        </div>

                        <!-- Email Tags Input -->
                        <div class="grid gap-2">
                            <label class="text-sm font-medium">Email</label>
                            <div class="flex gap-2">
                                <Input
                                    v-model="emailInput"
                                    placeholder="Enter email and press Add"
                                    type="email"
                                    class="flex-1"
                                    @keyup.enter="addEmail"
                                    :disabled="form.processing"
                                />
                                <Button 
                                    type="button" 
                                    variant="outline" 
                                    @click="addEmail"
                                    :disabled="!emailInput || form.processing"
                                >
                                    Add
                                </Button>
                            </div>
                            
                            <!-- Email Badges Container -->
                            <div v-if="emails.length > 0" class="flex flex-wrap gap-2 mt-3 p-2 border rounded-md bg-muted/30">
                                <Badge
                                    v-for="(email, index) in emails"
                                    :key="index"
                                    variant="secondary"
                                    class="flex items-center gap-1 py-1 pl-2 pr-1 text-xs"
                                >
                                    <span class="max-w-[150px] truncate">{{ email }}</span>
                                    <button
                                        type="button"
                                        class="ml-1 rounded-full hover:bg-red-100 p-0.5 transition-colors"
                                        @click="removeEmail(index)"
                                        :disabled="form.processing"
                                    >
                                        <X class="h-3 w-3 text-red-600" />
                                    </button>
                                </Badge>
                            </div>
                            
                            <span v-if="form.errors.emails" class="text-sm text-red-600">
                                {{ form.errors.emails }}
                            </span>
                            
                            <span v-if="emails.length === 0" class="text-sm text-muted-foreground">
                                No emails added yet.
                            </span>
                        </div>
                    </div>
                    
                    <DialogFooter>
                        <Button 
                            type="submit" 
                            :disabled="form.processing || !form.dept_name"
                        >
                            <Loader2 v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            {{ form.processing ? 'Saving...' : 'Save' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- View Dialog -->
        <Dialog :open="isViewDialogOpen" @update:open="isViewDialogOpen = false">
            <DialogContent class="sm:max-w-[425px]">
                <DialogHeader>
                    <DialogTitle>Department Details</DialogTitle>
                    <DialogDescription>
                        Detailed information about the department
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-4">
                    <div class="grid grid-cols-3 items-start gap-4">
                        <span class="text-sm font-medium">Dept Name:</span>
                        <span class="col-span-2">{{ selectedDepartment?.dept_name }}</span>
                    </div>
                    <div class="grid grid-cols-3 items-start gap-4">
                        <span class="text-sm font-medium">Emails:</span>
                        <div class="col-span-2">
                            <div class="flex flex-wrap gap-1">
                                <template v-if="selectedDepartment?.emails && selectedDepartment.emails.length">
                                    <template v-if="Array.isArray(selectedDepartment.emails)">
                                        <Badge
                                            v-for="email in selectedDepartment.emails"
                                            :key="email"
                                            variant="secondary"
                                            class="text-xs whitespace-normal break-all"
                                        >
                                            {{ email }}
                                        </Badge>
                                    </template>
                                    <template v-else-if="typeof selectedDepartment.emails === 'string'">
                                        <template v-if="selectedDepartment.emails.startsWith('[')">
                                            <Badge
                                                v-for="email in JSON.parse(selectedDepartment.emails)"
                                                :key="email"
                                                variant="secondary"
                                                class="text-xs whitespace-normal break-all"
                                            >
                                                {{ email }}
                                            </Badge>
                                        </template>
                                        <template v-else>
                                            <Badge
                                                v-for="email in selectedDepartment.emails.split(',')"
                                                :key="email"
                                                variant="secondary"
                                                class="text-xs whitespace-normal break-all"
                                            >
                                                {{ email.trim() }}
                                            </Badge>
                                        </template>
                                    </template>
                                </template>
                                <span v-else class="text-muted-foreground">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <AlertDialog :open="isDeleteDialogOpen" @update:open="isDeleteDialogOpen = $event">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Are you absolutely sure?</AlertDialogTitle>
                    <AlertDialogDescription>
                        This action cannot be undone. This will permanently delete the department
                        <span class="font-bold">{{ selectedDepartment?.dept_name }}</span>.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel @click="isDeleteDialogOpen = false">
                        Cancel
                    </AlertDialogCancel>
                    <AlertDialogAction
                        @click="handleDelete"
                        class="bg-red-600 hover:bg-red-700"
                    >
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppLayout>
</template>