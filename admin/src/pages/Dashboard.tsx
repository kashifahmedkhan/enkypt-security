import React, { useEffect, useCallback, useState } from 'react';
import {
	Shield,
	Activity,
	Bug,
	AlertTriangle,
	Clock,
	TrendingUp,
	Key,
} from 'lucide-react';
import { Alert } from '@/components/ui/Alert';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { SecurityScoreCard } from '@/components/SecurityScoreCard';
import { HealthCheckList } from '@/components/HealthCheckList';
import { ActivityLogTable } from '@/components/ActivityLogTable';
import { useSecurityStore } from '@/stores/securityStore';
import { useUserStore } from '@/stores/userStore';
import {
	getHealthScore,
	getThreats,
	getWafStats,
	getLatestScanSummary,
} from '@/api/client';

interface StatCardProps {
	title: string;
	value: string;
	icon: React.ReactNode;
	trend?: string;
}

const StatCard: React.FC<StatCardProps> = ({
	title,
	value,
	icon,
	trend,
}) => (
	<div className="rounded-xl bg-slate-800 border border-slate-700/50 p-5">
		<div className="flex items-center justify-between mb-3">
			<span className="text-sm text-slate-400">{title}</span>
			<div className="p-2 rounded-lg bg-slate-700/50">{icon}</div>
		</div>
		<div className="text-2xl font-bold text-white">{value}</div>
		{trend && (
			<div className="flex items-center gap-1 mt-1">
				<TrendingUp className="h-3 w-3 text-green-400" />
				<span className="text-xs text-green-400">{trend}</span>
			</div>
		)}
	</div>
);

