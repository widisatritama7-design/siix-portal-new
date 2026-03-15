<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

// Import komponen dari ui folder
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Alert, AlertDescription } from '@/components/ui/alert';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

// Props
const props = defineProps<{
    roles: Array<{ id: number; name: string }>; // <-- Tambahkan ini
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
        title: 'Add User',
        href: '/users/create',
    },
];

// Form state dengan Inertia useForm
const form = useForm({
    name: '',
    email: '',
    role: '', // <-- Untuk menyimpan role yang dipilih
    password: '',
    password_confirmation: '',
    is_active: true,
});

// Submit handler
const submit = () => {
    form.post('/users', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};

// Password visibility toggle
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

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
        :title="props.title || 'Tambah User Baru'" 
        :breadcrumbs="breadcrumbs"
    >
        <!-- Header Full Width - White Background -->
        <template #header>
            <div class="bg-white border-b border-gray-200">
                <div class="px-6 py-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                                {{ props.title || 'Tambah User Baru' }}
                            </h2>
                            <p class="text-sm text-gray-600 mt-1">
                                Lengkapi formulir di bawah untuk menambahkan user baru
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
                            <div class="p-2 bg-blue-100 rounded-lg">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                            </div>
                            <div>
                                <CardTitle>Form Tambah User</CardTitle>
                                <CardDescription>Isi data user dengan lengkap dan benar</CardDescription>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="p-6">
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
                                            autofocus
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
                            </div>

                            <!-- Select Role -->
                            <div class="space-y-2">
                                <Label for="role">Role <span class="text-red-500">*</span></Label>
                                <Select v-model="form.role">
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih role user" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="role in roles" :key="role.id" :value="role.name">
                                            {{ role.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.role" class="text-sm text-red-500">{{ form.errors.role }}</p>
                            </div>

                            <!-- Grid 2 Kolom untuk Password -->
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label for="password" class="text-sm font-medium">
                                        Password <span class="text-red-500">*</span>
                                    </Label>
                                    <div class="relative">
                                        <Input
                                            id="password"
                                            v-model="form.password"
                                            :type="showPassword ? 'text' : 'password'"
                                            required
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
                                        Konfirmasi Password <span class="text-red-500">*</span>
                                    </Label>
                                    <div class="relative">
                                        <Input
                                            id="password_confirmation"
                                            v-model="form.password_confirmation"
                                            :type="showPasswordConfirmation ? 'text' : 'password'"
                                            required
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
                            <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg border border-blue-100">
                                <div class="flex items-center gap-2">
                                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    <span class="text-sm text-blue-700">Ingin password acak yang kuat?</span>
                                </div>
                                <Button 
                                    type="button" 
                                    variant="outline" 
                                    size="sm"
                                    class="border-blue-200 text-blue-700 hover:bg-blue-100"
                                    @click="generatePassword"
                                >
                                    Generate Password
                                </Button>
                            </div>

                            <!-- Status Toggle -->
                            <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <Checkbox 
                                    id="is_active" 
                                    v-model:checked="form.is_active"
                                    class="h-5 w-5"
                                />
                                <div class="flex items-center gap-2">
                                    <Label for="is_active" class="text-sm font-medium text-gray-700">
                                        Akun Aktif
                                    </Label>
                                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded-full">
                                        User nonaktif tidak dapat login
                                    </span>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                                <Button variant="outline" type="button" asChild class="px-6">
                                    <Link href="/users">Batal</Link>
                                </Button>
                                <Button type="submit" :disabled="form.processing" class="px-6 bg-blue-600 hover:bg-blue-700">
                                    <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    {{ form.processing ? 'Menyimpan...' : 'Simpan User' }}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>