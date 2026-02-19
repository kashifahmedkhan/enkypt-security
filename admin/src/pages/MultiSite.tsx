import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { Network, RefreshCw, PlayCircle } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Alert } from '@/components/ui/Alert';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { getMultisiteOverview, bulkScanMultisite } from '@/api/client';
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
	if (status === 'complete') return 'success';
	if (status === 'running') return 'info';
	if (status === 'failed') return 'danger';
	if (status === 'not_run') return 'warning';
	return 'neutral';
};

export const MultiSite: React.FC = () => {
	const [overview, setOverview] = useState<MultisiteOverview | null>(null);
	const [isLoading, setIsLoading] = useState(true);
	const [isBulkScanning, setIsBulkScanning] = useState(false);
	const [error, setError] = useState<string | null>(null);
	const [message, setMessage] = useState<string | null>(null);
	const [selectedSites, setSelectedSites] = useState<number[]>([]);

	const isNetworkContext =
		window.wpcipherData?.isMultisite && window.wpcipherData?.isNetwork;

	const loadOverview = useCallback(async () => {
		setIsLoading(true);
		setError(null);
		try {
			const res = await getMultisiteOverview();
			if (res.success && res.data) {
				setOverview(res.data);
				const allSiteIds = res.data.sites.map((site) => site.blog_id);
				const limit = res.data.license.site_limit;
				if (
					!res.data.license.within_limit &&
					limit > 0 &&
					allSiteIds.length > limit
				) {
					setSelectedSites(allSiteIds.slice(0, limit));
				} else {
					setSelectedSites(allSiteIds);
				}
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

	const isAllSelected = useMemo(() => {
		if (!overview) return false;
		if (overview.sites.length === 0) return false;
		return overview.sites.every((site) =>
			selectedSites.includes(site.blog_id),
		);
	}, [overview, selectedSites]);

	const toggleSite = (siteId: number) => {
		setSelectedSites((prev) =>
			prev.includes(siteId)
				? prev.filter((id) => id !== siteId)
				: [...prev, siteId],
		);
	};

	const toggleSelectAll = () => {
		if (!overview) return;
		if (isAllSelected) {
			setSelectedSites([]);
			return;
		}
		const allSiteIds = overview.sites.map((site) => site.blog_id);
		if (
			!overview.license.within_limit &&
			overview.license.site_limit > 0 &&
			allSiteIds.length > overview.license.site_limit
		) {
			setSelectedSites(allSiteIds.slice(0, overview.license.site_limit));
			return;
		}
		setSelectedSites(allSiteIds);
	};

	const handleBulkScan = async () => {
		if (selectedSites.length === 0) {
			setMessage('Select at least one subsite before starting a bulk scan.');
			return;
		}

		setIsBulkScanning(true);
		setError(null);
		setMessage(null);

		try {
			const res = await bulkScanMultisite(selectedSites);
			if (res.success && res.data) {
				setMessage(
					`Bulk scan started for ${res.data.total_sites} subsite(s).`,
				);
				await loadOverview();
			} else {
				setError(res.message ?? 'Bulk scan failed to start.');
			}
		} catch {
			setError('Bulk scan failed to start.');
		} finally {
			setIsBulkScanning(false);
		}
	};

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
						Monitor security posture and run scans across your
						network subsites.
					</p>
				</div>
				<div className="flex gap-2">
					<Button
						variant="secondary"
						size="sm"
						onClick={() => loadOverview()}
					>
						<RefreshCw className="h-4 w-4" />
						Refresh
					</Button>
					<Button
						variant="primary"
						size="sm"
						onClick={handleBulkScan}
						isLoading={isBulkScanning}
						disabled={selectedSites.length === 0}
					>
						<PlayCircle className="h-4 w-4" />
						Bulk Scan ({selectedSites.length})
					</Button>
				</div>
			</div>

			{error && (
				<Alert variant="danger" title="Request Failed">
					{error}
				</Alert>
			)}

			{message && <Alert variant="info">{message}</Alert>}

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
				description="Select subsites and launch bulk malware scans."
				padding={false}
			>
				<div className="overflow-x-auto">
					<table className="w-full text-left text-sm">
						<thead className="bg-slate-900/60 text-slate-300">
							<tr>
								<th className="px-4 py-3 w-10">
									<input
										type="checkbox"
										checked={isAllSelected}
										onChange={toggleSelectAll}
										className="rounded border-slate-600 bg-slate-800"
									/>
								</th>
								<th className="px-4 py-3">Site</th>
								<th className="px-4 py-3">Health</th>
								<th className="px-4 py-3">Threats</th>
								<th className="px-4 py-3">Vulnerabilities</th>
								<th className="px-4 py-3">WAF Today</th>
								<th className="px-4 py-3">Last Scan</th>
							</tr>
						</thead>
						<tbody>
							{overview?.sites.map((site) => (
								<tr
									key={site.blog_id}
									className="border-t border-slate-700/50 text-slate-200"
								>
									<td className="px-4 py-3">
										<input
											type="checkbox"
											checked={selectedSites.includes(
												site.blog_id,
											)}
											onChange={() =>
												toggleSite(site.blog_id)
											}
											className="rounded border-slate-600 bg-slate-800"
										/>
									</td>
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
											{site.last_scan_status}
										</Badge>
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