export const Dashboard: React.FC = () => {
	const { licenseTier } = useUserStore();
	const {
		healthScore,
		grade,
		healthChecks,
		isLoadingHealthScore,
		lastScanDate,
		setHealthScore,
		setHealthChecks,
		setLoadingHealthScore,
		setLastScanDate,
	} = useSecurityStore();

	const [error, setError] = useState<string | null>(null);
	const [activeThreatsCount, setActiveThreatsCount] = useState(0);
	const [blockedAttacksCount, setBlockedAttacksCount] = useState(0);
	const adminUrl = window.enkyptData?.adminUrl ?? '';
	const freemius = window.enkyptData?.freemius;
	const isFreemiusAvailable = Boolean(freemius?.available);
	const isConnected = Boolean(freemius?.isConnected);
	const isTrial = Boolean(freemius?.isTrial ?? window.enkyptData?.isTrial);
	const connectUrl = freemius?.connectUrl ?? '';
	const accountUrl =
		freemius?.accountUrl ?? window.enkyptData?.accountUrl ?? '';
	const licenseActivationUrl = freemius?.licenseActivationUrl ?? accountUrl;
	const primaryUrl = isConnected ? licenseActivationUrl : connectUrl;
	const primaryLabel = isConnected
		? 'Activate / Manage License'
		: 'Connect Account';

	const fetchHealthScore = useCallback(async () => {
		setLoadingHealthScore(true);
		setError(null);
		try {
			const [healthRes, threatsRes, wafRes, latestScanRes] =
				await Promise.all([
					getHealthScore(),
					getThreats({ limit: 1, offset: 0, status: 'infected' }),
					getWafStats(),
					getLatestScanSummary(),
				]);

			if (healthRes.success) {
				setHealthScore(healthRes.data.score, healthRes.data.grade);
				setHealthChecks(healthRes.data.checks);
			}

			if (threatsRes.success) {
				setActiveThreatsCount(threatsRes.data.total);
			}

			if (wafRes.success) {
				setBlockedAttacksCount(wafRes.data.total_month ?? 0);
			}

			if (latestScanRes.success) {
				setLastScanDate(latestScanRes.data.scanned_at || null);
			}
		} catch {
			setError('Health check failed. Please try again.');
		} finally {
			setLoadingHealthScore(false);
		}
	}, [setHealthScore, setHealthChecks, setLoadingHealthScore, setLastScanDate]);

	useEffect(() => {
		fetchHealthScore();
	}, [fetchHealthScore]);

	const hasScore = grade !== 'F' || healthScore > 0;

	const handleViewActivityLog = useCallback(() => {
		const section = document.getElementById('enkypt-recent-activity');
		if (section) {
			section.scrollIntoView({ behavior: 'smooth', block: 'start' });
			return;
		}

		window.location.href = `${adminUrl}admin.php?page=enkypt-security#enkypt-recent-activity`;
	}, [adminUrl]);

	const handleCheckVulnerabilities = useCallback(() => {
		window.location.href = `${adminUrl}admin.php?page=enkypt-security-protection&wpc_tab=vulnerabilities`;
	}, [adminUrl]);

	return (
		<div className="space-y-6">
			{/* Page Header */}
			<div>
				<h1 className="text-2xl font-bold text-white">Dashboard</h1>
				<p className="text-slate-400 mt-1">
					Overview of your site&apos;s security posture
				</p>
			</div>

			{error && (
				<Alert
					variant="danger"
					onDismiss={() => setError(null)}
				>
					{error}
				</Alert>
			)}

			{/* Stats Grid */}
			<div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
				<StatCard
					title="Health Score"
					value={hasScore ? `${grade} (${healthScore})` : '--'}
					icon={<Shield className="h-5 w-5 text-blue-400" />}
				/>
				<StatCard
					title="Active Threats"
					value={String(activeThreatsCount)}
					icon={<Bug className="h-5 w-5 text-red-400" />}
				/>
				<StatCard
					title="Blocked Attacks"
					value={blockedAttacksCount.toLocaleString()}
					icon={<AlertTriangle className="h-5 w-5 text-yellow-400" />}
				/>
				<StatCard
					title="Last Scan"
					value={
						lastScanDate
							? new Date(lastScanDate).toLocaleDateString()
							: 'Never'
					}
					icon={<Clock className="h-5 w-5 text-slate-400" />}
				/>
			</div>

			{/* Main Content Grid */}
			<div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
				{/* Security Score Card */}
				<div className="lg:col-span-2">
					<SecurityScoreCard onRefresh={fetchHealthScore} />
				</div>

				{/* Quick Actions */}
				<div className="space-y-6">
					<Card title="Quick Actions">
						<div className="space-y-3">
							<Button
								variant="primary"
								className="w-full justify-start"
								onClick={fetchHealthScore}
								disabled={isLoadingHealthScore}
							>
								<Shield className="h-4 w-4" />
								Run Health Check
							</Button>
							<Button
								variant="secondary"
								className="w-full justify-start"
								onClick={handleViewActivityLog}
							>
								<Activity className="h-4 w-4" />
								View Activity Log
							</Button>
							<Button
								variant="secondary"
								className="w-full justify-start"
								onClick={handleCheckVulnerabilities}
							>
								<Bug className="h-4 w-4" />
								Check Vulnerabilities
							</Button>
						</div>
					</Card>

					<Card title="License" description="Your current Enkypt Security plan">
						<div className="space-y-4">
							<div className="flex items-center gap-2">
								<Badge variant="neutral" size="md">
									{licenseTier.charAt(0).toUpperCase() + licenseTier.slice(1)}
								</Badge>
								{isTrial && (
									<Badge variant="info" size="md">
										Trial
									</Badge>
								)}
							</div>

							{isFreemiusAvailable && primaryUrl ? (
								<a href={primaryUrl}>
									<Button variant="primary" className="w-full justify-start">
										<Key className="h-4 w-4" />
										{primaryLabel}
									</Button>
								</a>
							) : (
								<p className="text-sm text-slate-400">
									License management is not available right now.
								</p>
							)}
						</div>
					</Card>
					</div>
			</div>

			{/* Health Checks List */}
			<HealthCheckList
				checks={healthChecks}
				isLoading={isLoadingHealthScore}
			/>

			{/* Recent Activity */}
			<div id="enkypt-recent-activity">
				<Card
					title="Recent Activity"
					description="Latest security events and actions"
				>
					<ActivityLogTable
						limit={5}
						showFilters={false}
						showPagination={false}
						showClearButton={false}
					/>
				</Card>
			</div>
		</div>
	);
};
