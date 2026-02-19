import React from 'react';
import { motion } from 'framer-motion';
import {
	CheckCircle2,
	XCircle,
	AlertTriangle,
	Lock,
	ExternalLink,
} from 'lucide-react';
import type { HealthCheck } from '@/api/types';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';

interface HealthCheckListProps {
	checks: HealthCheck[];
	isLoading: boolean;
}

const statusConfig = {
	pass: {
		icon: CheckCircle2,
		color: 'text-green-400',
		badgeVariant: 'success' as const,
		badgeLabel: 'Pass',
	},
	fail: {
		icon: XCircle,
		color: 'text-red-400',
		badgeVariant: 'danger' as const,
		badgeLabel: 'Fail',
	},
	warning: {
		icon: AlertTriangle,
		color: 'text-yellow-400',
		badgeVariant: 'warning' as const,
		badgeLabel: 'Warning',
	},
	skipped: {
		icon: Lock,
		color: 'text-slate-500',
		badgeVariant: 'neutral' as const,
		badgeLabel: 'Pro',
	},
};

const SkeletonRow: React.FC = () => (
	<div className="flex items-center gap-4 py-3 animate-pulse">
		<div className="h-5 w-5 rounded-full bg-slate-700" />
		<div className="flex-1 space-y-1.5">
			<div className="h-4 w-32 rounded bg-slate-700" />
			<div className="h-3 w-48 rounded bg-slate-700/60" />
		</div>
		<div className="h-4 w-12 rounded bg-slate-700" />
		<div className="h-5 w-14 rounded-full bg-slate-700" />
	</div>
);

interface CheckItemProps {
	check: HealthCheck;
	index: number;
}

const CheckItem: React.FC<CheckItemProps> = ({ check, index }) => {
	const config = statusConfig[check.status];
	const Icon = config.icon;

	return (
		<motion.div
			initial={{ opacity: 0, x: -8 }}
			animate={{ opacity: 1, x: 0 }}
			transition={{ delay: index * 0.05 }}
			className="flex items-center gap-4 py-3 border-b border-slate-700/30 last:border-0"
		>
			<Icon className={`h-5 w-5 shrink-0 ${config.color}`} />

			<div className="flex-1 min-w-0">
				<p className="text-sm font-medium text-white">
					{check.name}
				</p>
				<p className="text-xs text-slate-400 truncate">
					{check.message}
				</p>
			</div>

			<span className="text-xs text-slate-500 tabular-nums shrink-0">
				{check.score}/{check.max_score}
			</span>

			<Badge variant={config.badgeVariant} size="sm">
				{config.badgeLabel}
			</Badge>

			{check.action_url && (
				<a
					href={check.action_url}
					className="p-1.5 rounded-md text-slate-500 hover:text-blue-400 hover:bg-slate-700/50 transition-colors shrink-0"
					title="Fix this"
				>
					<ExternalLink className="h-3.5 w-3.5" />
				</a>
			)}
		</motion.div>
	);
};

export const HealthCheckList: React.FC<HealthCheckListProps> = ({
	checks,
	isLoading,
}) => {
	const passCount = checks.filter(
		(c) => c.status === 'pass' || c.status === 'skipped',
	).length;

	return (
		<Card
			title="Health Checks"
			description={
				checks.length > 0
					? `${passCount} of ${checks.length} checks passed`
					: undefined
			}
		>
			{isLoading ? (
				<div className="divide-y divide-slate-700/30">
					{Array.from({ length: 10 }).map((_, i) => (
						<SkeletonRow key={i} />
					))}
				</div>
			) : checks.length > 0 ? (
				<div>
					{checks.map((check, index) => (
						<CheckItem
							key={check.name}
							check={check}
							index={index}
						/>
					))}
				</div>
			) : (
				<div className="flex flex-col items-center justify-center py-10 text-center">
					<AlertTriangle className="h-10 w-10 text-slate-600 mb-3" />
					<p className="text-sm text-slate-400">
						No health check data yet. Click &quot;Refresh&quot;
						above to run a health check.
					</p>
				</div>
			)}
		</Card>
	);
};
