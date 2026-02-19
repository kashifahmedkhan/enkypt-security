import React from 'react';
import { Check, X, Zap, Building2, Rocket } from 'lucide-react';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { useUserStore } from '@/stores/userStore';

interface PlanFeature {
	name: string;
	starter: boolean;
	growth: boolean;
	scale: boolean;
}

const features: PlanFeature[] = [
	{ name: 'Security Health Score', starter: true, growth: true, scale: true },
	{ name: 'Login Protection', starter: true, growth: true, scale: true },
	{ name: 'Activity Logging', starter: true, growth: true, scale: true },
	{ name: 'File Integrity Checks', starter: true, growth: true, scale: true },
	{ name: 'Malware Scanner', starter: false, growth: true, scale: true },
	{ name: 'Web Application Firewall', starter: false, growth: true, scale: true },
	{ name: 'Vulnerability Scanner', starter: false, growth: true, scale: true },
	{ name: 'Two-Factor Auth', starter: false, growth: true, scale: true },
	{ name: 'Country Blocking', starter: false, growth: true, scale: true },
	{ name: 'Auto-Healing', starter: false, growth: true, scale: true },
	{ name: 'Security Reports', starter: false, growth: true, scale: true },
	{ name: 'White-Label Branding', starter: false, growth: false, scale: true },
	{ name: 'Multi-Site Dashboard', starter: false, growth: false, scale: true },
	{ name: 'Priority Support', starter: false, growth: false, scale: true },
];

interface PricingCardProps {
	name: string;
	price: string;
	period: string;
	description: string;
	icon: React.ReactNode;
	isCurrent: boolean;
	isPopular?: boolean;
	features: PlanFeature[];
	tierKey: 'starter' | 'growth' | 'scale';
}

const PricingCard: React.FC<PricingCardProps> = ({
	name,
	price,
	period,
	description,
	icon,
	isCurrent,
	isPopular,
	features: allFeatures,
	tierKey,
}) => (
	<div
		className={`relative rounded-xl border p-6 ${
			isPopular
				? 'border-blue-500/50 bg-blue-500/5'
				: 'border-slate-700/50 bg-slate-800'
		}`}
	>
		{isPopular && (
			<div className="absolute -top-3 left-1/2 -translate-x-1/2">
				<Badge variant="info" size="md">Most Popular</Badge>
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
				{period && (
					<span className="text-sm text-slate-400">/{period}</span>
				)}
			</div>
		</div>

		{isCurrent ? (
			<Button variant="secondary" className="w-full mb-6" disabled>
				Current Plan
			</Button>
		) : (
			<Button
				variant={isPopular ? 'primary' : 'secondary'}
				className="w-full mb-6"
			>
				{tierKey === 'starter' ? 'Downgrade' : 'Upgrade'}
			</Button>
		)}

		<div className="space-y-2.5">
			{allFeatures.map((feature) => {
				const included = feature[tierKey];
				return (
					<div
						key={feature.name}
						className="flex items-center gap-2.5 text-sm"
					>
						{included ? (
							<Check className="h-4 w-4 text-green-400 shrink-0" />
						) : (
							<X className="h-4 w-4 text-slate-600 shrink-0" />
						)}
						<span
							className={
								included ? 'text-slate-300' : 'text-slate-600'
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

export const Upgrade: React.FC = () => {
	const { licenseTier } = useUserStore();

	return (
		<div className="space-y-8">
			<div className="text-center">
				<h1 className="text-2xl font-bold text-white">
					Choose Your Plan
				</h1>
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
				/>

				<PricingCard
					name="Growth"
					price="$17"
					period="month"
					description="Complete security for growing businesses"
					icon={<Rocket className="h-6 w-6 text-blue-400" />}
					isCurrent={licenseTier === 'growth'}
					isPopular
					features={features}
					tierKey="growth"
				/>

				<PricingCard
					name="Scale"
					price="$42.50"
					period="month"
					description="Unlimited protection for agencies"
					icon={<Building2 className="h-6 w-6 text-emerald-400" />}
					isCurrent={licenseTier === 'scale'}
					features={features}
					tierKey="scale"
				/>
			</div>

			<div className="text-center text-sm text-slate-500">
				<p>Annual billing saves up to 15%. All prices in USD.</p>
			</div>
		</div>
	);
};
