import React, { useEffect, useState, useCallback } from 'react';
import {
	ShieldCheck,
	ShieldAlert,
	ShieldQuestion,
	RefreshCw,
	DatabaseZap,
	FileWarning,
	FilePlus,
	FileX,
	Clock,
	CheckCircle,
} from 'lucide-react';
import {
	getFileIntegrity,
	setFileIntegrityBaseline,
	runFileIntegrityCheck,
} from '@/api/client';
import type { FileIntegrityResult, FileChange } from '@/api/types';
import { Alert } from '@/components/ui/Alert';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function formatDate(dateStr: string | null): string {
	if (!dateStr) return 'Never';
	try {
		return new Intl.DateTimeFormat('en-US', {
			month: 'short',
			day: 'numeric',
			year: 'numeric',
			hour: '2-digit',
			minute: '2-digit',
		}).format(new Date(dateStr));
	} catch {
		return dateStr;
	}
}

// ---------------------------------------------------------------------------
// Sub-components
// ---------------------------------------------------------------------------

interface StatusHeaderProps {
	status: FileIntegrityResult['status'];
	changedCount: number;
}

const StatusHeader: React.FC<StatusHeaderProps> = ({
	status,
	changedCount,
}) => {
	if (status === 'no_baseline') {
		return (
			<div className="flex items-center gap-3">
				<div className="p-3 rounded-xl bg-slate-700/40">
					<ShieldQuestion className="h-7 w-7 text-slate-400" />
				</div>
				<div>
					<p className="font-semibold text-white">No Baseline Set</p>
					<p className="text-sm text-slate-400">
						Set a baseline to start monitoring
					</p>
				</div>
			</div>
		);
	}

	if (status === 'not_checked') {
		return (
			<div className="flex items-center gap-3">
				<div className="p-3 rounded-xl bg-blue-500/10">
					<ShieldCheck className="h-7 w-7 text-blue-400" />
				</div>
				<div>
					<p className="font-semibold text-white">
						Baseline Set — Not Checked Yet
					</p>
					<p className="text-sm text-slate-400">
						Run a check to compare against baseline
					</p>
				</div>
			</div>
		);
	}

	if (status === 'clean') {
		return (
			<div className="flex items-center gap-3">
				<div className="p-3 rounded-xl bg-green-500/10">
					<ShieldCheck className="h-7 w-7 text-green-400" />
				</div>
				<div>
					<p className="font-semibold text-white">
						All Files Intact
					</p>
					<p className="text-sm text-slate-400">
						No changes detected since baseline
					</p>
				</div>
				<Badge variant="success" size="md">
					Clean
				</Badge>
			</div>
		);
	}

	// changed
	return (
		<div className="flex items-center gap-3">
			<div className="p-3 rounded-xl bg-red-500/10">
				<ShieldAlert className="h-7 w-7 text-red-400" />
			</div>
			<div>
				<p className="font-semibold text-white">
					{changedCount} File{changedCount !== 1 ? 's' : ''} Changed
				</p>
				<p className="text-sm text-slate-400">
					Core files differ from baseline
				</p>
			</div>
			<Badge variant="danger" size="md">
				{changedCount} Changed
			</Badge>
		</div>
	);
};

interface ChangeTypeIconProps {
	type: FileChange['type'];
}

const ChangeTypeIcon: React.FC<ChangeTypeIconProps> = ({ type }) => {
	if (type === 'modified')
		return <FileWarning className="h-4 w-4 text-yellow-400 shrink-0" />;
	if (type === 'added')
		return <FilePlus className="h-4 w-4 text-green-400 shrink-0" />;
	return <FileX className="h-4 w-4 text-red-400 shrink-0" />;
};

interface ChangedFilesListProps {
	files: FileChange[];
}

const ChangedFilesList: React.FC<ChangedFilesListProps> = ({ files }) => {
	const [expanded, setExpanded] = useState(false);
	const visible = expanded ? files : files.slice(0, 10);

	return (
		<div className="mt-4 rounded-lg border border-slate-700/50 overflow-hidden">
			<div className="px-4 py-2.5 bg-slate-800/60 border-b border-slate-700/50 flex items-center justify-between">
				<span className="text-sm font-medium text-slate-300">
					Changed Files
				</span>
				<div className="flex items-center gap-3 text-xs text-slate-500">
					<span className="flex items-center gap-1">
						<FileWarning className="h-3.5 w-3.5 text-yellow-400" />
						Modified
					</span>
					<span className="flex items-center gap-1">
						<FilePlus className="h-3.5 w-3.5 text-green-400" />
						Added
					</span>
					<span className="flex items-center gap-1">
						<FileX className="h-3.5 w-3.5 text-red-400" />
						Deleted
					</span>
				</div>
			</div>

			<div className="divide-y divide-slate-700/30">
				{visible.map((change, i) => (
					<div
						key={i}
						className="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-800/30 transition-colors"
					>
						<ChangeTypeIcon type={change.type} />
						<span className="font-mono text-xs text-slate-300 truncate flex-1">
							{change.file}
						</span>
						<Badge
							variant={
								change.type === 'modified'
									? 'warning'
									: change.type === 'added'
										? 'success'
										: 'danger'
							}
							size="sm"
						>
							{change.type}
						</Badge>
					</div>
				))}
			</div>

			{files.length > 10 && (
				<button
					onClick={() => setExpanded(!expanded)}
					className="w-full px-4 py-2.5 text-xs text-blue-400 hover:text-blue-300 bg-slate-800/40 hover:bg-slate-800/60 transition-colors text-center"
				>
					{expanded
						? 'Show fewer'
						: `Show ${files.length - 10} more files`}
				</button>
			)}
		</div>
	);
};

