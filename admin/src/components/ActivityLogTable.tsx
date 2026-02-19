import React, { useEffect, useState, useCallback } from 'react';
import {
	Activity,
	ChevronLeft,
	ChevronRight,
	RefreshCw,
	Trash2,
	Filter,
} from 'lucide-react';
import { getLogs, clearLogs } from '@/api/client';
import type { LogEntry } from '@/api/types';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Select } from '@/components/ui/Select';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function formatDate(dateStr: string): string {
	try {
		return new Intl.DateTimeFormat('en-US', {
			month: 'short',
			day: 'numeric',
			hour: '2-digit',
			minute: '2-digit',
		}).format(new Date(dateStr));
	} catch {
		return dateStr;
	}
}

function severityVariant(
	severity: LogEntry['severity'],
): 'danger' | 'warning' | 'info' | 'neutral' {
	switch (severity) {
		case 'critical':
			return 'danger';
		case 'warning':
			return 'warning';
		case 'info':
		default:
			return 'info';
	}
}

function eventTypeLabel(type: string): string {
	const labels: Record<string, string> = {
		login_failed: 'Login Failed',
		login_lockout: 'IP Lockout',
		login_success: 'Login Success',
		login_unlocked: 'IP Unlocked',
		logs_cleared: 'Logs Cleared',
	};
	return labels[type] ?? type.replace(/_/g, ' ');
}

// ---------------------------------------------------------------------------
// Types
// ---------------------------------------------------------------------------

interface ActivityLogTableProps {
	/** Max rows to fetch per page. */
	limit?: number;
	/** Show severity/event-type filter bar. */
	showFilters?: boolean;
	/** Show prev/next pagination controls. */
	showPagination?: boolean;
	/** Show the "Clear Logs" button. */
	showClearButton?: boolean;
}

const EVENT_TYPE_OPTIONS = [
	{ value: '', label: 'All Events' },
	{ value: 'login_failed', label: 'Login Failed' },
	{ value: 'login_lockout', label: 'IP Lockout' },
	{ value: 'login_success', label: 'Login Success' },
	{ value: 'login_unlocked', label: 'IP Unlocked' },
	{ value: 'logs_cleared', label: 'Logs Cleared' },
];

const SEVERITY_OPTIONS = [
	{ value: '', label: 'All Severities' },
	{ value: 'info', label: 'Info' },
	{ value: 'warning', label: 'Warning' },
	{ value: 'critical', label: 'Critical' },
];

// ---------------------------------------------------------------------------
// Component
// ---------------------------------------------------------------------------

