import { create } from 'zustand';
import type { PluginSettings } from '@/api/types';

interface SettingsState {
	settings: Partial<PluginSettings>;
	isLoading: boolean;
	isSaving: boolean;
	error: string | null;

	setSettings: (settings: PluginSettings) => void;
	updateSetting: <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => void;
	setLoading: (isLoading: boolean) => void;
	setSaving: (isSaving: boolean) => void;
	setError: (error: string | null) => void;
}

export const useSettingsStore = create<SettingsState>((set) => ({
	settings: {},
	isLoading: false,
	isSaving: false,
	error: null,

	setSettings: (settings) => set({ settings, isLoading: false }),

	updateSetting: (key, value) =>
		set((state) => ({
			settings: { ...state.settings, [key]: value },
		})),

	setLoading: (isLoading) => set({ isLoading }),
	setSaving: (isSaving) => set({ isSaving }),
	setError: (error) => set({ error }),
}));
