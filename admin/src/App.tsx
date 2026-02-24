import React, { useEffect } from 'react';
import { DashboardLayout } from '@/components/layout/DashboardLayout';
import { Dashboard } from '@/pages/Dashboard';
import { Protection } from '@/pages/Protection';
import { Reports } from '@/pages/Reports';
import { Settings } from '@/pages/Settings';
import { MultiSite } from '@/pages/MultiSite';
import { useUserStore } from '@/stores/userStore';
import { useThemeStore } from '@/stores/themeStore';
import { ROUTES } from '@/utils/constants';

const pageComponents: Record<string, React.FC> = {
	[ROUTES.DASHBOARD]: Dashboard,
	[ROUTES.PROTECTION]: Protection,
	[ROUTES.REPORTS]: Reports,
	[ROUTES.SETTINGS]: Settings,
	[ROUTES.MULTISITE]: MultiSite,
};

export const App: React.FC = () => {
	const setUser = useUserStore((state) => state.setUser);
	const setTheme = useThemeStore((state) => state.setTheme);

	useEffect(() => {
		const data = window.cipherwizData;
		if (data) {
			setUser({
				id: data.user.id,
				displayName: data.user.displayName,
				email: data.user.email,
			});
		}

		setTheme(useThemeStore.getState().theme);
	}, [setUser, setTheme]);

	const currentPage = window.cipherwizData?.currentPage ?? ROUTES.DASHBOARD;
	const PageComponent = pageComponents[currentPage] ?? Dashboard;

	return (
		<DashboardLayout currentPage={currentPage}>
			<PageComponent />
		</DashboardLayout>
	);
};
