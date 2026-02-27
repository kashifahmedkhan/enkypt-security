import React, { useState, useMemo, useEffect } from 'react';
import {
	Bug,
	Shield,
	Globe,
	KeyRound,
	Lock,
	ShieldCheck,
	ShieldAlert,
	Rocket,
} from 'lucide-react';
import { Tabs } from '@/components/ui/Tabs';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { HardeningCard } from '@/components/HardeningCard';
import { FileIntegrityCard } from '@/components/FileIntegrityCard';
import { MalwareScanner } from '@/components/MalwareScanner';
import { Firewall } from '@/components/Firewall';
import { VulnerabilityScanner } from '@/components/VulnerabilityScanner';
import { TwoFactorAuth } from '@/components/TwoFactorAuth';
import { CountryBlocking } from '@/components/CountryBlocking';
import { useUserStore } from '@/stores/userStore';
import {
	openFreemiusUpgrade,
	resolveFreemiusUpgradeUrl,
} from '@/utils/freemius';

const protectionTabs = [
	{
		id: 'hardening',
		label: 'Hardening',
		icon: <Shield className="h-4 w-4" />,
	},
	{
		id: 'file-integrity',
		label: 'File Integrity',
		icon: <ShieldCheck className="h-4 w-4" />,
	},
	{
		id: 'malware-scanner',
		label: 'Malware Scanner',
		icon: <Bug className="h-4 w-4" />,
	},
	{ id: 'firewall', label: 'Firewall', icon: <Shield className="h-4 w-4" /> },
	{
		id: 'vulnerabilities',
		label: 'Vulnerabilities',
		icon: <ShieldAlert className="h-4 w-4" />,
	},
	{
		id: 'country-blocking',
		label: 'Country Blocking',
		icon: <Globe className="h-4 w-4" />,
	},
	{
		id: 'two-factor-auth',
		label: 'Two-Factor Auth',
		icon: <KeyRound className="h-4 w-4" />,
	},
];

interface FeaturePlaceholderProps {
	icon: React.ReactNode;
	title: string;
	description: string;
	isLocked: boolean;
	upgradeLabel: string;
	onUpgradeClick: () => void;
}

const FeaturePlaceholder: React.FC<FeaturePlaceholderProps> = ({
	icon,
	title,
	description,
	isLocked,
	upgradeLabel,
	onUpgradeClick,
}) => {
	return (
		<Card>
			<div className="flex flex-col items-center justify-center py-12 text-center">
				<div className="p-4 rounded-2xl bg-slate-700/30 mb-4">{icon}</div>
				<h3 className="text-lg font-semibold text-white mb-2">{title}</h3>
				<p className="text-sm text-slate-400 max-w-md mb-4">{description}</p>
					{isLocked ? (
						<div className="flex flex-col items-center gap-3">
							<div className="flex items-center gap-2">
								<Lock className="h-4 w-4 text-yellow-400" />
								<Badge variant="warning">Growth Tier Required</Badge>
							</div>
							<Button variant="primary" size="sm" onClick={onUpgradeClick}>
								<Rocket className="h-4 w-4" />
								{upgradeLabel}
							</Button>
						</div>
					) : (
						<Badge variant="info">Coming Soon</Badge>
				)}
			</div>
		</Card>
	);
};

export const Protection: React.FC = () => {
	const allowedTabs = useMemo(() => protectionTabs.map((tab) => tab.id), []);

	const getInitialTab = () => {
		const params = new URLSearchParams(window.location.search);
		const queryTab = params.get('wpc_tab');
		const hashTab = window.location.hash.replace('#', '').trim();

		if (queryTab && allowedTabs.includes(queryTab)) {
			return queryTab;
		}

		if (hashTab && allowedTabs.includes(hashTab)) {
			return hashTab;
		}

		return 'hardening';
	};

	const [activeTab, setActiveTab] = useState(getInitialTab);
	const { licenseTier } = useUserStore();
	const isFreeTier = licenseTier === 'starter';
	const freemius = window.enkyptData?.freemius;
	const isFreemiusConnected = Boolean(freemius?.isConnected);
	const upgradeUrl = resolveFreemiusUpgradeUrl(isFreemiusConnected);
	const upgradeLabel = isFreemiusConnected
		? 'Upgrade to Growth'
		: 'Connect & Upgrade';
	const handleUpgradeClick = () => {
		openFreemiusUpgrade(upgradeUrl);
	};

	useEffect(() => {
		const url = new URL(window.location.href);
		url.searchParams.set('wpc_tab', activeTab);
		window.history.replaceState(null, '', url.toString());
	}, [activeTab]);

	return (
		<div className="space-y-6">
			<div>
				<h1 className="text-2xl font-bold text-white">Protection</h1>
				<p className="text-slate-400 mt-1">
					Manage your site&apos;s active security features
				</p>
			</div>

			<Tabs
				tabs={protectionTabs}
				activeTab={activeTab}
				onChange={setActiveTab}
			/>

			{activeTab === 'hardening' && <HardeningCard />}

			{activeTab === 'file-integrity' && (
				<Card
					title="File Integrity Monitoring"
					description="Monitor core WordPress files for unexpected changes using SHA-256 hashing"
				>
					<FileIntegrityCard />
				</Card>
			)}

			{activeTab === 'malware-scanner' &&
				(isFreeTier ? (
						<FeaturePlaceholder
							icon={<Bug className="h-8 w-8 text-slate-400" />}
							title="Malware Scanner"
							description="Scan your WordPress files for malicious code, backdoors, and known malware signatures."
							isLocked={true}
							upgradeLabel={upgradeLabel}
							onUpgradeClick={handleUpgradeClick}
						/>
				) : (
					<MalwareScanner />
				))}

			{activeTab === 'firewall' &&
				(isFreeTier ? (
						<FeaturePlaceholder
							icon={<Shield className="h-8 w-8 text-slate-400" />}
							title="Web Application Firewall"
							description="Block malicious requests before they reach your site with intelligent rule-based filtering."
							isLocked={true}
							upgradeLabel={upgradeLabel}
							onUpgradeClick={handleUpgradeClick}
						/>
				) : (
					<Firewall />
				))}

			{activeTab === 'vulnerabilities' &&
				(isFreeTier ? (
						<FeaturePlaceholder
							icon={<ShieldAlert className="h-8 w-8 text-slate-400" />}
							title="Vulnerability Scanner"
							description="Detect known vulnerabilities in your WordPress core, plugins, and themes."
							isLocked={true}
							upgradeLabel={upgradeLabel}
							onUpgradeClick={handleUpgradeClick}
						/>
				) : (
					<VulnerabilityScanner />
				))}

			{activeTab === 'country-blocking' &&
				(isFreeTier ? (
						<FeaturePlaceholder
							icon={<Globe className="h-8 w-8 text-slate-400" />}
							title="Country Blocking"
							description="Block or restrict traffic based on visitor geographic location using GeoIP detection."
							isLocked={true}
							upgradeLabel={upgradeLabel}
							onUpgradeClick={handleUpgradeClick}
						/>
				) : (
					<CountryBlocking />
				))}

			{activeTab === 'two-factor-auth' &&
				(isFreeTier ? (
						<FeaturePlaceholder
							icon={<KeyRound className="h-8 w-8 text-slate-400" />}
							title="Two-Factor Authentication"
							description="Add an extra layer of login security by requiring a second verification step."
							isLocked={true}
							upgradeLabel={upgradeLabel}
							onUpgradeClick={handleUpgradeClick}
						/>
				) : (
					<TwoFactorAuth />
				))}
		</div>
	);
};
