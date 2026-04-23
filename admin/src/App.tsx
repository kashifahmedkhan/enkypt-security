import React, { useEffect } from 'react';
import { DashboardLayout } from '@/components/layout/DashboardLayout';
import { Dashboard } from '@/pages/Dashboard';
import { Protection } from '@/pages/Protection';
import { Reports } from '@/pages/Reports';
import { Settings } from '@/pages/Settings';
import { MultiSite } from '@/pages/MultiSite';
import { useUserStore } from '@/stores/userStore';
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

	useEffect(() => {
		const data = window.enkyptData;
		if (data) {
			setUser({
				id: data.user.id,
				displayName: data.user.displayName,
				email: data.user.email,
			});
		}
	}, [setUser]);

	const currentPage = window.enkyptData?.currentPage ?? ROUTES.DASHBOARD;
	const PageComponent = pageComponents[currentPage] ?? Dashboard;

	return (
		<DashboardLayout currentPage={currentPage}>
			<PageComponent />
		</DashboardLayout>
	);
};