// ---------------------------------------------------------------------------
// Main component
// ---------------------------------------------------------------------------

export const FileIntegrityCard: React.FC = () => {
	const [result, setResult] = useState<FileIntegrityResult | null>(null);
	const [isLoading, setIsLoading] = useState(true);
	const [isSettingBaseline, setIsSettingBaseline] = useState(false);
	const [isRunningCheck, setIsRunningCheck] = useState(false);
	const [baselineSuccess, setBaselineSuccess] = useState(false);
	const [error, setError] = useState<string | null>(null);

	const fetchStatus = useCallback(async () => {
		setIsLoading(true);
		try {
			const res = await getFileIntegrity();
			if (res.success) {
				setResult(res.data);
				setError(null);
			}
		} catch {
			setError('Could not load file integrity status.');
		} finally {
			setIsLoading(false);
		}
	}, []);

	useEffect(() => {
		fetchStatus();
	}, [fetchStatus]);

	const handleSetBaseline = async () => {
		if (
			!window.confirm(
				'This will replace the existing baseline with the current state of all monitored files. Continue?',
			)
		) {
			return;
		}
		setIsSettingBaseline(true);
		setBaselineSuccess(false);
		try {
			const res = await setFileIntegrityBaseline();
			if (res.success) {
				setBaselineSuccess(true);
				setError(null);
				setTimeout(() => setBaselineSuccess(false), 4000);
				await fetchStatus();
			}
		} catch {
			setError('Failed to set baseline. Please try again.');
		} finally {
			setIsSettingBaseline(false);
		}
	};

	const handleRunCheck = async () => {
		setIsRunningCheck(true);
		try {
			const res = await runFileIntegrityCheck();
			if (res.success) {
				setResult(res.data);
				setError(null);
			}
		} catch {
			setError('File integrity check failed. Please try again.');
		} finally {
			setIsRunningCheck(false);
		}
	};

	if (isLoading) {
		return (
			<div className="flex items-center justify-center py-16">
				<LoadingSpinner size="md" />
			</div>
		);
	}

	const status = result?.status ?? 'no_baseline';
	const changedCount = result?.changed.length ?? 0;

	return (
		<div className="space-y-5">
			{/* Error */}
			{error && (
				<Alert variant="danger" onDismiss={() => setError(null)}>
					{error}
				</Alert>
			)}

			{/* Status header */}
			<StatusHeader status={status} changedCount={changedCount} />

			{/* Stats row */}
			{result && status !== 'no_baseline' && (
				<div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
					<div className="rounded-lg bg-slate-800/50 border border-slate-700/40 p-3">
						<p className="text-xs text-slate-500 mb-1">
							Files Monitored
						</p>
						<p className="text-lg font-bold text-white">
							{result.baseline_file_count.toLocaleString()}
						</p>
					</div>

					<div className="rounded-lg bg-slate-800/50 border border-slate-700/40 p-3">
						<p className="text-xs text-slate-500 mb-1">
							Baseline WP Version
						</p>
						<p className="text-lg font-bold text-white">
							{result.baseline_wp_version ?? '—'}
						</p>
					</div>

					<div className="rounded-lg bg-slate-800/50 border border-slate-700/40 p-3 col-span-2 sm:col-span-1">
						<p className="text-xs text-slate-500 mb-1 flex items-center gap-1">
							<Clock className="h-3.5 w-3.5" />
							Last Check
						</p>
						<p className="text-sm font-medium text-slate-300">
							{formatDate(result.last_check)}
						</p>
					</div>
				</div>
			)}

			{/* Baseline date */}
			{result?.baseline_set_at && (
				<p className="text-xs text-slate-500">
					Baseline set:{' '}
					<span className="text-slate-400">
						{formatDate(result.baseline_set_at)}
					</span>
				</p>
			)}

			{/* Changed files list */}
			{status === 'changed' && result && result.changed.length > 0 && (
				<ChangedFilesList files={result.changed} />
			)}

			{/* Action buttons */}
			<div className="flex flex-wrap items-center gap-3 pt-1">
				<Button
					variant="primary"
					size="sm"
					onClick={handleRunCheck}
					disabled={
						isRunningCheck ||
						isSettingBaseline ||
						status === 'no_baseline'
					}
					isLoading={isRunningCheck}
				>
					<RefreshCw className="h-4 w-4" />
					{isRunningCheck ? 'Checking…' : 'Run Check Now'}
				</Button>

				<Button
					variant="secondary"
					size="sm"
					onClick={handleSetBaseline}
					disabled={isSettingBaseline || isRunningCheck}
					isLoading={isSettingBaseline}
				>
					<DatabaseZap className="h-4 w-4" />
					{isSettingBaseline ? 'Setting…' : 'Set Baseline'}
				</Button>

				{baselineSuccess && (
					<span className="flex items-center gap-1.5 text-sm text-green-400">
						<CheckCircle className="h-4 w-4" />
						Baseline saved
					</span>
				)}
			</div>

			{status === 'no_baseline' && (
				<p className="text-xs text-slate-500 rounded-lg bg-slate-800/40 p-3 border border-slate-700/40">
					<strong className="text-slate-300">Getting started:</strong>{' '}
					Click <em>Set Baseline</em> to hash all monitored WordPress
					core files. Future checks will compare against this
					snapshot to detect tampering.
				</p>
			)}
		</div>
	);
};
