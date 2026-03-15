<script setup lang="ts">
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubItem,
    SidebarMenuSubButton,
} from '@/components/ui/sidebar';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

defineProps<{
    label: string;
    items: NavItem[];
    defaultCollapsed?: boolean; // Props untuk mengatur default collapse
}>();

const { isCurrentUrl } = useCurrentUrl();

// State untuk collapse, default sesuai props
const isOpen = ref(!props.defaultCollapsed);
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <Collapsible :open="isOpen" @update:open="isOpen = $event">
            <CollapsibleTrigger as-child>
                <SidebarGroupLabel class="flex items-center justify-between w-full cursor-pointer hover:text-sidebar-foreground">
                    <span>{{ label }}</span>
                    <ChevronDown 
                        class="h-4 w-4 transition-transform duration-200"
                        :class="{ 'rotate-180': isOpen }"
                    />
                </SidebarGroupLabel>
            </CollapsibleTrigger>
            
            <CollapsibleContent>
                <SidebarMenu class="mt-1">
                    <SidebarMenuItem v-for="item in items" :key="item.title">
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(item.href)"
                            :tooltip="item.title"
                        >
                            <Link :href="item.href">
                                <component :is="item.icon" />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </CollapsibleContent>
        </Collapsible>
    </SidebarGroup>
</template>