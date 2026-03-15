<script setup lang="ts">
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { 
    ShieldCheck, 
    ChevronDown,
    Menu 
} from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { getInitials } from '@/composables/useInitials';

const props = defineProps<{
    homeNavItems: any[];
    dccNavItems: any[];
    settingsNavItems: any[];
    accessControlItems: any[];
}>();

const page = usePage();
const auth = page.props.auth;

const isMobileMenuOpen = ref(false);
const isAccessControlOpen = ref(true);

const closeMenu = () => {
    isMobileMenuOpen.value = false;
};
</script>

<template>
    <Sheet v-model:open="isMobileMenuOpen">
        <SheetTrigger as-child>
            <Button variant="ghost" size="icon" class="lg:hidden">
                <Menu class="h-5 w-5" />
            </Button>
        </SheetTrigger>
        <SheetContent side="left" class="w-[280px] p-0">
            <SheetHeader class="p-4 border-b">
                <SheetTitle>
                    <AppLogo />
                </SheetTitle>
            </SheetHeader>
            <div class="flex flex-col h-full">
                <div class="flex-1 overflow-y-auto p-3">
                    <!-- Home Section -->
                    <div v-if="homeNavItems.length > 0" class="mb-4">
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider px-3 mb-2">Home</div>
                        <div class="space-y-1">
                            <Link
                                v-for="item in homeNavItems"
                                :key="item.title"
                                :href="item.href"
                                class="flex items-center gap-3 px-3 py-2 text-sm rounded-md hover:bg-gray-100"
                                @click="closeMenu"
                            >
                                <component :is="item.icon" class="h-4 w-4" />
                                <span class="truncate">{{ item.title }}</span>
                            </Link>
                        </div>
                    </div>

                    <!-- DCC Section -->
                    <div class="mb-4">
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider px-3 mb-2">DCC</div>
                        <div class="space-y-1">
                            <Link
                                v-for="item in dccNavItems"
                                :key="item.title"
                                :href="item.href"
                                class="flex items-center gap-3 px-3 py-2 text-sm rounded-md hover:bg-gray-100"
                                @click="closeMenu"
                            >
                                <component :is="item.icon" class="h-4 w-4" />
                                <span class="truncate">{{ item.title }}</span>
                            </Link>
                        </div>
                    </div>

                    <!-- Settings Section -->
                    <div v-if="settingsNavItems.length > 0 || accessControlItems.length > 0" class="mb-4">
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider px-3 mb-2">Settings</div>
                        <div class="space-y-1">
                            <!-- Settings items -->
                            <Link
                                v-for="item in settingsNavItems"
                                :key="item.title"
                                :href="item.href"
                                class="flex items-center gap-3 px-3 py-2 text-sm rounded-md hover:bg-gray-100"
                                @click="closeMenu"
                            >
                                <component :is="item.icon" class="h-4 w-4" />
                                <span class="truncate">{{ item.title }}</span>
                            </Link>

                            <!-- Access Control Collapsible untuk mobile -->
                            <Collapsible v-if="accessControlItems.length > 0" :open="isAccessControlOpen" @update:open="isAccessControlOpen = $event">
                                <CollapsibleTrigger as-child>
                                    <button class="w-full flex items-center justify-between px-3 py-2 text-sm rounded-md hover:bg-gray-100">
                                        <span class="flex items-center gap-3 min-w-0">
                                            <ShieldCheck class="h-4 w-4 flex-shrink-0" />
                                            <span class="truncate">Access Control</span>
                                        </span>
                                        <ChevronDown 
                                            class="h-4 w-4 flex-shrink-0 transition-transform duration-200"
                                            :class="{ 'rotate-180': !isAccessControlOpen }"
                                        />
                                    </button>
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <div class="ml-6 mt-1 space-y-1 pl-3 border-l-2 border-gray-200">
                                        <Link
                                            v-for="item in accessControlItems"
                                            :key="item.title"
                                            :href="item.href"
                                            class="flex items-center gap-3 px-3 py-2 text-sm rounded-md hover:bg-gray-100"
                                            @click="closeMenu"
                                        >
                                            <component :is="item.icon" class="h-4 w-4" />
                                            <span class="truncate">{{ item.title }}</span>
                                        </Link>
                                    </div>
                                </CollapsibleContent>
                            </Collapsible>
                        </div>
                    </div>
                </div>
                
                <!-- User info di mobile - HANYA AVATAR (tanpa teks) -->
                <div class="border-t p-4 flex justify-center">
                    <Avatar class="h-10 w-10">
                        <AvatarImage v-if="auth?.user?.avatar" :src="auth.user.avatar" :alt="auth.user.name" />
                        <AvatarFallback class="bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white text-sm">
                            {{ getInitials(auth?.user?.name || 'U') }}
                        </AvatarFallback>
                    </Avatar>
                </div>
            </div>
        </SheetContent>
    </Sheet>
</template>