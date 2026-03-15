import type { ComputedRef, Ref } from 'vue';
import { computed, onMounted, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance) => void;
};

// Fungsi ini tidak melakukan apa-apa karena selalu light
export function updateTheme(value: Appearance): void {
    if (typeof window === 'undefined') {
        return;
    }

    // Pastikan class dark tidak pernah ada
    document.documentElement.classList.remove('dark');
}

const setCookie = (name: string, value: string, days = 365) => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = days * 24 * 60 * 60;
    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const handleSystemThemeChange = () => {
    // Tidak melakukan apa-apa
};

export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    // Pastikan class dark tidak ada
    document.documentElement.classList.remove('dark');
}

// Selalu 'light'
const appearance = ref<Appearance>('light');

export function useAppearance(): UseAppearanceReturn {
    onMounted(() => {
        // Pastikan class dark tidak ada saat komponen mount
        document.documentElement.classList.remove('dark');
    });

    const resolvedAppearance = computed<ResolvedAppearance>(() => {
        return 'light';
    });

    function updateAppearance(value: Appearance) {
        // Simpan nilai tapi tidak mengubah tampilan
        appearance.value = value;
        localStorage.setItem('appearance', value);
        setCookie('appearance', value);
        
        // Tampilan tetap light
        document.documentElement.classList.remove('dark');
    }

    return {
        appearance,
        resolvedAppearance,
        updateAppearance,
    };
}