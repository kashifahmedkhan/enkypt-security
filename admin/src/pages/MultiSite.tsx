import React, { useCallback, useEffect, useState } from 'react';
import { Network, RefreshCw } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Alert } from '@/components/ui/Alert';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { getMultisiteOverview } from '@/api/client';
import type { MultisiteOverview } from '@/api/types';

const getScoreVariant = (score: number): 'success' | 'info' | 'warning' | 'danger' => {
	if (score >= 90) return 'success';
	if (score >= 75) return 'info';
	if (score >= 60) return 'warning';
	return 'danger';
};

const getScanStatusVariant = (
	status: string,
): 'success' | 'info' | 'warning' | 'danger' | 'neutral' => {
	if (status === 'completed' || status === 'complete') return 'success';
	if (status === 'running') return 'info';
	if (status === 'queued') return 'warning';
	if (status === 'failed') return 'danger';
	if (status === 'not_run') return 'warning';
	return 'neutral';
};

const formatScanResult = (status: string, progress: number): string => {
	if (status === 'running') {
		return `running (${Math.max(0, Math.min(100, progress))}%)`;
	}
	if (status === 'completed' || status === 'complete') {
		return 'completed';
	}
	if (status === 'not_run') {
		return 'not run';
	}
	return status;
};

const formatLastScanDate = (value: string): string => {
	if (!value) {
		return 'Never';
	}

	const normalized = value.includes(' ')
		? value.replace(' ', 'T')
		: value;
	const parsedDate = new Date(normalized);
	if (Number.isNaN(parsedDate.getTime())) {
		return value;
	}

	return parsedDate.toLocaleString();
};

export const MultiSite: React.FC = () => {
	const [overview, setOverview] = useState<MultisiteOverview | null>(null);
	const [isLoading, setIsLoading] = useState(true);
	const [error, setError] = useState<string | null>(null);

	const isNetworkContext =
		window.cipherwizData?.isMultisite && window.cipherwizData?.isNetwork;

	const loadOverview = useCallback(async () => {
		setIsLoading(true);
		setError(null);
		try {
			const res = await getMultisiteOverview();
			if (res.success && res.data) {
				setOverview(res.data);
			} else {
				setError(res.message ?? 'Failed to load multisite overview.');
			}
		} catch {
			setError('Failed to load multisite overview.');
		} finally {
			setIsLoading(false);
		}
	}, []);

	useEffect(() => {
		if (!isNetworkContext) {
			setIsLoading(false);
			return;
		}

		loadOverview();
	}, [isNetworkContext, loadOverview]);

	useEffect(() => {
		if (!overview) return;

		const hasActiveScan = overview.sites.some(
			(site) =>
				site.last_scan_status === 'queued' ||
				site.last_scan_status === 'running',
		);
		if (!hasActiveScan) return;

		const interval = window.setInterval(() => {
			void loadOverview();
		}, 8000);

		return () => window.clearInterval(interval);
	}, [overview, loadOverview]);

	if (!isNetworkContext) {
		return (
			<div className="space-y-6">
				<Alert variant="info" title="Network Context Required">
					The multi-site dashboard is only available in WordPress
					network admin on multisite installations.
				</Alert>
			</div>
		);
	}

	if (isLoading) {
		return (
			<div className="flex items-center justify-center py-24">
				<LoadingSpinner size="lg" />
			</div>
		);
	}

	return (
		<div className="space-y-6">
			<div className="flex items-start justify-between gap-4">
				<div>
					<h1 className="text-2xl font-bold text-white flex items-center gap-2">
						<Network className="h-6 w-6 text-blue-400" />
						Multi-Site Security
					</h1>
					<p className="text-slate-400 mt-1">
						Monitor security posture and latest scan outcomes
						across all network subsites.
					</p>
				</div>
				<Button variant="secondary" size="sm" onClick={() => loadOverview()}>
					<RefreshCw className="h-4 w-4" />
					Refresh
				</Button>
			</div>

			{error && (
				<Alert variant="danger" title="Request Failed">
					{error}
				</Alert>
			)}

			{overview && !overview.license.within_limit && (
				<Alert variant="warning" title="Subsite Limit Reached">
					{overview.license.message}
				</Alert>
			)}

			{overview && (
				<div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
					<Card>
						<p className="text-sm text-slate-400">Subsites</p>
						<p className="text-2xl font-bold text-white mt-1">
							{overview.totals.sites}
						</p>
					</Card>
					<Card>
						<p className="text-sm text-slate-400">
							Avg Health Score
						</p>
						<p className="text-2xl font-bold text-white mt-1">
							{overview.totals.average_health_score}
						</p>
					</Card>
					<Card>
						<p className="text-sm text-slate-400">Open Threats</p>
						<p className="text-2xl font-bold text-white mt-1">
							{overview.totals.open_threats}
						</p>
					</Card>
					<Card>
						<p className="text-sm text-slate-400">
							Open Vulnerabilities
						</p>
						<p className="text-2xl font-bold text-white mt-1">
							{overview.totals.open_vulnerabilities}
						</p>
					</Card>
				</div>
			)}

			<Card
				title="Subsite Security Status"
				description="Security and last scan results for each subsite."
				padding={false}
			>
				<div className="overflow-x-auto">
					<table className="w-full text-left text-sm">
						<thead className="bg-slate-900/60 text-slate-300">
							<tr>
								<th className="px-4 py-3">Site</th>
								<th className="px-4 py-3">Health</th>
								<th className="px-4 py-3">Threats</th>
								<th className="px-4 py-3">Vulnerabilities</th>
								<th className="px-4 py-3">WAF Today</th>
								<th className="px-4 py-3">Scan Result</th>
								<th className="px-4 py-3">Last Scan Date</th>
							</tr>
						</thead>
						<tbody>
							{overview?.sites.map((site) => (
								<tr
									key={site.blog_id}
									className="border-t border-slate-700/50 text-slate-200"
								>
									<td className="px-4 py-3">
										<div className="font-medium text-white">
											{site.name}
										</div>
										<div className="text-xs text-slate-400">
											{site.url}
										</div>
									</td>
									<td className="px-4 py-3">
										<Badge
											variant={getScoreVariant(
												site.health_score,
											)}
										>
											{site.health_score} ({site.health_grade})
										</Badge>
									</td>
									<td className="px-4 py-3">
										{site.open_threats}
									</td>
									<td className="px-4 py-3">
										{site.open_vulnerabilities}
									</td>
									<td className="px-4 py-3">
										{site.waf_blocked_today}
									</td>
									<td className="px-4 py-3">
										<Badge
											variant={getScanStatusVariant(
												site.last_scan_status,
											)}
										>
											{formatScanResult(
												site.last_scan_status,
												site.scan_progress,
											)}
										</Badge>
									</td>
									<td className="px-4 py-3 text-slate-300">
										{formatLastScanDate(site.last_scanned_at)}
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			</Card>
		</div>
	);
};
