import React from 'react';
import clsx from 'clsx';
import { motion } from 'framer-motion';
import {
	LayoutDashboard,
	Network,
	Shield,
	FileText,
	Settings,
	Key,
	CreditCard,
	MessageSquare,
	Moon,
	Sun,
} from 'lucide-react';
import { useThemeStore } from '@/stores/themeStore';
import { useUserStore } from '@/stores/userStore';
import { ROUTES } from '@/utils/constants';
import { Badge } from '@/components/ui/Badge';

interface NavItem {
	id: string;
	label: string;
	icon: React.ReactNode;
	page?: string;
	href?: string;
}

const navItems: NavItem[] = [
	{
		id: 'dashboard',
		label: 'Dashboard',
		icon: <LayoutDashboard className="h-5 w-5" />,
		page: ROUTES.DASHBOARD,
	},
	{
		id: 'protection',
		label: 'Protection',
		icon: <Shield className="h-5 w-5" />,
		page: ROUTES.PROTECTION,
	},
	{
		id: 'reports',
		label: 'Reports',
		icon: <FileText className="h-5 w-5" />,
		page: ROUTES.REPORTS,
	},
	{
		id: 'settings',
		label: 'Settings',
		icon: <Settings className="h-5 w-5" />,
		page: ROUTES.SETTINGS,
	},
];

const multisiteItem: NavItem = {
	id: 'multisite',
	label: 'Multi-Site',
	icon: <Network className="h-5 w-5" />,
	page: ROUTES.MULTISITE,
};

interface DashboardLayoutProps {
	currentPage: string;
	children: React.ReactNode;
}

export const DashboardLayout: React.FC<DashboardLayoutProps> = ({
	currentPage,
	children,
}) => {
	const { theme, toggleTheme } = useThemeStore();
	const { displayName, licenseTier } = useUserStore();
	const adminUrl = window.enkyptData?.adminUrl ?? '';
	const branding = window.enkyptData?.branding;
	const pluginName = branding?.pluginName || 'Enkypt Security';
	const logoUrl = branding?.logoUrl || '';
	const showMultisite =
		window.enkyptData?.isMultisite &&
		window.enkyptData?.isNetwork &&
		licenseTier === 'scale';

	const navWithMultisite = showMultisite
		? [...navItems, multisiteItem]
		: navItems;

	const freemiusNavItems: NavItem[] = [];
	if (licenseTier !== 'starter') {
		freemiusNavItems.push({
			id: 'account',
			label: 'Account',
			icon: <Key className="h-5 w-5" />,
			href: `${adminUrl}admin.php?page=enkypt-security-account`,
		});
	}
	freemiusNavItems.push(
		{
			id: 'pricing',
			label: 'Pricing',
			icon: <CreditCard className="h-5 w-5" />,
			href: `${adminUrl}admin.php?page=enkypt-security-pricing`,
		},
		{
			id: 'contact',
			label: 'Contact Us',
			icon: <MessageSquare className="h-5 w-5" />,
			href: `${adminUrl}admin.php?page=enkypt-security-contact`,
		},
	);

	const allNavItems = [...navWithMultisite, ...freemiusNavItems];

	return (
		<div className="min-h-screen bg-bg-primary text-text-primary -ml-5 -mt-2">
			{/* Header */}
			<header className="sticky top-[32px] z-30 border-b border-slate-700/50 bg-slate-900/80 backdrop-blur-md">
				<div className="flex items-center justify-between px-6 py-3">
					<div className="flex items-center gap-3">
						<div className="flex items-center gap-2">
							{logoUrl ? (
								<img
									src={logoUrl}
									alt={pluginName}
									className="h-6 w-6 rounded object-contain"
								/>
							) : (
								<Shield className="h-6 w-6 text-blue-500" />
							)}
							<span className="text-lg font-bold text-text-primary">
								{pluginName}
							</span>
						</div>
						<Badge variant="neutral" size="sm">
							v{window.enkyptData?.version ?? '1.0.0'}
						</Badge>
					</div>

					<div className="flex items-center gap-4">
						<button
							onClick={toggleTheme}
							className="p-2 rounded-lg text-slate-400 hover:text-text-primary hover:bg-slate-700/50 transition-colors"
							aria-label="Toggle theme"
						>
							{theme === 'dark' ? (
								<Sun className="h-5 w-5" />
							) : (
								<Moon className="h-5 w-5" />
							)}
						</button>

						<div className="flex items-center gap-2">
							<div className="h-8 w-8 rounded-full bg-blue-600 flex items-center justify-center text-sm font-semibold text-white">
								{displayName?.charAt(0)?.toUpperCase() ?? 'A'}
							</div>
							<span className="text-sm text-slate-300 hidden sm:inline">
								{displayName || 'Admin'}
							</span>
						</div>
					</div>
				</div>
			</header>

			{/* Main Layout */}
			<div className="flex min-h-[calc(100vh-65px)]">
				{/* Sidebar */}
				<aside className="w-56 shrink-0 border-r border-slate-700/50 bg-slate-900/40 flex flex-col">
					<nav className="flex flex-col gap-1 p-3 pt-4">
						{allNavItems.map((item) => {
							const isActive = Boolean(item.page && currentPage === item.page);
							const href = item.href ?? `${adminUrl}admin.php?page=${item.page}`;

							return (
								<motion.a
									key={item.id}
									href={href}
									whileHover={{ x: 2 }}
									whileTap={{ scale: 0.99 }}
									transition={{ duration: 0.15, ease: 'easeOut' }}
									className={clsx(
										'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all duration-200',
										isActive
											? 'bg-blue-600/10 text-blue-400 border-l-2 border-blue-500 -ml-px'
											: 'text-slate-400 hover:text-text-primary hover:bg-slate-700/50',
									)}
								>
									{item.icon}
									{item.label}
								</motion.a>
							);
						})}
					</nav>

					{/* Tier indicator */}
					<div className="mt-auto p-4 mx-3 mb-3 rounded-lg bg-slate-800/50 border border-slate-700/50">
						<p className="text-xs text-slate-500 uppercase tracking-wider mb-1">
							Current Plan
						</p>
						<p className="text-sm font-semibold text-text-primary capitalize">
							{licenseTier} Tier
						</p>
					</div>
				</aside>

				{/* Content Area */}
				<main className="flex-1 overflow-y-auto p-6 lg:p-8">
					<motion.div
						key={currentPage}
						initial={{ opacity: 0, y: 12 }}
						animate={{ opacity: 1, y: 0 }}
						transition={{ duration: 0.25, ease: 'easeOut' }}
					>
						{children}
					</motion.div>
				</main>
			</div>
		</div>
	);
};
