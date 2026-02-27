import React, { useEffect } from 'react';
import { DashboardLayout } from '@/components/layout/DashboardLayout';
import { Dashboard } from '@/pages/Dashboard';
import { Protection } from '@/pages/Protection';
import { Reports } from '@/pages/Reports';
import { Settings } from '@/pages/Settings';
import { MultiSite } from '@/pages/MultiSite';
import { Upgrade } from '@/pages/Upgrade';
import { useUserStore } from '@/stores/userStore';
import { ROUTES } from '@/utils/constants';

const pageComponents: Record<string, React.FC> = {
	[ROUTES.DASHBOARD]: Dashboard,
	[ROUTES.PROTECTION]: Protection,
	[ROUTES.REPORTS]: Reports,
	[ROUTES.SETTINGS]: Settings,
	[ROUTES.MULTISITE]: MultiSite,
	[ROUTES.UPGRADE]: Upgrade,
};

export const App: React.FC = () => {
	const setUser = useUserStore((state) => state.setUser);
	const setLicenseTier = useUserStore((state) => state.setLicenseTier);
	const setIsTrial = useUserStore((state) => state.setIsTrial);

	useEffect(() => {
		const data = window.enkyptData;
		if (data) {
			setUser({
				id: data.user.id,
				displayName: data.user.displayName,
				email: data.user.email,
			});

			const tier = data.licenseTier as 'starter' | 'growth' | 'scale';
			setLicenseTier(tier);
			setIsTrial(Boolean(data.isTrial));
		}
	}, [setUser, setLicenseTier, setIsTrial]);

	useEffect(() => {
		const root = document.getElementById('enkypt-root');
		const wrap = root?.parentElement;

		if (!root || !wrap) {
			return;
		}

		const moveFreemiusNotices = () => {
			const notices = document.querySelectorAll(
				'.fs-notice.fs-slug-enkypt-security',
			);

			notices.forEach((notice) => {
				if (notice.parentElement !== wrap) {
					wrap.insertBefore(notice, root);
				}
			});
		};

		moveFreemiusNotices();

		const observer = new MutationObserver(() => {
			moveFreemiusNotices();
		});
		observer.observe(document.body, { childList: true, subtree: true });

		return () => observer.disconnect();
	}, []);

	const currentPage = window.enkyptData?.currentPage ?? ROUTES.DASHBOARD;
	const PageComponent = pageComponents[currentPage] ?? Dashboard;

	return (
		<DashboardLayout currentPage={currentPage}>
			<PageComponent />
		</DashboardLayout>
	);
};
