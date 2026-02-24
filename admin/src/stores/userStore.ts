import { create } from 'zustand';

interface UserState {
	id: number;
	displayName: string;
	email: string;

	setUser: (user: { id: number; displayName: string; email: string }) => void;
}

export const useUserStore = create<UserState>((set) => ({
	id: 0,
	displayName: '',
	email: '',

	setUser: (user) => set(user),
}));
