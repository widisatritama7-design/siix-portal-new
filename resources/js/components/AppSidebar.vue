<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { 
    Home, 
    Settings, 
    Users, 
    Shield, 
    Key, 
    LayoutDashboard,
    ChevronDown,
    ShieldCheck,
    ClipboardMinus,
    ClipboardList,
    Building2,
    ShieldPlus,
    LogIn,
    Cog,
    Gauge
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarGroupContent,
    useSidebar,
} from '@/components/ui/sidebar';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const { state } = useSidebar();

// State untuk collapsible access control di dalam settings
const isAccessControlOpen = ref(true);

// Helper function untuk cek permission dari array
const hasPermission = (permission: string): boolean => {
    const permissions = page.props.auth?.permissions || [];
    return permissions.includes(permission);
};

// Helper function untuk cek apakah URL sedang aktif
const isUrlActive = (url: string): boolean => {
    const currentUrl = window.location.pathname;
    return currentUrl === url || currentUrl.startsWith(url + '/');
};

// Base class untuk semua menu button
const menuButtonBaseClass = 'w-full relative hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors duration-200';

// Class untuk menu aktif - UBAH BAGIAN INI
const activeMenuClass = 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-gray-100 font-medium';
const activeIndicatorClass = 'after:absolute after:right-0 after:top-0 after:w-1 after:h-full after:bg-blue-600';

// Home navigation items - termasuk Dashboard yang difilter
const homeNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];
    
    if (hasPermission('view dashboard')) {
        items.push({
            title: 'Dashboard',
            href: '/dashboard',
            icon: Gauge,
            isActive: isUrlActive('/dashboard'),
        });
    }
    
    return items;
});

const dccNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];
    
    if (hasPermission('view submissions')) {
        items.push({
            title: 'Submissions',
            href: '/dcc/submissions',
            icon: ClipboardList,
            isActive: isUrlActive('/dcc/submissions'),
        });
    }
    
    if (hasPermission('view departments')) {
        items.push({
            title: 'Department',
            href: '/dcc/departments',
            icon: Building2,
            isActive: isUrlActive('/dcc/departments'),
        });
    }
    
    return items;
});

// Settings navigation items
const settingsNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];
    
    if (hasPermission('view users')) {
        items.push({
            title: 'Users',
            href: '/users',
            icon: Users,
            isActive: isUrlActive('/users'),
        });
    }
    
    return items;
});

// Access Control items
const accessControlItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];
    
    if (hasPermission('view roles')) {
        items.push({
            title: 'Roles',
            href: '/roles',
            icon: ShieldCheck,
            isActive: isUrlActive('/roles'),
        });
    }
    
    if (hasPermission('view permissions')) {
        items.push({
            title: 'Permissions',
            href: '/permissions',
            icon: Key,
            isActive: isUrlActive('/permissions'),
        });
    }
    
    return items;
});

// Cek apakah Access Control section sedang aktif
const isAccessControlSectionActive = computed<boolean>(() => {
    return accessControlItems.value.some(item => item.isActive);
});

const footerNavItems: NavItem[] = [];
</script>

