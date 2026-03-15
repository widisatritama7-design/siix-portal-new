<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { Label } from '@/components/ui/label';
import { Search, X, Plus, Eye, Pencil, Trash2, CheckCircle } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

const page = usePage();

const props = defineProps<{
    submissions: any;
    stats: any;
    departments: any[];
    filters: any;
    permissions?: {
        can_create?: boolean;
        can_edit?: boolean;
        can_delete?: boolean;
        can_view?: boolean;
    };
}>();

// Permission checking
const permissions = computed(() => {
    // Cek dari props.permissions dulu (dikirim dari controller)
    if (props.permissions) {
        return props.permissions;
    }
    
    // Fallback ke page.props.auth.permissions
    const userPermissions = (page.props.auth?.permissions as string[]) || [];
    return {
        can_create: userPermissions.includes('create submissions'),
        can_edit: userPermissions.includes('edit submissions'),
        can_delete: userPermissions.includes('delete submissions'),
        can_view: userPermissions.includes('view submissions'),
    };
});

const canCreate = computed(() => permissions.value.can_create);
const canEdit = computed(() => permissions.value.can_edit);
const canDelete = computed(() => permissions.value.can_delete);
const canView = computed(() => permissions.value.can_view);

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Submissions', href: '/dcc/submissions' },
];

// Modal states
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showViewModal = ref(false);
const showDeleteModal = ref(false);
const showReceiveModal = ref(false);
const showDeleteReasonModal = ref(false);
const selectedSubmission = ref<any>(null);
const deleteReason = ref('');

// Filter state
const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');
const dept = ref(props.filters.dept || 'all');

// Form untuk create/edit
const form = useForm({
    id: null,
    description: '',
    revision: '',
    remarks: '',
    received_by: '',
    dept: '',
    pic: '',
    due_date: '',
    category_document: '',
    status: 'Waiting Received',
    status_distribute: 'Waiting Distribute',
    emails: [] as string[],
    documentation: null as File | null,
});

// Form untuk receive
const receiveForm = useForm({
    status: '',
    reason: '',
});

const emailInput = ref('');
const previewUrl = ref<string | null>(null);

// Selected items untuk bulk actions
const selectedItems = ref<number[]>([]);

// Notification state
const notification = ref({
    show: false,
    type: 'success',
    message: ''
});

