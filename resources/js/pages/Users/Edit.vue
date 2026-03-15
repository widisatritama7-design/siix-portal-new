<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

// Import komponen dari ui folder
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Alert, AlertDescription } from '@/components/ui/alert';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        created_at: string;
        updated_at: string;
        roles: Array<{ name: string }>;
    };
    roles: Array<{ id: number; name: string }>; // <-- Pastikan ini ada
    title?: string;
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
    {
        title: `Edit User - ${props.user.name}`,
        href: `/users/${props.user.id}/edit`,
    },
];

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.roles[0]?.name || '', // <-- Ambil role pertama
    is_active: props.user.is_active,
    password: '',
    password_confirmation: '',
});

// Submit handler
const submit = () => {
    form.put(`/users/${props.user.id}`, {
        preserveScroll: true,
    });
};

// Password visibility toggle
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const changePassword = ref(false);

// Delete confirmation
const confirmDelete = () => {
    if (confirm('Apakah Anda yakin ingin menghapus user ini? Tindakan ini tidak dapat dibatalkan.')) {
        router.delete(`/users/${props.user.id}`, {
            onBefore: () => confirm('Konfirmasi ulang: Hapus user ini?'),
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
        minute: '2-digit',
    });
};

// Generate random password
const generatePassword = () => {
    const length = 12;
    const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
    let password = "";
    for (let i = 0; i < length; i++) {
        password += charset.charAt(Math.floor(Math.random() * charset.length));
    }
    form.password = password;
    form.password_confirmation = password;
};
</script>

<template>
    <AppLayout 
        :title="props.title || `Edit User: ${user.name}`" 
        :breadcrumbs="breadcrumbs"
    >
        <!-- Header Full Width - White Background -->
        <template #header>
            <div class="bg-white border-b border-gray-200">
                <div class="px-6 py-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                                Edit User
                            </h2>
                            <p class="text-sm text-gray-600 mt-1">
                                Mengubah data user: <span class="font-medium">{{ user.name }}</span>
                            </p>
                        </div>
                        <Button variant="outline" asChild>
                            <Link href="/users">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                                </svg>
                                Kembali
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Content Full Width - White Background -->
        <div class="bg-white min-h-screen">
            <!-- Alert Section Full Width -->
            <div v-if="Object.keys(form.errors).length > 0" class="border-b border-red-200">
                <div class="px-6 py-4">
                    <Alert variant="destructive" class="border-0 bg-transparent">
                        <AlertDescription>
                            <ul class="list-disc list-inside">
                                <li v-for="(error, key) in form.errors" :key="key">
                                    {{ error }}
                                </li>
                            </ul>
                        </AlertDescription>
                    </Alert>
                </div>
            </div>

            <!-- Form Section Full Width -->
            <div class="px-6 py-6">
                <Card class="w-full border shadow-sm">
                    <CardHeader class="border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <div class="p-2 bg-amber-100 rounded-lg">
                                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div>
                                <CardTitle>Edit Informasi User</CardTitle>
                                <CardDescription>Ubah data user sesuai kebutuhan</CardDescription>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="p-6">
                        <!-- User Info Banner -->
                        <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-100">
                            <div class="flex items-start gap-3">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm text-blue-800">
                                        User ini terdaftar pada {{ formatDate(user.created_at) }}
                                    </p>
                                    <p class="text-xs text-blue-600 mt-1">
                                        Terakhir diperbarui: {{ formatDate(user.updated_at) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <form @submit.prevent="submit" class="space-y-8">
                            <!-- Grid 2 Kolom untuk Name dan Email -->
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label for="name" class="text-sm font-medium">
                                        Nama Lengkap <span class="text-red-500">*</span>
                                    </Label>
                                    <div class="relative">
                                        <Input
                                            id="name"
                                            v-model="form.name"
                                            type="text"
                                            required
                                            :class="{ 'border-red-500': form.errors.name }"
                                            placeholder="Masukkan nama lengkap"
                                            class="pl-10 h-11"
                                        />
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                        </div>
                                    </div>
                                    <p v-if="form.errors.name" class="text-sm text-red-600">
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <div class="space-y-2">
                                    <Label for="email" class="text-sm font-medium">
                                        Email <span class="text-red-500">*</span>
                                    </Label>
                                    <div class="relative">
                                        <Input
                                            id="email"
                                            v-model="form.email"
                                            type="email"
                                            required
                                            :class="{ 'border-red-500': form.errors.email }"
                                            placeholder="user@example.com"
                                            class="pl-10 h-11"
                                        />
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                    </div>
                                    <p v-if="form.errors.email" class="text-sm text-red-600">
                                        {{ form.errors.email }}
                                    </p>
                                </div>
                                <!-- Select Role -->
                                <div class="space-y-2">
                                    <Label for="role">Role</Label>
                                    <Select v-model="form.role">
                                        <SelectTrigger>
                                            <SelectValue :placeholder="form.role || 'Pilih role'" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem v-for="role in roles" :key="role.id" :value="role.name">
                                                {{ role.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p v-if="form.errors.role" class="text-sm text-red-500">{{ form.errors.role }}</p>
                                </div>
                            </div>

                            <!-- Change Password Toggle -->
                            <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                <input
                                    type="checkbox"
                                    id="change_password_simple"
                                    v-model="changePassword"
                                    class="h-4 w-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                                />
                                <Label for="change_password_simple" class="text-sm font-medium text-gray-700">
                                    Ubah password
                                </Label>
                                <span class="text-xs text-gray-500 ml-2">
                                    (Centang jika ingin mengganti password)
                                </span>
                            </div>

                            <!-- Password Fields (shown only when change password is checked) -->
                            <div v-if="changePassword" class="space-y-6">
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <Label for="password" class="text-sm font-medium">
                                            Password Baru
                                        </Label>
                                        <div class="relative">
                                            <Input
                                                id="password"
                                                v-model="form.password"
                                                :type="showPassword ? 'text' : 'password'"
                                                :class="{ 'border-red-500': form.errors.password }"
                                                placeholder="Minimal 8 karakter"
                                                class="pl-10 pr-10 h-11"
                                            />
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                            </div>
                                            <button
                                                type="button"
                                                @click="showPassword = !showPassword"
                                                class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                            >
                                                <svg v-if="!showPassword" class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <svg v-else class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                                </svg>
                                            </button>
                                        </div>
                                        <p v-if="form.errors.password" class="text-sm text-red-600">
                                            {{ form.errors.password }}
                                        </p>
                                    </div>

                                    <div class="space-y-2">
                                        <Label for="password_confirmation" class="text-sm font-medium">
                                            Konfirmasi Password Baru
                                        </Label>
                                        <div class="relative">
                                            <Input
                                                id="password_confirmation"
                                                v-model="form.password_confirmation"
                                                :type="showPasswordConfirmation ? 'text' : 'password'"
                                                placeholder="Ketik ulang password"
                                                class="pl-10 pr-10 h-11"
                                            />
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                                </svg>
                                            </div>
                                            <button
                                                type="button"
                                                @click="showPasswordConfirmation = !showPasswordConfirmation"
                                                class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                            >
                                                <svg v-if="!showPasswordConfirmation" class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <svg v-else class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password Generator -->
                                <div class="flex items-center justify-between p-4 bg-amber-50 rounded-lg border border-amber-100">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                        </svg>
                                        <span class="text-sm text-amber-700">Ingin password acak yang kuat?</span>
                                    </div>
                                    <Button 
                                        type="button" 
                                        variant="outline" 
                                        size="sm"
                                        class="border-amber-200 text-amber-700 hover:bg-amber-100"
                                        @click="generatePassword"
                                    >
                                        Generate Password
                                    </Button>
                                </div>
                            </div>

                            <!-- Status Toggle -->
                            <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <input
                                    type="checkbox"
                                    id="is_active_simple"
                                    v-model="form.is_active"
                                    class="h-5 w-5 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                                />
                                <div class="flex items-center gap-2">
                                    <Label for="is_active_simple" class="text-sm font-medium text-gray-700">
                                        Akun Aktif
                                    </Label>
                                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">
                                        User nonaktif tidak dapat login
                                    </span>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                                <Button 
                                    type="button" 
                                    variant="destructive"
                                    @click="confirmDelete"
                                    class="px-6"
                                >
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    Hapus User
                                </Button>
                                
                                <div class="flex items-center gap-3">
                                    <Button variant="outline" type="button" asChild class="px-6">
                                        <Link href="/users">Batal</Link>
                                    </Button>
                                    <Button 
                                        type="submit" 
                                        :disabled="form.processing" 
                                        class="px-6 bg-amber-600 hover:bg-amber-700"
                                    >
                                        <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        {{ form.processing ? 'Menyimpan...' : 'Update User' }}
                                    </Button>
                                </div>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>