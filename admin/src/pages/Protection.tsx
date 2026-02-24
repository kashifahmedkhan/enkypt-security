import React, { useState, useMemo, useEffect } from 'react';
import {
	Bug,
	Shield,
	Globe,
	KeyRound,
	ShieldCheck,
	ShieldAlert,
} from 'lucide-react';
import { Tabs } from '@/components/ui/Tabs';
import { Card } from '@/components/ui/Card';
import { HardeningCard } from '@/components/HardeningCard';
import { FileIntegrityCard } from '@/components/FileIntegrityCard';
import { MalwareScanner } from '@/components/MalwareScanner';
import { Firewall } from '@/components/Firewall';
import { VulnerabilityScanner } from '@/components/VulnerabilityScanner';
import { TwoFactorAuth } from '@/components/TwoFactorAuth';
import { CountryBlocking } from '@/components/CountryBlocking';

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

export const Protection: React.FC = () => {
	const allowedTabs = useMemo(
		() => protectionTabs.map((tab) => tab.id),
		[],
	);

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

			{activeTab === 'malware-scanner' && <MalwareScanner />}

			{activeTab === 'firewall' && <Firewall />}

			{activeTab === 'vulnerabilities' && <VulnerabilityScanner />}

			{activeTab === 'country-blocking' && <CountryBlocking />}

			{activeTab === 'two-factor-auth' && <TwoFactorAuth />}
		</div>
	);
};