// Apply filters
const applyFilters = () => {
    router.get('/dcc/submissions', {
        search: search.value,
        status: status.value !== 'all' ? status.value : null,
        dept: dept.value !== 'all' ? dept.value : null,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Reset filters
const resetFilters = () => {
    search.value = '';
    status.value = 'all';
    dept.value = 'all';
    applyFilters();
};

// Format date
const formatDate = (date: string) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

// Get status badge variant
const getStatusBadge = (status: string) => {
    const variants: Record<string, string> = {
        'Waiting Received': 'bg-yellow-100 text-yellow-800 border-yellow-200',
        'Received': 'bg-blue-100 text-blue-800 border-blue-200',
        'Rejected': 'bg-red-100 text-red-800 border-red-200',
        'Completed': 'bg-green-100 text-green-800 border-green-200',
    };
    return variants[status] || 'bg-gray-100 text-gray-800 border-gray-200';
};

// Get distribute badge variant
const getDistributeBadge = (status: string) => {
    if (!status) return 'bg-gray-100 text-gray-800 border-gray-200';
    return status === 'Waiting Distribute' 
        ? 'bg-orange-100 text-orange-800 border-orange-200' 
        : 'bg-teal-100 text-teal-800 border-teal-200';
};

// Check if overdue
const isOverdue = (dueDate: string, submissionStatus: string) => {
    if (!dueDate || submissionStatus !== 'Waiting Received') return false;
    return new Date(dueDate) < new Date();
};

// Email functions
const addEmail = () => {
    if (emailInput.value && !form.emails.includes(emailInput.value)) {
        form.emails = [...form.emails, emailInput.value];
        emailInput.value = '';
    }
};

const removeEmail = (email: string) => {
    form.emails = form.emails.filter(e => e !== email);
};

// File handling
const handleFileChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.documentation = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

// Show notification
const showNotification = (type: 'success' | 'error', message: string) => {
    notification.value = { show: true, type, message };
    setTimeout(() => {
        notification.value.show = false;
    }, 3000);
};

// Open modals
const openCreateModal = () => {
    if (!canCreate.value) return;
    form.reset();
    form.clearErrors();
    previewUrl.value = null;
    emailInput.value = '';
    showCreateModal.value = true;
};

const openEditModal = (submission: any) => {
    if (!canEdit.value) return;
    selectedSubmission.value = submission;
    form.id = submission.id;
    form.description = submission.description;
    form.revision = submission.revision || '';
    form.remarks = submission.remarks || '';
    form.received_by = submission.received_by || '';
    form.dept = submission.dept || '';
    form.pic = submission.pic || '';
    form.due_date = submission.due_date || '';
    form.category_document = submission.category_document || '';
    form.status = submission.status;
    form.status_distribute = submission.status_distribute;
    form.emails = submission.emails || [];
    previewUrl.value = submission.documentation 
        ? `/storage/${submission.documentation}` 
        : null;
    showEditModal.value = true;
};

const openViewModal = (submission: any) => {
    if (!canView.value) return;
    selectedSubmission.value = submission;
    showViewModal.value = true;
};

const openDeleteModal = (submission: any) => {
    if (!canDelete.value) return;
    selectedSubmission.value = submission;
    showDeleteModal.value = true;
};

const openReceiveModal = (submission: any) => {
    if (!canEdit.value) return;
    selectedSubmission.value = submission;
    receiveForm.status = '';
    receiveForm.reason = '';
    showReceiveModal.value = true;
};

const openDeleteWithReasonModal = (submission: any) => {
    if (!canDelete.value) return;
    selectedSubmission.value = submission;
    deleteReason.value = '';
    showDeleteReasonModal.value = true;
};

const closeModals = () => {
    showCreateModal.value = false;
    showEditModal.value = false;
    showViewModal.value = false;
    showDeleteModal.value = false;
    showReceiveModal.value = false;
    showDeleteReasonModal.value = false;
    selectedSubmission.value = null;
    form.reset();
    receiveForm.reset();
    previewUrl.value = null;
    emailInput.value = '';
    deleteReason.value = '';
};

// Submit forms
const submitCreate = () => {
    const formData = new FormData();
    Object.keys(form.data()).forEach(key => {
        const value = form.data()[key as keyof typeof form.data];
        if (key === 'documentation' && value instanceof File) {
            formData.append('documentation', value);
        } else if (key === 'emails' && Array.isArray(value)) {
            formData.append('emails', JSON.stringify(value));
        } else if (value !== null && value !== undefined) {
            formData.append(key, String(value));
        }
    });

    router.post('/dcc/submissions', formData, {
        onSuccess: () => {
            closeModals();
            showNotification('success', 'Submission created successfully');
        },
        onError: (errors) => {
            form.errors = errors;
            showNotification('error', 'Failed to create submission');
        },
    });
};

const submitEdit = () => {
    const formData = new FormData();
    formData.append('_method', 'PUT');
    Object.keys(form.data()).forEach(key => {
        const value = form.data()[key as keyof typeof form.data];
        if (key === 'documentation' && value instanceof File) {
            formData.append('documentation', value);
        } else if (key === 'emails' && Array.isArray(value)) {
            formData.append('emails', JSON.stringify(value));
        } else if (value !== null && value !== undefined && key !== 'id') {
            formData.append(key, String(value));
        }
    });

    router.post(`/dcc/submissions/${form.id}`, formData, {
        onSuccess: () => {
            closeModals();
            showNotification('success', 'Submission updated successfully');
        },
        onError: (errors) => {
            form.errors = errors;
            showNotification('error', 'Failed to update submission');
        },
    });
};

const submitDelete = () => {
    if (selectedSubmission.value) {
        router.delete(`/dcc/submissions/${selectedSubmission.value.id}`, {
            onSuccess: () => {
                closeModals();
                showNotification('success', 'Submission deleted successfully');
            },
            onError: () => {
                showNotification('error', 'Failed to delete submission');
            },
        });
    }
};

const submitDeleteWithReason = () => {
    if (selectedSubmission.value && deleteReason.value) {
        router.delete(`/dcc/submissions/${selectedSubmission.value.id}`, {
            data: { reason: deleteReason.value },
            onSuccess: () => {
                closeModals();
                showNotification('success', 'Submission deleted successfully');
            },
            onError: () => {
                showNotification('error', 'Failed to delete submission');
            },
        });
    }
};

const submitReceive = () => {
    if (selectedSubmission.value && receiveForm.status) {
        router.post(`/dcc/submissions/${selectedSubmission.value.id}/update-status`, {
            status: receiveForm.status,
            reason: receiveForm.reason,
        }, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                closeModals();
                showNotification('success', `Submission ${receiveForm.status.toLowerCase()} successfully`);
                router.reload({ only: ['submissions'] });
            },
            onError: () => {
                showNotification('error', 'Failed to process submission');
            },
        });
    }
};

const markAsDistributed = (submission: any) => {
    if (!canEdit.value) return;
    router.post(`/dcc/submissions/${submission.id}/update-status`, {
        status: submission.status,
        status_distribute: 'Distributed'
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            showNotification('success', 'Marked as distributed successfully');
            router.reload({ only: ['submissions'] });
        },
        onError: () => {
            showNotification('error', 'Failed to mark as distributed');
        },
    });
};

