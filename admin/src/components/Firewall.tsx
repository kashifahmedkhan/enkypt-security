import React, { useState, useEffect, useCallback } from 'react';
import {
	Shield,
	ShieldOff,
	ShieldCheck,
	Eye,
	RefreshCw,
	Plus,
	Trash2,
} from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { Alert } from '@/components/ui/Alert';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import {
	getWafStats,
	getWafLogs,
	updateWafMode,
	toggleWaf,
	getWafIpList,
	addWafIp,
	removeWafIp,
} from '@/api/client';
import type { WafStats, WafLog, WafIpList } from '@/api/types';

const SEVERITY_BADGE: Record<
	WafLog['severity'],
	'danger' | 'warning' | 'neutral' | 'success'
> = {
	critical: 'danger',
	high: 'warning',
	medium: 'neutral',
	low: 'success',
};

type IpTab = 'blacklist' | 'whitelist';

const ATTACK_TYPE_LABELS: Record<string, string> = {
	wp_specific: 'WordPress Specific',
	sql_injection: 'SQL Injection',
	xss: 'XSS',
	lfi: 'LFI',
	rfi: 'RFI',
};

const formatAttackType = (type: string): string => {
	if (ATTACK_TYPE_LABELS[type]) {
		return ATTACK_TYPE_LABELS[type];
	}

	return type
		.replace(/_/g, ' ')
		.replace(/\b\w/g, (char) => char.toUpperCase());
};

