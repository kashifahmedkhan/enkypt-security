import { create } from 'zustand';

interface LicenseInfo {
	keyMasked: string;
	status: 'active' | 'inactive' | 'expired';
	expiresAt: string | null;
	activations: number;
	activationLimit: number;
}

interface UserState {
	id: number;
	displayName: string;
	email: string;
	licenseTier: 'starter' | 'growth' | 'scale';
	licenseInfo: LicenseInfo;

	setUser: (user: { id: number; displayName: string; email: string }) => void;
	setLicenseTier: (tier: 'starter' | 'growth' | 'scale') => void;
	setLicenseInfo: (info: LicenseInfo) => void;
}

const defaultLicenseInfo: LicenseInfo = {
	keyMasked: '',
	status: 'inactive',
	expiresAt: null,
	activations: 0,
	activationLimit: 1,
};

export const useUserStore = create<UserState>((set) => ({
	id: 0,
	displayName: '',
	email: '',
	licenseTier: 'starter',
	licenseInfo: defaultLicenseInfo,

	setUser: (user) => set(user),
	setLicenseTier: (tier) => set({ licenseTier: tier }),
	setLicenseInfo: (info) => set({ licenseInfo: info }),
}));
