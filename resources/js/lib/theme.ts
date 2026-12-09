export type ThemeColor = 'blue' | 'emerald' | 'indigo' | 'amber' | 'rose' | 'slate';
export type ThemeMode = 'light' | 'dark';

export interface AppearanceSettings {
    theme_color: ThemeColor;
    theme_mode: ThemeMode;
    background_url: string | null;
}

export interface ThemePresetMeta {
    value: ThemeColor;
    label: string;
    swatch: string;
}

export const THEME_COLOR_PRESETS: ThemePresetMeta[] = [
    { value: 'blue', label: 'Biru (Bawaan)', swatch: '#1D4ED8' },
    { value: 'emerald', label: 'Zamrud', swatch: '#059669' },
    { value: 'indigo', label: 'Indigo', swatch: '#4F46E5' },
    { value: 'amber', label: 'Amber', swatch: '#D97706' },
    { value: 'rose', label: 'Rose', swatch: '#E11D48' },
    { value: 'slate', label: 'Slate', swatch: '#334155' },
];

export function applyAppearance(appearance?: Partial<AppearanceSettings> | null): void {
    if (typeof document === 'undefined' || !appearance) {
        return;
    }

    const root = document.documentElement;
    if (appearance.theme_color) {
        root.dataset.theme = appearance.theme_color;
    }

    if (appearance.theme_mode) {
        root.classList.toggle('dark', appearance.theme_mode === 'dark');
    }
}