// Pagination
const goToPage = (page: number) => {
    router.get(`${props.submissions.path}?page=${page}`, {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Computed
const hasActiveFilters = computed(() => {
    return search.value !== '' || status.value !== 'all' || dept.value !== 'all';
});

const pageNumbers = computed(() => {
    const current = props.submissions.current_page;
    const last = props.submissions.last_page;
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

const isAllSelected = computed(() => {
    return props.submissions.data?.length > 0 && selectedItems.value.length === props.submissions.data.length;
});

// Toggle select all
const toggleSelectAll = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.checked) {
        selectedItems.value = props.submissions.data.map((sub: any) => sub.id);
    } else {
        selectedItems.value = [];
    }
};

// Format due date
const formatDueDate = (sub: any) => {
    if (!sub.due_date) return '-';
    if (!sub.status_distribute) return 'Rejected';
    if (sub.status_distribute === 'Distributed') return 'Distributed';
    
    if (sub.status_distribute === 'Waiting Distribute') {
        const today = new Date();
        const due = new Date(sub.due_date);
        today.setHours(0, 0, 0, 0);
        due.setHours(0, 0, 0, 0);
        
        if (due.toDateString() === today.toDateString()) {
            return 'Today';
        }
        
        const diffTime = due.getTime() - today.getTime();
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays > 0) {
            return `${diffDays} Day${diffDays > 1 ? 's' : ''}`;
        } else if (diffDays < 0) {
            return `Overdue ${Math.abs(diffDays)} Day${Math.abs(diffDays) > 1 ? 's' : ''}`;
        }
    }
    
    return '-';
};

// Class untuk due date
const getDueDateClass = (sub: any) => {
    if (!sub.status_distribute) return 'text-gray-500';
    if (sub.status_distribute === 'Distributed') return 'text-blue-600';
    
    if (sub.status_distribute === 'Waiting Distribute') {
        const today = new Date();
        const due = new Date(sub.due_date);
        today.setHours(0, 0, 0, 0);
        due.setHours(0, 0, 0, 0);
        
        if (due <= today) {
            return 'text-red-600 font-semibold';
        }
        return 'text-green-600';
    }
    
    return 'text-gray-500';
};

// Check if submission is editable (within 24 hours) AND user has edit permission
const isEditable = (sub: any) => {
    if (!canEdit.value) return false;
    const created = new Date(sub.created_at);
    const now = new Date();
    const diffMinutes = Math.floor((now.getTime() - created.getTime()) / (1000 * 60));
    return diffMinutes < 1440;
};

// Bulk actions with permission checks
const bulkReceive = () => {
    if (!canEdit.value || selectedItems.value.length === 0) return;
    
    fetch('/dcc/submissions/bulk-receive', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ ids: selectedItems.value })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', data.message);
            selectedItems.value = [];
            router.reload({ only: ['submissions'] });
        } else {
            showNotification('error', data.message || 'Failed to process bulk receive');
        }
    })
    .catch(() => {
        showNotification('error', 'Failed to process bulk receive');
    });
};

const bulkMarkDistributed = () => {
    if (!canEdit.value || selectedItems.value.length === 0) return;
    
    fetch('/dcc/submissions/bulk-distribute', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ ids: selectedItems.value })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('success', data.message);
            selectedItems.value = [];
            router.reload({ only: ['submissions'] });
        } else {
            showNotification('error', data.message || 'Failed to process bulk distribute');
        }
    })
    .catch(() => {
        showNotification('error', 'Failed to process bulk distribute');
    });
};

