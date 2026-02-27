import React from 'react';
import { Check, Zap, Building2, Rocket } from 'lucide-react';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { useUserStore } from '@/stores/userStore';
import {
	openFreemiusUpgrade,
	resolveFreemiusUpgradeUrl,
} from '@/utils/freemius';

interface PlanFeature {
	name: string;
	starter: boolean;
	growth: boolean;
	scale: boolean;
}

const TIER_RANK: Record<'starter' | 'growth' | 'scale', number> = {
	starter: 0,
	growth: 1,
	scale: 2,
};

const features: PlanFeature[] = [
	{ name: 'Security Health Score', starter: true, growth: false, scale: false },
	{ name: 'Login Protection', starter: true, growth: false, scale: false },
	{ name: 'Activity Logging', starter: true, growth: false, scale: false },
	{
		name: 'One-Click Security Hardening',
		starter: true,
		growth: false,
		scale: false,
	},
	{ name: 'File Integrity Checks', starter: true, growth: false, scale: false },
	{ name: 'Everything in Free', starter: false, growth: true, scale: false },
	{
		name: 'Advanced Hardening Policies',
		starter: false,
		growth: true,
		scale: false,
	},
	{ name: 'Malware Scanner', starter: false, growth: true, scale: false },
	{
		name: 'Web Application Firewall',
		starter: false,
		growth: true,
		scale: false,
	},
	{ name: 'Vulnerability Scanner', starter: false, growth: true, scale: false },
	{ name: 'Two-Factor Auth', starter: false, growth: true, scale: false },
	{ name: 'Country Blocking', starter: false, growth: true, scale: false },
	{ name: 'Security Reports', starter: false, growth: true, scale: false },
	{ name: 'Notifications', starter: false, growth: true, scale: false },
	{ name: 'Scheduler', starter: false, growth: true, scale: false },
	{ name: 'Data Management', starter: false, growth: true, scale: false },
	{
		name: 'Export & Import Settings',
		starter: false,
		growth: true,
		scale: false,
	},
	{ name: 'Priority Support', starter: false, growth: true, scale: false },
	{ name: 'Everything in Growth', starter: false, growth: false, scale: true },
	{ name: 'Multi-Site Support', starter: false, growth: false, scale: true },
	{
		name: 'Multi-Site Dashboard',
		starter: false,
		growth: false,
		scale: true,
	},
];

interface PricingCardProps {
	name: string;
	price: string;
	period: string;
	annualPrice?: string;
	description: string;
	icon: React.ReactNode;
	isCurrent: boolean;
	isPopular?: boolean;
	features: PlanFeature[];
	tierKey: 'starter' | 'growth' | 'scale';
	currentTier: 'starter' | 'growth' | 'scale';
	upgradeUrl: string;
	upgradeLabel: string;
	onUpgradeClick: (url: string) => void;
}