export const ActivityLogTable: React.FC<ActivityLogTableProps> = ({
	limit = 20,
	showFilters = true,
	showPagination = true,
	showClearButton = true,
}) => {
	const [logs, setLogs] = useState<LogEntry[]>([]);
	const [total, setTotal] = useState(0);
	const [offset, setOffset] = useState(0);
	const [isLoading, setIsLoading] = useState(false);
	const [isClearing, setIsClearing] = useState(false);
	const [severity, setSeverity] = useState('');
	const [eventType, setEventType] = useState('');
	const [error, setError] = useState<string | null>(null);

	const fetchLogs = useCallback(async () => {
		setIsLoading(true);
		try {
			const res = await getLogs({
				limit,
				offset,
				severity: severity || undefined,
				eventType: eventType || undefined,
			});
			if (res.success) {
				setLogs(res.data.logs);
				setTotal(res.data.total);
				setError(null);
			}
		} catch {
			setError('Could not load activity log.');
		} finally {
			setIsLoading(false);
		}
	}, [limit, offset, severity, eventType]);

	// Refetch whenever filters or page changes.
	useEffect(() => {
		fetchLogs();
	}, [fetchLogs]);

	// Reset to page 1 when filters change.
	useEffect(() => {
		setOffset(0);
	}, [severity, eventType]);

	const handleClearLogs = async () => {
		if (
			!window.confirm(
				'Are you sure you want to permanently delete all activity logs?',
			)
		) {
			return;
		}
		setIsClearing(true);
		try {
			const res = await clearLogs();
			if (res.success) {
				setLogs([]);
				setTotal(0);
				setOffset(0);
			}
		} catch {
			// Ignore
		} finally {
			setIsClearing(false);
		}
	};

	const totalPages = Math.ceil(total / limit);
	const currentPage = Math.floor(offset / limit) + 1;
	const hasPrev = offset > 0;
	const hasNext = offset + limit < total;

	// ---------------------------------------------------------------------------
	// Render
	// ---------------------------------------------------------------------------

	return (
		<div className="space-y-4">
			{/* Toolbar */}
			{(showFilters || showClearButton) && (
				<div className="flex flex-wrap items-center gap-3">
					{showFilters && (
						<>
							<div className="flex items-center gap-1.5 text-sm text-slate-400">
								<Filter className="h-4 w-4" />
								<span>Filter:</span>
							</div>

							<div className="w-40">
								<Select
									options={SEVERITY_OPTIONS}
									value={severity}
									onChange={(e) => setSeverity(e.target.value)}
								/>
							</div>

							<div className="w-44">
								<Select
									options={EVENT_TYPE_OPTIONS}
									value={eventType}
									onChange={(e) => setEventType(e.target.value)}
								/>
							</div>
						</>
					)}

					<div className="ml-auto flex items-center gap-2">
						<Button
							variant="ghost"
							size="sm"
							onClick={fetchLogs}
							disabled={isLoading}
							aria-label="Refresh logs"
						>
							<RefreshCw
								className={`h-4 w-4 ${isLoading ? 'animate-spin' : ''}`}
							/>
							Refresh
						</Button>

						{showClearButton && (
							<Button
								variant="danger"
								size="sm"
								onClick={handleClearLogs}
								disabled={isClearing || logs.length === 0}
							>
								<Trash2 className="h-4 w-4" />
								Clear Logs
							</Button>
						)}
					</div>
				</div>
			)}

			{/* Error */}
			{error && (
				<Alert variant="danger" onDismiss={() => setError(null)}>
					{error}
				</Alert>
			)}

			{/* Table */}
			<div className="rounded-xl border border-slate-700/50 overflow-hidden">
				{isLoading ? (
					<div className="flex items-center justify-center py-16">
						<LoadingSpinner size="md" />
					</div>
				) : logs.length === 0 ? (
					<div className="flex flex-col items-center justify-center py-16 text-center">
						<Activity className="h-10 w-10 text-slate-600 mb-3" />
						<p className="text-sm text-slate-400">
							No activity logged yet. Events will appear here as
							they occur.
						</p>
					</div>
				) : (
					<table className="w-full text-sm">
						<thead>
							<tr className="border-b border-slate-700/50 bg-slate-800/60">
								<th className="text-left px-4 py-3 font-medium text-slate-400 whitespace-nowrap">
									Date
								</th>
								<th className="text-left px-4 py-3 font-medium text-slate-400 whitespace-nowrap">
									Event
								</th>
								<th className="text-left px-4 py-3 font-medium text-slate-400 whitespace-nowrap">
									Severity
								</th>
								<th className="text-left px-4 py-3 font-medium text-slate-400 whitespace-nowrap hidden md:table-cell">
									IP Address
								</th>
								<th className="text-left px-4 py-3 font-medium text-slate-400 whitespace-nowrap hidden lg:table-cell">
									User
								</th>
								<th className="text-left px-4 py-3 font-medium text-slate-400">
									Description
								</th>
							</tr>
						</thead>
						<tbody>
							{logs.map((log, idx) => (
								<tr
									key={log.id}
									className={`border-b border-slate-700/30 transition-colors hover:bg-slate-800/40 ${
										idx % 2 === 0
											? 'bg-slate-900/20'
											: 'bg-transparent'
									}`}
								>
									<td className="px-4 py-3 text-slate-400 whitespace-nowrap">
										{formatDate(log.created_at)}
									</td>
									<td className="px-4 py-3 text-slate-300 whitespace-nowrap font-medium">
										{eventTypeLabel(log.event_type)}
									</td>
									<td className="px-4 py-3 whitespace-nowrap">
										<Badge
											variant={severityVariant(log.severity)}
											size="sm"
										>
											{log.severity}
										</Badge>
									</td>
									<td className="px-4 py-3 text-slate-400 font-mono text-xs hidden md:table-cell whitespace-nowrap">
										{log.ip_address}
									</td>
									<td className="px-4 py-3 text-slate-400 hidden lg:table-cell whitespace-nowrap">
										{log.username || (
											<span className="text-slate-600 italic">
												—
											</span>
										)}
									</td>
									<td className="px-4 py-3 text-slate-300 max-w-xs truncate">
										{log.description}
									</td>
								</tr>
							))}
						</tbody>
					</table>
				)}
			</div>

			{/* Pagination */}
			{showPagination && total > limit && (
				<div className="flex items-center justify-between text-sm">
					<span className="text-slate-500">
						Showing{' '}
						<span className="text-slate-300">
							{offset + 1}–{Math.min(offset + limit, total)}
						</span>{' '}
						of{' '}
						<span className="text-slate-300">{total}</span> events
					</span>

					<div className="flex items-center gap-2">
						<span className="text-slate-500">
							Page {currentPage} of {totalPages}
						</span>
						<Button
							variant="ghost"
							size="sm"
							onClick={() =>
								setOffset(Math.max(0, offset - limit))
							}
							disabled={!hasPrev || isLoading}
							aria-label="Previous page"
						>
							<ChevronLeft className="h-4 w-4" />
						</Button>
						<Button
							variant="ghost"
							size="sm"
							onClick={() => setOffset(offset + limit)}
							disabled={!hasNext || isLoading}
							aria-label="Next page"
						>
							<ChevronRight className="h-4 w-4" />
						</Button>
					</div>
				</div>
			)}
		</div>
	);
};