<template>
    <div class="flex h-screen">
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link :href="dashboard()" class="w-full">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <!-- Home Section - Ditangani manual seperti menu lainnya, bukan pakai NavMain -->
                <SidebarGroup v-if="homeNavItems.length > 0">
                    <SidebarGroupLabel>Home</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <div class="space-y-1">
                            <SidebarMenuButton
                                v-for="item in homeNavItems"
                                :key="item.title"
                                as-child
                                :isActive="item.isActive"
                                :class="[
                                    menuButtonBaseClass,
                                    { 
                                        [activeMenuClass]: item.isActive,
                                        [activeIndicatorClass]: item.isActive 
                                    }
                                ]"
                                :tooltip="item.title"
                            >
                                <Link :href="item.href" class="flex items-center gap-3 w-full">
                                    <component :is="item.icon" class="h-4 w-4" />
                                    <span>{{ item.title }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </div>
                    </SidebarGroupContent>
                </SidebarGroup>
                
                <!-- DCC Section -->
                <SidebarGroup v-if="dccNavItems.length > 0">
                    <SidebarGroupLabel>DCC</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <div class="space-y-1">
                            <!-- EXPANDED STATE -->
                            <template v-if="state === 'expanded'">
                                <SidebarMenuButton
                                    v-for="item in dccNavItems"
                                    :key="item.title"
                                    as-child
                                    :isActive="item.isActive"
                                    :class="[
                                        menuButtonBaseClass,
                                        { 
                                            [activeMenuClass]: item.isActive,
                                            [activeIndicatorClass]: item.isActive 
                                        }
                                    ]"
                                    :tooltip="item.title"
                                >
                                    <Link :href="item.href" class="flex items-center gap-3 w-full">
                                        <component :is="item.icon" class="h-4 w-4" />
                                        <span>{{ item.title }}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </template>

                            <!-- COLLAPSED STATE -->
                            <template v-else>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <SidebarMenuButton 
                                            :class="[
                                                menuButtonBaseClass,
                                                { 
                                                    [activeMenuClass]: dccNavItems.some(item => item.isActive),
                                                    [activeIndicatorClass]: dccNavItems.some(item => item.isActive)
                                                }
                                            ]"
                                            tooltip="DCC"
                                            :isActive="dccNavItems.some(item => item.isActive)"
                                        >
                                            <ClipboardMinus class="h-4 w-4" />
                                            <span>DCC</span>
                                        </SidebarMenuButton>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent 
                                        side="right" 
                                        align="start" 
                                        class="min-w-48"
                                    >
                                        <DropdownMenuItem 
                                            v-for="item in dccNavItems" 
                                            :key="item.title" 
                                            as-child
                                            :class="[
                                                'relative hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-200',
                                                { 
                                                    'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-gray-100': item.isActive,
                                                    [activeIndicatorClass]: item.isActive 
                                                }
                                            ]"
                                        >
                                            <Link :href="item.href" class="flex items-center gap-2 w-full">
                                                <component :is="item.icon" class="h-4 w-4" />
                                                <span>{{ item.title }}</span>
                                            </Link>
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </template>
                        </div>
                    </SidebarGroupContent>
                </SidebarGroup>
                
                <!-- Settings Section -->
                <SidebarGroup v-if="settingsNavItems.length > 0 || accessControlItems.length > 0">
                    <SidebarGroupLabel>Settings</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <div class="space-y-1">
                            <!-- Menu Settings biasa (Users, dll) - EXPANDED STATE -->
                            <template v-if="state === 'expanded'">
                                <SidebarMenuButton
                                    v-for="item in settingsNavItems"
                                    :key="item.title"
                                    as-child
                                    :isActive="item.isActive"
                                    :class="[
                                        menuButtonBaseClass,
                                        { 
                                            [activeMenuClass]: item.isActive,
                                            [activeIndicatorClass]: item.isActive 
                                        }
                                    ]"
                                    :tooltip="item.title"
                                >
                                    <Link :href="item.href" class="flex items-center gap-3">
                                        <component :is="item.icon" class="h-4 w-4" />
                                        <span>{{ item.title }}</span>
                                    </Link>
                                </SidebarMenuButton>

                                <!-- Access Control - EXPANDED STATE -->
                                <template v-if="accessControlItems.length > 0">
                                    <Collapsible 
                                        :open="isAccessControlOpen || isAccessControlSectionActive" 
                                        @update:open="isAccessControlOpen = $event" 
                                        class="group/collapsible"
                                    >
                                        <CollapsibleTrigger as-child>
                                            <SidebarMenuButton 
                                                :class="[
                                                    menuButtonBaseClass,
                                                    'w-full justify-between',
                                                    { 
                                                        [activeMenuClass]: isAccessControlSectionActive,
                                                        [activeIndicatorClass]: isAccessControlSectionActive
                                                    }
                                                ]"
                                                :tooltip="false"
                                                :isActive="isAccessControlSectionActive"
                                            >
                                                <span class="flex items-center gap-3">
                                                    <LogIn class="h-4 w-4" />
                                                    <span>Access Control</span>
                                                </span>
                                                <ChevronDown 
                                                    class="h-4 w-4 transition-transform duration-200"
                                                    :class="{ 'rotate-180': !isAccessControlOpen && !isAccessControlSectionActive }"
                                                />
                                            </SidebarMenuButton>
                                        </CollapsibleTrigger>
                                        <CollapsibleContent>
                                            <div class="ml-6 mt-1 space-y-1 pl-3 border-l-2 border-gray-200 dark:border-gray-700">
                                                <SidebarMenuButton
                                                    v-for="item in accessControlItems"
                                                    :key="item.title"
                                                    as-child
                                                    :isActive="item.isActive"
                                                    :class="[
                                                        menuButtonBaseClass,
                                                        { 
                                                            [activeMenuClass]: item.isActive,
                                                            [activeIndicatorClass]: item.isActive 
                                                        }
                                                    ]"
                                                    :tooltip="item.title"
                                                >
                                                    <Link :href="item.href" class="flex items-center gap-3">
                                                        <component :is="item.icon" class="h-4 w-4" />
                                                        <span>{{ item.title }}</span>
                                                    </Link>
                                                </SidebarMenuButton>
                                            </div>
                                        </CollapsibleContent>
                                    </Collapsible>
                                </template>
                            </template>

                            <!-- COLLAPSED STATE - Settings sebagai satu icon -->
                            <template v-else>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <SidebarMenuButton 
                                            :class="[
                                                menuButtonBaseClass,
                                                { 
                                                    [activeMenuClass]: isAccessControlSectionActive || settingsNavItems.some(item => item.isActive),
                                                    [activeIndicatorClass]: isAccessControlSectionActive || settingsNavItems.some(item => item.isActive)
                                                }
                                            ]"
                                            tooltip="Settings"
                                            :isActive="isAccessControlSectionActive || settingsNavItems.some(item => item.isActive)"
                                        >
                                            <Cog class="h-4 w-4" />
                                            <span>Settings</span>
                                        </SidebarMenuButton>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent 
                                        side="right" 
                                        align="start" 
                                        class="min-w-48"
                                    >
                                        <!-- Menu Users (jika ada) -->
                                        <DropdownMenuItem 
                                            v-for="item in settingsNavItems" 
                                            :key="item.title" 
                                            as-child
                                            :class="[
                                                'relative hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-200',
                                                { 
                                                    'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-gray-100': item.isActive,
                                                    [activeIndicatorClass]: item.isActive 
                                                }
                                            ]"
                                        >
                                            <Link :href="item.href" class="flex items-center gap-2 w-full">
                                                <component :is="item.icon" class="h-4 w-4" />
                                                <span>{{ item.title }}</span>
                                            </Link>
                                        </DropdownMenuItem>
                                        
                                        <!-- Access Control items -->
                                        <template v-if="accessControlItems.length > 0">
                                            <!-- Optional: Tambah separator jika ada kedua jenis menu -->
                                            <DropdownMenuItem v-if="settingsNavItems.length > 0 && accessControlItems.length > 0" disabled class="opacity-50">
                                                <span class="text-xs font-semibold">Access Control</span>
                                            </DropdownMenuItem>
                                            
                                            <DropdownMenuItem 
                                                v-for="item in accessControlItems" 
                                                :key="item.title" 
                                                as-child
                                                :class="[
                                                    'relative hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-200',
                                                    { 
                                                        'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-gray-100': item.isActive,
                                                        [activeIndicatorClass]: item.isActive 
                                                    }
                                                ]"
                                            >
                                                <Link :href="item.href" class="flex items-center gap-2 w-full">
                                                    <component :is="item.icon" class="h-4 w-4" />
                                                    <span>{{ item.title }}</span>
                                                </Link>
                                            </DropdownMenuItem>
                                        </template>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </template>
                        </div>
                    </SidebarGroupContent>
                </SidebarGroup>
                
                <!-- Empty state -->
                <div v-if="homeNavItems.length === 0 && settingsNavItems.length === 0 && accessControlItems.length === 0" 
                     class="px-3 py-4 text-sm text-gray-500 text-center">
                    <p>You don't have any menu access</p>
                </div>
            </SidebarContent>

            <SidebarFooter>
                <NavFooter :items="footerNavItems" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
        
        <!-- Main content -->
        <main class="flex-1 overflow-auto">
            <slot />
        </main>
    </div>
</template>