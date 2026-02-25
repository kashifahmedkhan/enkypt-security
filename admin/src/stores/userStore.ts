import { create } from 'zustand';

interface UserState {
	id: number;
	displayName: string;
	email: string;
	licenseTier: 'starter' | 'growth' | 'scale';

	setUser: (user: { id: number; displayName: string; email: string }) => void;
	setLicenseTier: (tier: 'starter' | 'growth' | 'scale') => void;
}

export const useUserStore = create<UserState>((set) => ({
	id: 0,
	displayName: '',
	email: '',
	licenseTier: 'starter',

	setUser: (user) => set(user),
	setLicenseTier: (tier) => set({ licenseTier: tier }),
}));