const PricingCard: React.FC<PricingCardProps> = ({
	name,
	price,
	period,
	annualPrice,
	description,
	icon,
	isCurrent,
	isPopular,
	features: allFeatures,
	tierKey,
	currentTier,
	upgradeUrl,
	upgradeLabel,
	onUpgradeClick,
}) => {
	const canUpgrade = TIER_RANK[tierKey] > TIER_RANK[currentTier];

	return (
		<div
			className={`relative rounded-xl border p-6 ${
				isPopular
					? 'border-blue-500/50 bg-blue-500/5'
					: 'border-slate-700/50 bg-slate-800'
			}`}
		>
			{isPopular && (
				<div className="absolute -top-3 left-1/2 -translate-x-1/2">
					<Badge
						variant="info"
						size="md"
						className="bg-blue-600 text-white ring-blue-600/40 shadow-sm"
					>
						Most Popular
					</Badge>
				</div>
			)}

			<div className="text-center mb-6">
				<div className="inline-flex p-3 rounded-xl bg-slate-700/30 mb-3">
					{icon}
				</div>
				<h3 className="text-xl font-bold text-white">{name}</h3>
				<p className="text-sm text-slate-400 mt-1">{description}</p>
				<div className="mt-4">
					<span className="text-3xl font-bold text-white">{price}</span>
					{period && <span className="text-sm text-slate-400">/{period}</span>}
					{annualPrice && (
						<p className="mt-1 text-xs text-slate-500">or {annualPrice}/year</p>
					)}
				</div>
			</div>

			{isCurrent ? (
				<Button variant="secondary" className="w-full mb-6" disabled>
					Current Plan
				</Button>
				) : canUpgrade ? (
					<Button
						variant={isPopular ? 'primary' : 'secondary'}
						className="w-full mb-6"
						onClick={() => onUpgradeClick(upgradeUrl)}
					>
						{upgradeLabel}
					</Button>
				) : (
				<Button variant="ghost" className="w-full mb-6" disabled>
					Included
				</Button>
			)}

			<div className="space-y-2.5">
				{allFeatures
					.filter((feature) => feature[tierKey])
					.map((feature) => {
						const isInheritanceFeature =
							feature.name === 'Everything in Free' ||
							feature.name === 'Everything in Growth';

						return (
							<div
								key={feature.name}
								className="flex items-center gap-2.5 text-sm"
							>
								<Check className="h-4 w-4 shrink-0 text-green-400" />
								<span
									className={
										isInheritanceFeature
											? 'font-semibold text-slate-100'
											: 'text-slate-300'
									}
								>
									{feature.name}
								</span>
							</div>
						);
					})}
			</div>
		</div>
	);
};

export const Upgrade: React.FC = () => {
	const { licenseTier } = useUserStore();
	const freemius = window.enkyptData?.freemius;
	const isConnected = Boolean(freemius?.isConnected);
	const upgradeUrl = resolveFreemiusUpgradeUrl(isConnected);
	const upgradeLabel = isConnected ? 'Upgrade' : 'Connect & Upgrade';
	const handleUpgradeClick = (url: string) => {
		openFreemiusUpgrade(url);
	};

	return (
		<div className="space-y-8">
			<div className="text-center">
				<h1 className="text-2xl font-bold text-white">Choose Your Plan</h1>
				<p className="text-slate-400 mt-1">
					Unlock advanced security features for your WordPress site
				</p>
			</div>

			<div className="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-4xl mx-auto">
				<PricingCard
					name="Starter"
					price="Free"
					period=""
					description="Essential protection for personal sites"
					icon={<Zap className="h-6 w-6 text-slate-400" />}
					isCurrent={licenseTier === 'starter'}
					features={features}
					tierKey="starter"
						currentTier={licenseTier}
						upgradeUrl={upgradeUrl}
						upgradeLabel={upgradeLabel}
						onUpgradeClick={handleUpgradeClick}
					/>

				<PricingCard
					name="Growth"
					price="$19"
					period="month"
					annualPrice="$199"
					description="Complete security for growing businesses"
					icon={<Rocket className="h-6 w-6 text-blue-400" />}
					isCurrent={licenseTier === 'growth'}
					isPopular
					features={features}
					tierKey="growth"
						currentTier={licenseTier}
						upgradeUrl={upgradeUrl}
						upgradeLabel={upgradeLabel}
						onUpgradeClick={handleUpgradeClick}
					/>

				<PricingCard
					name="Scale"
					price="$49"
					period="month"
					annualPrice="$499"
					description="Security for scaling multi-site WordPress operations"
					icon={<Building2 className="h-6 w-6 text-emerald-400" />}
					isCurrent={licenseTier === 'scale'}
					features={features}
					tierKey="scale"
						currentTier={licenseTier}
						upgradeUrl={upgradeUrl}
						upgradeLabel={upgradeLabel}
						onUpgradeClick={handleUpgradeClick}
					/>
			</div>

			<div className="text-center text-sm text-slate-500">
				<p>
					Annual plans: Growth $199/year, Scale $499/year. All prices in USD.
				</p>
			</div>
		</div>
	);
};
