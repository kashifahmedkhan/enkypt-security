import { create } from 'zustand';
import type { HealthCheck, Threat } from '@/api/types';

interface ScanStatus {
	isScanning: boolean;
	progress: number;
	currentFile: string;
}

interface SecurityState {
	healthScore: number;
	grade: string;
	healthChecks: HealthCheck[];
	isLoadingHealthScore: boolean;
	threats: Threat[];
	scanStatus: ScanStatus;
	lastScanDate: string | null;

	setHealthScore: (score: number, grade: string) => void;
	setHealthChecks: (checks: HealthCheck[]) => void;
	setLoadingHealthScore: (loading: boolean) => void;
	setThreats: (threats: Threat[]) => void;
	addThreat: (threat: Threat) => void;
	removeThreat: (id: string) => void;
	updateScanStatus: (status: Partial<ScanStatus>) => void;
	setLastScanDate: (date: string | null) => void;
	startScan: () => void;
	completeScan: (results: {
		score: number;
		grade: string;
		threats: Threat[];
	}) => void;
}

export const useSecurityStore = create<SecurityState>((set) => ({
	healthScore: 0,
	grade: 'F',
	healthChecks: [],
	isLoadingHealthScore: false,
	threats: [],
	scanStatus: {
		isScanning: false,
		progress: 0,
		currentFile: '',
	},
	lastScanDate: null,

	setHealthScore: (score, grade) => set({ healthScore: score, grade }),

	setHealthChecks: (checks) => set({ healthChecks: checks }),

	setLoadingHealthScore: (loading) => set({ isLoadingHealthScore: loading }),

	setThreats: (threats) => set({ threats }),

	addThreat: (threat) =>
		set((state) => ({
			threats: [...state.threats, threat],
		})),

	removeThreat: (id) =>
		set((state) => ({
			threats: state.threats.filter((t) => t.id !== id),
		})),

	updateScanStatus: (status) =>
		set((state) => ({
			scanStatus: { ...state.scanStatus, ...status },
		})),

	setLastScanDate: (date) => set({ lastScanDate: date }),

	startScan: () =>
		set({
			scanStatus: { isScanning: true, progress: 0, currentFile: '' },
		}),

	completeScan: (results) =>
		set({
			healthScore: results.score,
			grade: results.grade,
			threats: results.threats,
			scanStatus: { isScanning: false, progress: 100, currentFile: '' },
			lastScanDate: new Date().toISOString(),
		}),
}));