const bulkDelete = () => {
    if (!canDelete.value || selectedItems.value.length === 0) return;
    
    if (confirm(`Delete ${selectedItems.value.length} selected items?`)) {
        fetch('/dcc/submissions/bulk-delete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ ids: selectedItems.value })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('success', data.message);
                selectedItems.value = [];
                router.reload({ only: ['submissions'] });
            } else {
                showNotification('error', data.message || 'Failed to process bulk delete');
            }
        })
        .catch(() => {
            showNotification('error', 'Failed to process bulk delete');
        });
    }
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="props.title || 'Submissions'" />

        <!-- Notification -->
        <div v-if="notification.show" 
             class="fixed top-20 right-4 z-50 p-3 rounded-lg shadow-lg transition-all duration-300"
             :class="notification.type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'">
            <div class="flex items-center gap-2">
                <svg v-if="notification.type === 'success'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span class="text-sm">{{ notification.message }}</span>
            </div>
        </div>

        <!-- Main Container -->
        <div class="flex-1 space-y-4 p-4 md:p-8 pt-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <h2 class="text-3xl font-bold tracking-tight">Submissions</h2>
                <Button v-if="canCreate" @click="openCreateModal">
                    <Plus class="mr-2 h-4 w-4" />
                    Add Submission
                </Button>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <!-- Total Submissions -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-md hover:shadow-lg transition-shadow overflow-hidden">
                    <div class="p-3 flex items-center gap-3">
                        <div class="bg-white/20 p-2 rounded-lg backdrop-blur-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-white/80">Total Submissions</div>
                            <div class="text-xl font-bold text-white">{{ props.stats?.total || 0 }}</div>
                            <div class="text-[10px] text-white/60">All time</div>
                        </div>
                    </div>
                </div>

                <!-- Waiting Received -->
                <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-lg shadow-md hover:shadow-lg transition-shadow overflow-hidden">
                    <div class="p-3 flex items-center gap-3">
                        <div class="bg-white/20 p-2 rounded-lg backdrop-blur-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-white/80">Waiting Received</div>
                            <div class="text-xl font-bold text-white">{{ props.stats?.waiting_received || 0 }}</div>
                            <div class="text-[10px] text-white/60">Pending</div>
                        </div>
                    </div>
                </div>

                <!-- Overdue -->
                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow-md hover:shadow-lg transition-shadow overflow-hidden">
                    <div class="p-3 flex items-center gap-3">
                        <div class="bg-white/20 p-2 rounded-lg backdrop-blur-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-white/80">Overdue</div>
                            <div class="text-xl font-bold text-white">{{ props.stats?.overdue || 0 }}</div>
                            <div class="text-[10px] text-white/60">Need attention</div>
                        </div>
                    </div>
                </div>

                <!-- Waiting Distribute -->
                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg shadow-md hover:shadow-lg transition-shadow overflow-hidden">
                    <div class="p-3 flex items-center gap-3">
                        <div class="bg-white/20 p-2 rounded-lg backdrop-blur-sm">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-white/80">Waiting Distribute</div>
                            <div class="text-xl font-bold text-white">{{ props.stats?.waiting_distribute || 0 }}</div>
                            <div class="text-[10px] text-white/60">To be distributed</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Card - Simple Version -->
            <div class="bg-white border border-gray-200 rounded-lg p-3">
                <div class="flex flex-wrap items-center gap-2 w-full">
                    <!-- Search - Full width on mobile, flexible on desktop -->
                    <div class="relative flex-1 min-w-[200px]">
                        <Search class="absolute left-2 top-1/2 transform -translate-y-1/2 h-3.5 w-3.5 text-gray-400" />
                        <Input
                            v-model="search"
                            placeholder="Search submissions..."
                            class="pl-7 pr-7 h-8 text-xs w-full"
                            @keyup.enter="applyFilters"
                        />
                        <X
                            v-if="search"
                            class="absolute right-2 top-1/2 transform -translate-y-1/2 h-3.5 w-3.5 cursor-pointer text-gray-400 hover:text-gray-600"
                            @click="resetFilters"
                        />
                    </div>

                    <!-- Status Filter -->
                    <Select v-model="status" @update:model-value="applyFilters">
                        <SelectTrigger class="w-[110px] h-8 text-xs">
                            <SelectValue placeholder="Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all" class="text-xs">All Status</SelectItem>
                            <SelectItem value="Waiting Received" class="text-xs">Waiting</SelectItem>
                            <SelectItem value="Received" class="text-xs">Received</SelectItem>
                            <SelectItem value="Rejected" class="text-xs">Rejected</SelectItem>
                            <SelectItem value="Completed" class="text-xs">Completed</SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Department Filter -->
                    <Select v-model="dept" @update:model-value="applyFilters">
                        <SelectTrigger class="w-[110px] h-8 text-xs">
                            <SelectValue placeholder="Department" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all" class="text-xs">All Dept</SelectItem>
                            <SelectItem v-for="dept in props.departments" :key="dept.id" :value="dept.id" class="text-xs">
                                {{ dept.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Clear Button -->
                    <Button 
                        v-if="hasActiveFilters"
                        variant="destructive" 
                        size="sm"
                        @click="resetFilters"
                        class="h-8 px-3 text-xs"
                    >
                        <X class="h-3.5 w-3.5 mr-1" />
                        Clear
                    </Button>

                    <!-- Info Total (Right side) -->
                    <div class="text-xs text-gray-500 ml-auto">
                        {{ props.submissions?.total || 0 }} entries
                    </div>
                </div>
            </div>

            <!-- Submissions Table -->
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                <!-- Header with Bulk Actions -->
                <div class="px-4 py-3 border-b bg-gradient-to-r from-gray-50 to-white flex justify-between items-center">
                    <h3 class="text-base font-semibold text-gray-800">Submissions List</h3>
                    
                    <!-- Bulk Actions - Only show if user has edit/delete permissions -->
                    <div class="flex gap-2" v-if="selectedItems.length > 0 && (canEdit || canDelete)">
                        <button 
                            v-if="canEdit"
                            @click="bulkReceive"
                            class="px-3 py-1.5 text-xs bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors flex items-center gap-1"
                        >
                            <CheckCircle class="w-3.5 h-3.5" />
                            Receive ({{ selectedItems.length }})
                        </button>
                        <button 
                            v-if="canEdit"
                            @click="bulkMarkDistributed"
                            class="px-3 py-1.5 text-xs bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors flex items-center gap-1"
                        >
                            <CheckCircle class="w-3.5 h-3.5" />
                            Distribute ({{ selectedItems.length }})
                        </button>
                        <button 
                            v-if="canDelete"
                            @click="bulkDelete"
                            class="px-3 py-1.5 text-xs bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors flex items-center gap-1"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                            Delete ({{ selectedItems.length }})
                        </button>
                    </div>
                </div>
                
                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1400px]">
                        <thead class="bg-gray-50 border-y border-gray-200">
                            <tr>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider w-8">
                                    <input 
                                        v-if="canEdit || canDelete"
                                        type="checkbox" 
                                        @change="toggleSelectAll"
                                        :checked="isAllSelected"
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    >
                                </th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Category</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Description</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Revision</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Department</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Emails</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">PIC</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Due Date</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Remarks</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Reason</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Received By</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Distribute</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Created By</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                                <th class="px-4 py-2.5 text-left text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="sub in props.submissions.data" :key="sub.id" class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <input 
                                        v-if="canEdit || canDelete"
                                        type="checkbox" 
                                        :value="sub.id"
                                        v-model="selectedItems"
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    >
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ sub.category_document || '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-medium text-gray-800">{{ sub.description }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ sub.revision || '-' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ sub.department?.name || '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1 max-w-[150px]">
                                        <span v-for="email in (sub.emails || [])" :key="email" 
                                            class="px-1.5 py-0.5 bg-gray-100 text-gray-800 rounded text-[10px] truncate max-w-[100px]">
                                            {{ email }}
                                        </span>
                                        <span v-if="!sub.emails?.length" class="text-xs text-gray-400">-</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ sub.pic || '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div :class="getDueDateClass(sub)" class="text-[10px] font-medium">
                                        {{ formatDueDate(sub) }}
                                    </div>
                                    <div class="text-[9px] text-gray-500">{{ formatDate(sub.due_date) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs text-gray-600 block max-w-[100px] truncate" :title="sub.remarks">{{ sub.remarks || '-' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs text-gray-600 block max-w-[100px] truncate" :title="sub.reason">{{ sub.reason || '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ sub.received_by || '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span :class="getStatusBadge(sub.status)" class="px-2 py-0.5 rounded-full text-[10px] font-medium whitespace-nowrap">
                                        {{ sub.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span :class="getDistributeBadge(sub.status_distribute)" class="px-2 py-0.5 rounded-full text-[10px] font-medium whitespace-nowrap">
                                        {{ sub.status_distribute || '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ sub.creator?.name || '-' }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ formatDate(sub.created_at) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex gap-1">
                                        <!-- Mark as Distributed - Only if canEdit -->
                                        <button 
                                            v-if="canEdit && sub.status === 'Received' && sub.status_distribute !== 'Distributed'"
                                            class="h-7 w-7 rounded-md hover:bg-blue-50 hover:text-blue-600 flex items-center justify-center" 
                                            @click="markAsDistributed(sub)" 
                                            title="Mark as Distributed"
                                        >
                                            <CheckCircle class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- Receive/Reject - Only if canEdit -->
                                        <button 
                                            v-if="canEdit && sub.status === 'Waiting Received'"
                                            class="h-7 w-7 rounded-md hover:bg-green-50 hover:text-green-600 flex items-center justify-center" 
                                            @click="openReceiveModal(sub)" 
                                            title="Receive / Reject"
                                        >
                                            <CheckCircle class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- View - Only if canView -->
                                        <button 
                                            v-if="canView"
                                            class="h-7 w-7 rounded-md hover:bg-blue-50 hover:text-blue-600 flex items-center justify-center" 
                                            @click="openViewModal(sub)" 
                                            title="View"
                                        >
                                            <Eye class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- Edit - Only if canEdit and within time limit -->
                                        <button 
                                            v-if="isEditable(sub)"
                                            class="h-7 w-7 rounded-md hover:bg-green-50 hover:text-green-600 flex items-center justify-center" 
                                            @click="openEditModal(sub)" 
                                            title="Edit"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- Delete with reason - Only if canDelete and within time limit -->
                                        <button 
                                            v-if="canDelete && isEditable(sub)"
                                            class="h-7 w-7 rounded-md hover:bg-red-50 hover:text-red-600 flex items-center justify-center" 
                                            @click="openDeleteWithReasonModal(sub)" 
                                            title="Delete with reason"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!props.submissions.data?.length">
                                <td :colspan="canEdit || canDelete ? 16 : 15" class="px-4 py-10 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <h3 class="text-sm font-medium text-gray-900 mb-1">No submissions found</h3>
                                        <p class="text-xs text-gray-500 mb-3">Get started by creating a new submission.</p>
                                        <button 
                                            v-if="canCreate"
                                            @click="openCreateModal" 
                                            class="px-3 py-1.5 text-xs border border-blue-600 text-blue-600 rounded-md hover:bg-blue-50 transition-colors"
                                        >
                                            Create New Submission
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="px-4 py-3 border-t border-gray-200 bg-gray-50" v-if="props.submissions?.last_page > 1">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="text-xs text-gray-600">
                            Showing <span class="font-medium">{{ props.submissions.from }}</span> to <span class="font-medium">{{ props.submissions.to }}</span> of <span class="font-medium">{{ props.submissions.total }}</span>
                        </div>
                        
                        <div class="flex items-center gap-1">
                            <!-- Previous Button -->
                            <button 
                                :disabled="!props.submissions.prev_page_url"
                                @click="goToPage(props.submissions.current_page - 1)"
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
                                            'bg-blue-600 text-white hover:bg-blue-700 border-blue-600': page === props.submissions.current_page,
                                            'border border-gray-300 hover:bg-gray-50': page !== props.submissions.current_page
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
                                :disabled="!props.submissions.next_page_url"
                                @click="goToPage(props.submissions.current_page + 1)"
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

        <!-- Create Modal - Only if canCreate -->
        <Dialog v-if="canCreate" :open="showCreateModal" @update:open="closeModals">
            <DialogContent class="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle class="text-lg font-semibold">Create New Submission</DialogTitle>
                    <DialogDescription class="text-sm text-gray-500">
                        Fill in the form below to create a new submission.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitCreate" class="space-y-6">
                    <!-- Main Card -->
                    <div class="bg-white border border-gray-200 rounded-lg p-5 space-y-4">
                        <!-- Category Document -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Category <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Select v-model="form.category_document" required>
                                    <SelectTrigger class="h-9 text-xs">
                                        <SelectValue placeholder="Select category" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Quality Manual" class="text-xs">Quality Manual</SelectItem>
                                        <SelectItem value="QEP/QES/QEC" class="text-xs">QEP/QES/QEC</SelectItem>
                                        <SelectItem value="Work Instruction" class="text-xs">Work Instruction</SelectItem>
                                        <SelectItem value="FMEA/CP/SH/SQ" class="text-xs">FMEA/CP/SH/SQ</SelectItem>
                                        <SelectItem value="Quality Reminder" class="text-xs">Quality Reminder</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Description <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.description"
                                    placeholder="Description"
                                    class="h-9 text-xs uppercase"
                                    @input="form.description = form.description.toUpperCase()"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Revision -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Revision <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.revision"
                                    placeholder="e.g., 00, 01, 02"
                                    class="h-9 text-xs"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Department -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Department <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Select v-model="form.dept" required>
                                    <SelectTrigger class="h-9 text-xs">
                                        <SelectValue placeholder="Select department" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="dept in props.departments" :key="dept.id" :value="dept.id" class="text-xs">
                                            {{ dept.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- Emails -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Emails <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Select v-model="form.emails" multiple>
                                    <SelectTrigger class="h-9 text-xs">
                                        <SelectValue placeholder="Select emails" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="dept in props.departments" :key="dept.id" :value="dept.email" class="text-xs">
                                            {{ dept.email }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- PIC -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">PIC <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.pic"
                                    placeholder="Person in charge"
                                    class="h-9 text-xs uppercase"
                                    @input="form.pic = form.pic.toUpperCase()"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Due Date -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Due Date <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.due_date"
                                    type="date"
                                    class="h-9 text-xs"
                                    :min="new Date().toISOString().split('T')[0]"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Remarks -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Remarks</Label>
                            <div class="col-span-9">
                                <textarea
                                    v-model="form.remarks"
                                    rows="2"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs"
                                    placeholder="Additional remarks..."
                                ></textarea>
                            </div>
                        </div>

                        <!-- Photo -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Photo</Label>
                            <div class="col-span-9">
                                <Input
                                    type="file"
                                    accept="image/*"
                                    @change="handleFileChange"
                                    class="h-9 text-xs file:h-7 file:text-xs"
                                />
                                <div v-if="previewUrl" class="mt-2">
                                    <img :src="previewUrl" class="max-h-32 rounded-lg border shadow-sm" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeModals" class="h-9 text-xs px-4">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-9 text-xs px-4 bg-blue-600 hover:bg-blue-700 text-white">
                            Create
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal - Only if canEdit -->
        <Dialog v-if="canEdit" :open="showEditModal" @update:open="closeModals">
            <DialogContent class="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle class="text-lg font-semibold">Edit Submission #{{ selectedSubmission?.id }}</DialogTitle>
                    <DialogDescription class="text-sm text-gray-500">
                        Update the submission information.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitEdit" class="space-y-6">
                    <!-- Same form fields as create modal -->
                    <div class="bg-white border border-gray-200 rounded-lg p-5 space-y-4">
                        <!-- Category Document -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Category <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Select v-model="form.category_document" required>
                                    <SelectTrigger class="h-9 text-xs">
                                        <SelectValue placeholder="Select category" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Quality Manual" class="text-xs">Quality Manual</SelectItem>
                                        <SelectItem value="QEP/QES/QEC" class="text-xs">QEP/QES/QEC</SelectItem>
                                        <SelectItem value="Work Instruction" class="text-xs">Work Instruction</SelectItem>
                                        <SelectItem value="FMEA/CP/SH/SQ" class="text-xs">FMEA/CP/SH/SQ</SelectItem>
                                        <SelectItem value="Quality Reminder" class="text-xs">Quality Reminder</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Description <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.description"
                                    placeholder="Description"
                                    class="h-9 text-xs uppercase"
                                    @input="form.description = form.description.toUpperCase()"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Revision -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Revision <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.revision"
                                    placeholder="e.g., 00, 01, 02"
                                    class="h-9 text-xs"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Department -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Department <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Select v-model="form.dept" required>
                                    <SelectTrigger class="h-9 text-xs">
                                        <SelectValue placeholder="Select department" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="dept in props.departments" :key="dept.id" :value="dept.id" class="text-xs">
                                            {{ dept.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- Emails -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Emails <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Select v-model="form.emails" multiple>
                                    <SelectTrigger class="h-9 text-xs">
                                        <SelectValue placeholder="Select emails" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="dept in props.departments" :key="dept.id" :value="dept.email" class="text-xs">
                                            {{ dept.email }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- PIC -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">PIC <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.pic"
                                    placeholder="Person in charge"
                                    class="h-9 text-xs uppercase"
                                    @input="form.pic = form.pic.toUpperCase()"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Due Date -->
                        <div class="grid grid-cols-12 gap-3 items-center">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Due Date <span class="text-red-500">*</span></Label>
                            <div class="col-span-9">
                                <Input
                                    v-model="form.due_date"
                                    type="date"
                                    class="h-9 text-xs"
                                    :min="new Date().toISOString().split('T')[0]"
                                    required
                                />
                            </div>
                        </div>

                        <!-- Remarks -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Remarks</Label>
                            <div class="col-span-9">
                                <textarea
                                    v-model="form.remarks"
                                    rows="2"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs"
                                    placeholder="Additional remarks..."
                                ></textarea>
                            </div>
                        </div>

                        <!-- Photo -->
                        <div class="grid grid-cols-12 gap-3 items-start">
                            <Label class="col-span-3 text-xs font-medium text-gray-700">Photo</Label>
                            <div class="col-span-9">
                                <Input
                                    type="file"
                                    accept="image/*"
                                    @change="handleFileChange"
                                    class="h-9 text-xs file:h-7 file:text-xs"
                                />
                                <div v-if="previewUrl" class="mt-2">
                                    <img :src="previewUrl" class="max-h-32 rounded-lg border shadow-sm" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeModals" class="h-9 text-xs px-4">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing" class="h-9 text-xs px-4 bg-blue-600 hover:bg-blue-700 text-white">
                            Update
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- View Modal - Only if canView -->
        <Dialog v-if="canView" :open="showViewModal" @update:open="closeModals">
            <DialogContent class="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle class="text-lg font-semibold">Submission Details #{{ selectedSubmission?.id }}</DialogTitle>
                </DialogHeader>

                <div v-if="selectedSubmission" class="space-y-6 max-h-[70vh] overflow-y-auto pr-1">
                    <div class="bg-white border border-gray-200 rounded-lg p-5">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-3">
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Category:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ selectedSubmission.category_document || '-' }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Description:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ selectedSubmission.description }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Revision:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ selectedSubmission.revision || '-' }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Department:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ selectedSubmission.department?.name || '-' }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Emails:</span>
                                    <div class="col-span-3 flex flex-wrap gap-1">
                                        <Badge v-for="email in (selectedSubmission.emails || [])" :key="email" variant="outline" class="text-[10px]">
                                            {{ email }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-3">
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">PIC:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ selectedSubmission.pic || '-' }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Due Date:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ formatDate(selectedSubmission.due_date) }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Status:</span>
                                    <span class="text-xs col-span-3">
                                        <span :class="getStatusBadge(selectedSubmission.status)" class="px-2 py-0.5 rounded-full text-[10px]">
                                            {{ selectedSubmission.status }}
                                        </span>
                                    </span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Distribution:</span>
                                    <span class="text-xs col-span-3">
                                        <span :class="getDistributeBadge(selectedSubmission.status_distribute)" class="px-2 py-0.5 rounded-full text-[10px]">
                                            {{ selectedSubmission.status_distribute || '-' }}
                                        </span>
                                    </span>
                                </div>
                                <div class="grid grid-cols-4 gap-2">
                                    <span class="text-xs font-medium text-gray-500">Received By:</span>
                                    <span class="text-xs text-gray-900 col-span-3">{{ selectedSubmission.received_by || '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="selectedSubmission.remarks" class="bg-white border border-gray-200 rounded-lg p-5">
                        <div class="space-y-2">
                            <span class="text-xs font-medium text-gray-500">Remarks:</span>
                            <p class="text-xs text-gray-900">{{ selectedSubmission.remarks }}</p>
                        </div>
                    </div>

                    <div v-if="selectedSubmission.documentation" class="bg-white border border-gray-200 rounded-lg p-5">
                        <div class="space-y-2">
                            <span class="text-xs font-medium text-gray-500">Photo:</span>
                            <img :src="`/storage/${selectedSubmission.documentation}`" class="max-h-48 rounded-lg border" />
                        </div>
                    </div>
                </div>

                <DialogFooter>
                    <Button @click="closeModals" class="h-9 text-xs px-4">
                        Close
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Receive Modal - Only if canEdit -->
        <Dialog v-if="canEdit" :open="showReceiveModal" @update:open="closeModals">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-lg font-semibold">Process Submission</DialogTitle>
                    <DialogDescription class="text-sm text-gray-500">
                        Receive or reject this submission.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitReceive" class="space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-medium">Status</Label>
                        <Select v-model="receiveForm.status" required>
                            <SelectTrigger class="h-9 text-xs">
                                <SelectValue placeholder="Select status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="Received" class="text-xs">Received</SelectItem>
                                <SelectItem value="Rejected" class="text-xs">Rejected</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div v-if="receiveForm.status === 'Rejected'" class="space-y-2">
                        <Label class="text-xs font-medium">Reason <span class="text-red-500">*</span></Label>
                        <textarea
                            v-model="receiveForm.reason"
                            rows="3"
                            required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs"
                            placeholder="Enter reason for rejection..."
                        ></textarea>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeModals" class="h-9 text-xs px-4">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="receiveForm.processing" class="h-9 text-xs px-4 bg-green-600 hover:bg-green-700 text-white">
                            Process
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Modal - Only if canDelete -->
        <Dialog v-if="canDelete" :open="showDeleteModal" @update:open="closeModals">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-lg font-semibold">Delete Submission</DialogTitle>
                    <DialogDescription class="text-sm text-gray-500">
                        Are you sure you want to delete this submission?
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="closeModals" class="h-9 text-xs px-4">
                        Cancel
                    </Button>
                    <Button type="button" variant="destructive" @click="submitDelete" class="h-9 text-xs px-4">
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete with Reason Modal - Only if canDelete -->
        <Dialog v-if="canDelete" :open="showDeleteReasonModal" @update:open="closeModals">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="text-lg font-semibold">Delete Submission</DialogTitle>
                    <DialogDescription class="text-sm text-gray-500">
                        Please provide a reason for deletion.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitDeleteWithReason" class="space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-medium">Reason <span class="text-red-500">*</span></Label>
                        <textarea
                            v-model="deleteReason"
                            rows="3"
                            required
                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs"
                            placeholder="Enter reason for deletion..."
                        ></textarea>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="closeModals" class="h-9 text-xs px-4">
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="!deleteReason" class="h-9 text-xs px-4 bg-red-600 hover:bg-red-700 text-white">
                            Delete
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>