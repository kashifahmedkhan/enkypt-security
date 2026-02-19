import React, { useState } from 'react';
import {
	Bug,
	Shield,
	Globe,
	KeyRound,
	Lock,
	MapPin,
	ShieldCheck,
	ShieldAlert,
	Rocket,
} from 'lucide-react';
import { Tabs } from '@/components/ui/Tabs';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { FileIntegrityCard } from '@/components/FileIntegrityCard';
import { MalwareScanner } from '@/components/MalwareScanner';
import { Firewall } from '@/components/Firewall';
import { VulnerabilityScanner } from '@/components/VulnerabilityScanner';
import { TwoFactorAuth } from '@/components/TwoFactorAuth';
import { useUserStore } from '@/stores/userStore';

const protectionTabs = [
	{ id: 'file-integrity', label: 'File Integrity', icon: <ShieldCheck className="h-4 w-4" /> },
	{ id: 'malware-scanner', label: 'Malware Scanner', icon: <Bug className="h-4 w-4" /> },
	{ id: 'firewall', label: 'Firewall', icon: <Shield className="h-4 w-4" /> },
	{ id: 'vulnerabilities', label: 'Vulnerabilities', icon: <ShieldAlert className="h-4 w-4" /> },
	{ id: 'country-blocking', label: 'Country Blocking', icon: <Globe className="h-4 w-4" /> },
	{ id: 'two-factor-auth', label: 'Two-Factor Auth', icon: <KeyRound className="h-4 w-4" /> },
];

interface FeaturePlaceholderProps {
	icon: React.ReactNode;
	title: string;
	description: string;
	isLocked: boolean;
}

const FeaturePlaceholder: React.FC<FeaturePlaceholderProps> = ({
	icon,
	title,
	description,
	isLocked,
}) => {
	const upgradeUrl = `${window.wpcipherData?.adminUrl ?? ''}admin.php?page=wp-cipher-upgrade`;

	return (
		<Card>
			<div className="flex flex-col items-center justify-center py-12 text-center">
				<div className="p-4 rounded-2xl bg-slate-700/30 mb-4">
					{icon}
				</div>
				<h3 className="text-lg font-semibold text-white mb-2">
					{title}
				</h3>
				<p className="text-sm text-slate-400 max-w-md mb-4">
					{description}
				</p>
				{isLocked ? (
					<div className="flex flex-col items-center gap-3">
						<div className="flex items-center gap-2">
							<Lock className="h-4 w-4 text-yellow-400" />
							<Badge variant="warning">
								Growth Tier Required
							</Badge>
						</div>
						<a href={upgradeUrl}>
							<Button variant="primary" size="sm">
								<Rocket className="h-4 w-4" />
								Upgrade to Growth
							</Button>
						</a>
					</div>
				) : (
					<Badge variant="info">Coming Soon</Badge>
				)}
			</div>
		</Card>
	);
};

export const Protection: React.FC = () => {
	const [activeTab, setActiveTab] = useState('file-integrity');
	const { licenseTier } = useUserStore();
	const isFreeTier = licenseTier === 'starter';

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

			{activeTab === 'file-integrity' && (
				<Card
					title="File Integrity Monitoring"
					description="Monitor core WordPress files for unexpected changes using SHA-256 hashing"
				>
					<FileIntegrityCard />
				</Card>
			)}

			{activeTab === 'malware-scanner' && (
				<MalwareScanner />
			)}

			{activeTab === 'firewall' && (
				<Firewall />
			)}

			{activeTab === 'vulnerabilities' && (
				<VulnerabilityScanner />
			)}

			{activeTab === 'country-blocking' && (
				<FeaturePlaceholder
					icon={<MapPin className="h-10 w-10 text-orange-400" />}
					title="Country Blocking"
					description="Block or allow traffic from specific countries using GeoIP detection. Prevent unauthorized access from high-risk geographic regions."
					isLocked={isFreeTier}
				/>
			)}

			{activeTab === 'two-factor-auth' && (
				<TwoFactorAuth />
			)}
		</div>
	);
};
