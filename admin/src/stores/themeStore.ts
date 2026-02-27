import { create } from 'zustand';

type Theme = 'dark' | 'light';
const THEME_STORAGE_KEY = 'enkypt-theme';

const parseCssColor = (color: string): [number, number, number] | null => {
	const value = color.trim().toLowerCase();

	if (value.startsWith('#')) {
		const hex = value.slice(1);
		if (hex.length === 3) {
			const r = Number.parseInt(hex[0] + hex[0], 16);
			const g = Number.parseInt(hex[1] + hex[1], 16);
			const b = Number.parseInt(hex[2] + hex[2], 16);
			return Number.isNaN(r) || Number.isNaN(g) || Number.isNaN(b)
				? null
				: [r, g, b];
		}
		if (hex.length === 6) {
			const r = Number.parseInt(hex.slice(0, 2), 16);
			const g = Number.parseInt(hex.slice(2, 4), 16);
			const b = Number.parseInt(hex.slice(4, 6), 16);
			return Number.isNaN(r) || Number.isNaN(g) || Number.isNaN(b)
				? null
				: [r, g, b];
		}
	}

	const rgbMatch = value.match(
		/^rgba?\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})/,
	);
	if (rgbMatch) {
		const r = Number.parseInt(rgbMatch[1], 10);
		const g = Number.parseInt(rgbMatch[2], 10);
		const b = Number.parseInt(rgbMatch[3], 10);
		return [r, g, b];
	}

	return null;
};

const getRelativeLuminance = ([r, g, b]: [number, number, number]): number => {
	const toLinear = (value: number): number => {
		const channel = value / 255;
		return channel <= 0.03928
			? channel / 12.92
			: ((channel + 0.055) / 1.055) ** 2.4;
	};

	const rLin = toLinear(r);
	const gLin = toLinear(g);
	const bLin = toLinear(b);

	return 0.2126 * rLin + 0.7152 * gLin + 0.0722 * bLin;
};

const applyThemeContrast = (theme: Theme): void => {
	document.documentElement.setAttribute('data-theme', theme);
	const styles = window.getComputedStyle(document.documentElement);
	const bgPrimary = styles.getPropertyValue('--color-bg-primary');
	const parsed = parseCssColor(bgPrimary);

	if (!parsed) {
		return;
	}

	const luminance = getRelativeLuminance(parsed);
	const nextTextPrimary = luminance > 0.45 ? '#0f172a' : '#f8fafc';

	document.documentElement.style.setProperty(
		'--color-text-primary',
		nextTextPrimary,
	);
};

const getBrowserTheme = (): Theme => {
	if (typeof window === 'undefined' || !window.matchMedia) {
		return 'light';
	}

	return window.matchMedia('(prefers-color-scheme: dark)').matches
		? 'dark'
		: 'light';
};

const getStoredTheme = (): Theme | null => {
	if (typeof window === 'undefined') {
		return null;
	}

	try {
		const storedTheme = window.localStorage.getItem(THEME_STORAGE_KEY);
		return storedTheme === 'dark' || storedTheme === 'light'
			? storedTheme
			: null;
	} catch {
		return null;
	}
};

const persistTheme = (theme: Theme): void => {
	if (typeof window === 'undefined') {
		return;
	}

	try {
		window.localStorage.setItem(THEME_STORAGE_KEY, theme);
	} catch {
		// Ignore storage failures.
	}
};

const initialTheme: Theme = getStoredTheme() ?? getBrowserTheme();

if (typeof document !== 'undefined') {
	applyThemeContrast(initialTheme);
}

interface ThemeState {
	theme: Theme;
	toggleTheme: () => void;
	setTheme: (theme: Theme, persistPreference?: boolean) => void;
}

export const useThemeStore = create<ThemeState>((set) => ({
	theme: initialTheme,

	toggleTheme: () =>
		set((state) => {
			const newTheme = state.theme === 'dark' ? 'light' : 'dark';
			applyThemeContrast(newTheme);
			persistTheme(newTheme);
			return { theme: newTheme };
		}),

	setTheme: (theme, persistPreference = true) => {
		applyThemeContrast(theme);

		if (persistPreference) {
			persistTheme(theme);
		}

		set({ theme });
	},
}));

if (typeof window !== 'undefined' && window.matchMedia) {
	const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

	const syncBrowserTheme = (matches: boolean): void => {
		if (getStoredTheme()) {
			return;
		}

		const nextTheme: Theme = matches ? 'dark' : 'light';
		useThemeStore.getState().setTheme(nextTheme, false);
	};

	const handleMediaChange = (event: MediaQueryListEvent): void => {
		syncBrowserTheme(event.matches);
	};

	if (typeof mediaQuery.addEventListener === 'function') {
		mediaQuery.addEventListener('change', handleMediaChange);
	} else if (typeof mediaQuery.addListener === 'function') {
		mediaQuery.addListener(handleMediaChange);
	}
}