export const Firewall: React.FC = () => {
	const [stats, setStats] = useState<WafStats | null>(null);
	const [logs, setLogs] = useState<WafLog[]>([]);
	const [totalLogs, setTotalLogs] = useState(0);
	const [ipList, setIpList] = useState<WafIpList>({
		whitelist: [],
		blacklist: [],
	});
	const [loading, setLoading] = useState(true);
	const [logsLoading, setLogsLoading] = useState(false);
	const [error, setError] = useState<string | null>(null);
	const [modeUpdating, setModeUpdating] = useState(false);
	const [toggleUpdating, setToggleUpdating] = useState(false);
	const [newIp, setNewIp] = useState('');
	const [ipTab, setIpTab] = useState<IpTab>('blacklist');
	const [ipAdding, setIpAdding] = useState(false);
	const [ipRemoving, setIpRemoving] = useState<string | null>(null);
	const [offset, setOffset] = useState(0);
	const LIMIT = 25;

	const fetchAll = useCallback(async () => {
		setLoading(true);
		setError(null);
		try {
			const [statsRes, logsRes, ipRes] = await Promise.all([
				getWafStats(),
				getWafLogs({ limit: LIMIT, offset: 0 }),
				getWafIpList(),
			]);

			if (statsRes.success) setStats(statsRes.data);
			if (logsRes.success) {
				setLogs(logsRes.data.logs);
				setTotalLogs(logsRes.data.total);
				setOffset(0);
			}
			if (ipRes.success) setIpList(ipRes.data);
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to load WAF data.');
		} finally {
			setLoading(false);
		}
	}, []);

	useEffect(() => {
		fetchAll();
	}, [fetchAll]);

	const fetchLogs = async (newOffset: number) => {
		setLogsLoading(true);
		try {
			const res = await getWafLogs({ limit: LIMIT, offset: newOffset });
			if (res.success) {
				setLogs(res.data.logs);
				setTotalLogs(res.data.total);
				setOffset(newOffset);
			}
		} catch {
			// Non-fatal
		} finally {
			setLogsLoading(false);
		}
	};

	const handleModeToggle = async () => {
		if (!stats) return;
		const newMode = stats.mode === 'block' ? 'monitor' : 'block';
		setModeUpdating(true);
		try {
			await updateWafMode(newMode);
			setStats((prev) => (prev ? { ...prev, mode: newMode } : prev));
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to update mode.');
		} finally {
			setModeUpdating(false);
		}
	};

	const handleToggleEnabled = async () => {
		if (!stats) return;
		const newEnabled = !stats.enabled;
		setToggleUpdating(true);
		try {
			await toggleWaf(newEnabled);
			setStats((prev) => (prev ? { ...prev, enabled: newEnabled } : prev));
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to toggle WAF.');
		} finally {
			setToggleUpdating(false);
		}
	};

	const handleAddIp = async () => {
		const ip = newIp.trim();
		if (!ip) return;
		setIpAdding(true);
		setError(null);
		try {
			const res = await addWafIp(ip, ipTab);
			if (res.success) {
				setNewIp('');
				const ipRes = await getWafIpList();
				if (ipRes.success) setIpList(ipRes.data);
			} else {
				setError(res.message ?? 'IP is invalid or already in the list.');
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to add IP.');
		} finally {
			setIpAdding(false);
		}
	};

	const handleRemoveIp = async (ip: string, list: IpTab) => {
		setIpRemoving(ip);
		try {
			await removeWafIp(ip, list);
			const ipRes = await getWafIpList();
			if (ipRes.success) setIpList(ipRes.data);
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to remove IP.');
		} finally {
			setIpRemoving(null);
		}
	};

	if (loading) {
		return (
			<div className="flex justify-center py-16">
				<LoadingSpinner />
			</div>
		);
	}

	const isBlocking = stats?.mode === 'block';
	const isEnabled = stats?.enabled ?? false;
	const attackTypeEntries = stats
		? Object.entries(stats.by_type).sort(([, a], [, b]) => b - a)
		: [];
	const totalAttackEvents = attackTypeEntries.reduce(
		(total, [, count]) => total + count,
		0,
	);

	return (
		<div className="space-y-6">
			{error && (
				<Alert variant="danger" onDismiss={() => setError(null)}>
					{error}
				</Alert>
			)}

			{/* Controls + Status */}
			<Card>
				<div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
					<div>
						<h2 className="text-lg font-semibold text-white">
							Web Application Firewall
						</h2>
						<p className="text-sm text-slate-400 mt-0.5">
							Real-time request filtering against SQL injection, XSS,
							LFI, and more
						</p>
					</div>

					<div className="flex items-center gap-3">
						{/* Enable/disable */}
						<Button
							variant={isEnabled ? 'secondary' : 'primary'}
							size="sm"
							onClick={handleToggleEnabled}
							isLoading={toggleUpdating}
						>
							{isEnabled ? (
								<>
									<ShieldOff className="h-4 w-4" />
									Disable WAF
								</>
							) : (
								<>
									<ShieldCheck className="h-4 w-4" />
									Enable WAF
								</>
							)}
						</Button>

						{/* Mode toggle */}
						{isEnabled && (
							<Button
								variant={isBlocking ? 'danger' : 'secondary'}
								size="sm"
								onClick={handleModeToggle}
								isLoading={modeUpdating}
							>
								{isBlocking ? (
									<>
										<Shield className="h-4 w-4" />
										Block Mode
									</>
								) : (
									<>
										<Eye className="h-4 w-4" />
										Monitor Mode
									</>
								)}
							</Button>
						)}

						<Button
							variant="ghost"
							size="sm"
							onClick={fetchAll}
							aria-label="Refresh WAF data"
						>
							<RefreshCw className="h-4 w-4" />
						</Button>
					</div>
				</div>

				{/* Status bar */}
				<div className="mt-4 flex items-center gap-3">
					<Badge variant={isEnabled ? 'success' : 'neutral'}>
						{isEnabled ? 'Active' : 'Disabled'}
					</Badge>
					{isEnabled && (
						<Badge variant={isBlocking ? 'danger' : 'warning'}>
							{isBlocking ? 'Block Mode' : 'Monitor Mode'}
						</Badge>
					)}
					{!isEnabled && (
						<p className="text-sm text-slate-400">
							Enable the WAF to start filtering requests.
						</p>
					)}
				</div>
			</Card>

			{/* Stats */}
			{stats && (
				<div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
					{[
						{
							label: 'Blocked Today',
							value: stats.total_today,
							color: 'text-red-400',
						},
						{
							label: 'This Week',
							value: stats.total_week,
							color: 'text-orange-400',
						},
						{
							label: 'This Month',
							value: stats.total_month,
							color: 'text-yellow-400',
						},
					].map((stat) => (
						<Card key={stat.label}>
							<div className="text-center py-2">
								<div
									className={`text-3xl font-bold ${stat.color}`}
								>
									{stat.value.toLocaleString()}
								</div>
								<div className="text-sm text-slate-400 mt-1">
									{stat.label}
								</div>
							</div>
						</Card>
					))}
				</div>
			)}

			{/* Attack type breakdown */}
			{attackTypeEntries.length > 0 && (
				<Card title="Attack Types (Last 30 Days)">
					<div className="space-y-1.5">
						{attackTypeEntries.map(([type, count]) => {
							const pct =
								totalAttackEvents > 0
									? Math.round((count / totalAttackEvents) * 100)
									: 0;

							return (
								<div
									key={type}
									className="flex items-start gap-3 py-2 border-b border-slate-700/40 last:border-0"
								>
									<Shield className="h-4 w-4 text-red-400 shrink-0 mt-0.5" />
									<div className="flex-1 min-w-0">
										<p className="text-sm text-white font-medium">
											{formatAttackType(type)}
										</p>
										<p className="text-xs text-slate-400 mt-0.5">
											{count} blocked requests ({pct}% of 30-day WAF events)
										</p>
									</div>
									<Badge
										variant="danger"
										className="ml-auto shrink-0"
									>
										{count}
									</Badge>
								</div>
							);
						})}
					</div>
				</Card>
			)}

			{/* Event log */}
			<Card
				title={`Event Log (${totalLogs.toLocaleString()} events)`}
				description="Recent WAF events — both blocked and monitored requests"
			>
				{logsLoading ? (
					<div className="flex justify-center py-8">
						<LoadingSpinner />
					</div>
				) : logs.length === 0 ? (
					<p className="text-sm text-slate-400 py-6 text-center">
						No WAF events recorded yet.
					</p>
				) : (
					<>
						<div className="overflow-x-auto">
							<table className="w-full text-sm">
								<thead>
									<tr className="text-left border-b border-slate-700">
										<th className="pb-2 pr-4 text-slate-400 font-medium">
											Severity
										</th>
										<th className="pb-2 pr-4 text-slate-400 font-medium">
											IP Address
										</th>
										<th className="pb-2 pr-4 text-slate-400 font-medium">
											Attack Type
										</th>
										<th className="pb-2 pr-4 text-slate-400 font-medium hidden md:table-cell">
											Rule
										</th>
										<th className="pb-2 text-slate-400 font-medium">
											Time
										</th>
									</tr>
								</thead>
								<tbody className="divide-y divide-slate-700/50">
									{logs.map((log) => (
										<tr key={log.id} className="group">
											<td className="py-2.5 pr-4">
												<Badge
													variant={
														SEVERITY_BADGE[
															log.severity
														]
													}
												>
													{log.severity.toUpperCase()}
												</Badge>
											</td>
											<td className="py-2.5 pr-4 font-mono text-xs text-slate-300">
												{log.ip_address}
											</td>
											<td className="py-2.5 pr-4 text-slate-400 capitalize">
												{log.attack_type.replace(/_/g, ' ')}
											</td>
											<td className="py-2.5 pr-4 text-xs text-slate-500 hidden md:table-cell max-w-xs truncate">
												{log.rule_matched}
											</td>
											<td className="py-2.5 text-xs text-slate-500">
												{new Date(
													log.created_at,
												).toLocaleString()}
											</td>
										</tr>
									))}
								</tbody>
							</table>
						</div>

						{/* Pagination */}
						{totalLogs > LIMIT && (
							<div className="flex items-center justify-between mt-4 pt-4 border-t border-slate-700">
								<span className="text-xs text-slate-400">
									Showing {offset + 1}–
									{Math.min(offset + LIMIT, totalLogs)} of{' '}
									{totalLogs}
								</span>
								<div className="flex gap-2">
									<Button
										variant="ghost"
										size="sm"
										disabled={offset === 0}
										onClick={() =>
											fetchLogs(
												Math.max(0, offset - LIMIT),
											)
										}
									>
										Previous
									</Button>
									<Button
										variant="ghost"
										size="sm"
										disabled={offset + LIMIT >= totalLogs}
										onClick={() =>
											fetchLogs(offset + LIMIT)
										}
									>
										Next
									</Button>
								</div>
							</div>
						)}
					</>
				)}
			</Card>

			{/* IP Management */}
			<Card title="IP Management" description="Whitelist trusted IPs or blacklist known attackers">
				{/* List type tabs */}
				<div className="flex rounded-lg overflow-hidden border border-slate-600 w-fit mb-4">
					{(['blacklist', 'whitelist'] as IpTab[]).map((tab) => (
						<button
							key={tab}
							onClick={() => setIpTab(tab)}
							className={`px-4 py-1.5 text-sm font-medium capitalize transition-colors ${
								ipTab === tab
									? 'bg-blue-600 text-white'
									: 'bg-slate-700 text-slate-300 hover:bg-slate-600'
							}`}
						>
							{tab}{' '}
							<span className="text-xs opacity-70">
								({ipList[tab].length})
							</span>
						</button>
					))}
				</div>

				{/* Add IP */}
				<div className="flex gap-2 mb-4">
					<input
						type="text"
						value={newIp}
						onChange={(e) => setNewIp(e.target.value)}
						onKeyDown={(e) => e.key === 'Enter' && handleAddIp()}
						placeholder="Enter IP address (e.g. 192.168.1.1)"
						aria-label={`Add IP to ${ipTab}`}
						className="flex-1 px-3 py-2 rounded-lg bg-slate-700 border border-slate-600 text-white text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
					/>
					<Button
						variant="primary"
						size="sm"
						onClick={handleAddIp}
						isLoading={ipAdding}
						disabled={!newIp.trim()}
					>
						<Plus className="h-4 w-4" />
						Add to {ipTab}
					</Button>
				</div>

				{/* IP list */}
				{ipList[ipTab].length === 0 ? (
					<p className="text-sm text-slate-400 py-4 text-center">
						No IPs in the {ipTab}.
					</p>
				) : (
					<ul className="space-y-1.5">
						{ipList[ipTab].map((ip) => (
							<li
								key={ip}
								className="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-700/40"
							>
								<span className="font-mono text-sm text-slate-300">
									{ip}
								</span>
								<button
									onClick={() =>
										handleRemoveIp(ip, ipTab)
									}
									disabled={ipRemoving === ip}
									className="p-1 rounded text-slate-400 hover:text-red-400 transition-colors disabled:opacity-50"
									aria-label={`Remove ${ip}`}
								>
									{ipRemoving === ip ? (
										<LoadingSpinner size="sm" />
									) : (
										<Trash2 className="h-4 w-4" />
									)}
								</button>
							</li>
						))}
					</ul>
				)}
			</Card>
		</div>
	);
};
