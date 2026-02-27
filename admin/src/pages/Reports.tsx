import React, { useState, useEffect, useCallback } from 'react';
import {
	FileText,
	Download,
	Mail,
	RefreshCw,
	Rocket,
	ShieldCheck,
	AlertTriangle,
	Bug,
	Lock,
	Printer,
} from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { Alert } from '@/components/ui/Alert';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { useUserStore } from '@/stores/userStore';
import {
	getLatestReport,
	getReportHistory,
	generateReport,
	emailReport,
	downloadLatestReportPdf,
} from '@/api/client';
import type { SecurityReport, ReportSummary } from '@/api/types';

const ScoreColor = (score: number) =>
	score >= 80
		? 'text-green-400'
		: score >= 60
			? 'text-yellow-400'
			: 'text-red-400';

export const Reports: React.FC = () => {
	const { licenseTier } = useUserStore();
	const isFreeTier = licenseTier === 'starter';
	const freemius = window.enkyptData?.freemius;
	const isFreemiusConnected = Boolean(freemius?.isConnected);
	const upgradeUrl = isFreemiusConnected
		? (freemius?.upgradeUrl ??
			window.enkyptData?.upgradeUrl ??
			'https://enkypt.com')
		: (freemius?.connectUrl ??
			freemius?.upgradeUrl ??
			window.enkyptData?.upgradeUrl ??
			'https://enkypt.com');
	const upgradeLabel = isFreemiusConnected
		? 'Upgrade to Growth'
		: 'Connect & Upgrade';

	const [report, setReport] = useState<SecurityReport | null>(null);
	const [history, setHistory] = useState<ReportSummary[]>([]);
	const [loading, setLoading] = useState(true);
	const [generating, setGenerating] = useState(false);
	const [sendingEmail, setSendingEmail] = useState(false);
	const [emailTo, setEmailTo] = useState('');
	const [error, setError] = useState<string | null>(null);
	const [success, setSuccess] = useState<string | null>(null);

	const fetchAll = useCallback(async () => {
		if (isFreeTier) return;
		setLoading(true);
		setError(null);
		try {
			const [latestRes, historyRes] = await Promise.all([
				getLatestReport(),
				getReportHistory(),
			]);
			if (latestRes.success) setReport(latestRes.data);
			if (historyRes.success) setHistory(historyRes.data);
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to load reports.');
		} finally {
			setLoading(false);
		}
	}, [isFreeTier]);

	useEffect(() => {
		fetchAll();
	}, [fetchAll]);

	const handleGenerate = async () => {
		setGenerating(true);
		setError(null);
		setSuccess(null);
		try {
			const res = await generateReport();
			if (res.success) {
				setReport(res.data);
				setSuccess('Report generated successfully.');
				// Refresh history
				const histRes = await getReportHistory();
				if (histRes.success) setHistory(histRes.data);
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to generate.');
		} finally {
			setGenerating(false);
		}
	};

	const handleEmail = async () => {
		setSendingEmail(true);
		setError(null);
		setSuccess(null);
		try {
			const res = await emailReport(emailTo || undefined);
			if (res.success) {
				setSuccess('Report emailed successfully.');
			} else {
				setError(res.message ?? 'Email failed.');
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Email failed.');
		} finally {
			setSendingEmail(false);
		}
	};

	const handleDownloadPdf = async () => {
		setError(null);
		try {
			const blob = await downloadLatestReportPdf();
			const url = window.URL.createObjectURL(blob);
			const link = document.createElement('a');
			link.href = url;
			link.download = `enkypt-report-${new Date().toISOString().slice(0, 10)}.pdf`;
			document.body.appendChild(link);
			link.click();
			link.remove();
			window.URL.revokeObjectURL(url);
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to download PDF.');
		}
	};

	if (isFreeTier) {
		return (
			<div className="space-y-6">
				<div>
					<h1 className="text-2xl font-bold text-white">Reports</h1>
					<p className="text-slate-400 mt-1">
						Security reports and activity summaries
					</p>
				</div>
				<Card>
					<div className="flex flex-col items-center justify-center py-16 text-center">
						<div className="p-4 rounded-2xl bg-slate-700/30 mb-4">
							<FileText className="h-10 w-10 text-blue-400" />
						</div>
						<h3 className="text-lg font-semibold text-white mb-2">
							Security Reports
						</h3>
						<p className="text-sm text-slate-400 max-w-md mb-4">
							Generate detailed security reports, schedule automatic weekly or
							daily reports, and receive them by email.
						</p>
						<div className="flex flex-col items-center gap-3">
							<div className="flex items-center gap-2">
								<Lock className="h-4 w-4 text-yellow-400" />
								<Badge variant="warning">Growth Tier Required</Badge>
							</div>
							<a href={upgradeUrl} target="_blank" rel="noopener noreferrer">
								<Button variant="primary" size="sm">
									<Rocket className="h-4 w-4" />
									{upgradeLabel}
								</Button>
							</a>
						</div>
					</div>
				</Card>
			</div>
		);
	}

	return (
		<div className="space-y-6">
			<div>
				<h1 className="text-2xl font-bold text-white">Reports</h1>
				<p className="text-slate-400 mt-1">
					Security reports and activity summaries
				</p>
			</div>

			{error && (
				<Alert variant="danger" onDismiss={() => setError(null)}>
					{error}
				</Alert>
			)}
			{success && (
				<Alert variant="success" onDismiss={() => setSuccess(null)}>
					{success}
				</Alert>
			)}

			{/* Action bar */}
			<Card>
				<div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
					<div>
						<h2 className="text-lg font-semibold text-white">
							Security Report
						</h2>
						{report && (
							<p className="text-xs text-slate-500 mt-0.5">
								Last generated: {new Date(report.generated_at).toLocaleString()}
							</p>
						)}
					</div>
					<div className="flex items-center gap-3 flex-wrap">
						<Button
							variant="ghost"
							size="sm"
							onClick={fetchAll}
							aria-label="Refresh reports"
						>
							<RefreshCw className="h-4 w-4" />
						</Button>
						<Button
							variant="secondary"
							size="sm"
							onClick={handleDownloadPdf}
							disabled={!report}
						>
							<Printer className="h-4 w-4" />
							Print / Save PDF
						</Button>
						<Button
							variant="primary"
							size="sm"
							onClick={handleGenerate}
							isLoading={generating}
						>
							<Download className="h-4 w-4" />
							Generate Report
						</Button>
					</div>
				</div>
			</Card>

			{loading ? (
				<div className="flex justify-center py-16">
					<LoadingSpinner />
				</div>
			) : report ? (
				<>
					{/* Score + summary */}
					<div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
						<Card>
							<div className="text-center py-2">
								<div
									className={`text-4xl font-bold ${ScoreColor(report.health.score)}`}
								>
									{report.health.score}
								</div>
								<div className="text-sm text-slate-400 mt-1">
									Security Score
								</div>
								<div
									className={`text-lg font-semibold mt-1 ${ScoreColor(report.health.score)}`}
								>
									{report.health.grade}
								</div>
							</div>
						</Card>
						<Card>
							<div className="text-center py-2">
								<div
									className={`text-3xl font-bold ${report.malware.total_active > 0 ? 'text-red-400' : 'text-green-400'}`}
								>
									{report.malware.total_active}
								</div>
								<div className="text-sm text-slate-400 mt-1">
									Active Threats
								</div>
							</div>
						</Card>
						<Card>
							<div className="text-center py-2">
								<div className="text-3xl font-bold text-orange-400">
									{report.waf.total_month.toLocaleString()}
								</div>
								<div className="text-sm text-slate-400 mt-1">
									WAF Blocks (30d)
								</div>
							</div>
						</Card>
						<Card>
							<div className="text-center py-2">
								<div
									className={`text-3xl font-bold ${report.vulnerabilities.total_open > 0 ? 'text-red-400' : 'text-green-400'}`}
								>
									{report.vulnerabilities.total_open}
								</div>
								<div className="text-sm text-slate-400 mt-1">
									Open Vulnerabilities
								</div>
							</div>
						</Card>
					</div>

					{/* Health checks */}
					{report.health.checks.length > 0 && (
						<Card title="Health Checks">
							<div className="space-y-2">
								{report.health.checks.map((check, i) => (
									<div
										key={i}
										className="flex items-start gap-3 py-2 border-b border-slate-700/50 last:border-0"
									>
										{check.status === 'pass' ? (
											<ShieldCheck className="h-4 w-4 text-green-400 shrink-0 mt-0.5" />
										) : check.status === 'fail' ? (
											<AlertTriangle className="h-4 w-4 text-red-400 shrink-0 mt-0.5" />
										) : (
											<AlertTriangle className="h-4 w-4 text-yellow-400 shrink-0 mt-0.5" />
										)}
										<div className="flex-1 min-w-0">
											<p className="text-sm text-white font-medium">
												{check.name}
											</p>
											<p className="text-xs text-slate-400 mt-0.5">
												{check.message}
											</p>
										</div>
										<Badge
											className="ml-auto shrink-0"
											variant={
												check.status === 'pass'
													? 'success'
													: check.status === 'fail'
														? 'danger'
														: 'warning'
											}
										>
											{check.status}
										</Badge>
									</div>
								))}
							</div>
						</Card>
					)}

					{/* Open vulnerabilities */}
					{report.vulnerabilities.recent.length > 0 && (
						<Card
							title={`Open Vulnerabilities (${report.vulnerabilities.total_open})`}
						>
							<div className="space-y-2">
								{report.vulnerabilities.recent.map((v, i) => (
									<div
										key={i}
										className="flex items-start gap-3 py-2 border-b border-slate-700/50 last:border-0"
									>
										<Bug className="h-4 w-4 text-red-400 shrink-0 mt-0.5" />
										<div className="flex-1 min-w-0">
											<p className="text-sm text-slate-300 font-mono truncate">
												{v.plugin_slug}
											</p>
											<p className="text-xs text-slate-500 mt-0.5 line-clamp-1">
												{v.description}
											</p>
										</div>
										<Badge
											variant={
												v.severity === 'critical'
													? 'danger'
													: v.severity === 'high'
														? 'warning'
														: 'neutral'
											}
										>
											{v.severity}
										</Badge>
									</div>
								))}
							</div>
						</Card>
					)}

					{/* Recent activity */}
					{report.activity.length > 0 && (
						<Card title="Recent Activity" description="Last 20 security events">
							<div className="overflow-x-auto">
								<table className="w-full text-sm">
									<thead>
										<tr className="text-left border-b border-slate-700">
											<th className="pb-2 pr-4 text-slate-400 font-medium">
												Event
											</th>
											<th className="pb-2 pr-4 text-slate-400 font-medium hidden md:table-cell">
												IP
											</th>
											<th className="pb-2 text-slate-400 font-medium">Time</th>
										</tr>
									</thead>
									<tbody className="divide-y divide-slate-700/40">
										{report.activity.map((log, i) => (
											<tr key={i}>
												<td className="py-2 pr-4 text-slate-300 text-xs">
													{log.description}
												</td>
												<td className="py-2 pr-4 font-mono text-xs text-slate-500 hidden md:table-cell">
													{log.ip_address}
												</td>
												<td className="py-2 text-xs text-slate-500">
													{new Date(log.created_at).toLocaleString()}
												</td>
											</tr>
										))}
									</tbody>
								</table>
							</div>
						</Card>
					)}
				</>
			) : (
				<Card>
					<div className="flex flex-col items-center justify-center py-12 text-center">
						<FileText className="h-12 w-12 text-slate-600 mb-3" />
						<p className="text-sm text-slate-400">
							No report generated yet. Click{' '}
							<strong className="text-white">Generate Report</strong> to create
							your first security report.
						</p>
					</div>
				</Card>
			)}

			{/* Email report */}
			<Card
				title="Email Report"
				description="Send the current report to an email address"
			>
				<div className="flex gap-2">
					<input
						type="email"
						value={emailTo}
						onChange={(e) => setEmailTo(e.target.value)}
						placeholder={`admin@${window.location.hostname}`}
						aria-label="Email report recipient"
						className="flex-1 px-3 py-2 rounded-lg bg-slate-700 border border-slate-600 text-white text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
					/>
					<Button
						variant="secondary"
						size="sm"
						onClick={handleEmail}
						isLoading={sendingEmail}
						disabled={!report}
					>
						<Mail className="h-4 w-4" />
						Send
					</Button>
				</div>
				<p className="text-xs text-slate-500 mt-2">
					Leave blank to use the admin email configured in Settings.
				</p>
			</Card>

			{/* Report history */}
			{history.length > 0 && (
				<Card
					title="Report History"
					description="Previously generated security reports"
				>
					<div className="overflow-x-auto">
						<table className="w-full text-sm">
							<thead>
								<tr className="text-left border-b border-slate-700">
									<th className="pb-2 pr-4 text-slate-400 font-medium">
										Generated
									</th>
									<th className="pb-2 pr-4 text-slate-400 font-medium">
										Score
									</th>
									<th className="pb-2 pr-4 text-slate-400 font-medium hidden md:table-cell">
										Threats
									</th>
									<th className="pb-2 pr-4 text-slate-400 font-medium hidden md:table-cell">
										WAF Blocks
									</th>
									<th className="pb-2 text-slate-400 font-medium hidden lg:table-cell">
										Open Vulns
									</th>
								</tr>
							</thead>
							<tbody className="divide-y divide-slate-700/40">
								{history.map((h, i) => (
									<tr key={i}>
										<td className="py-2.5 pr-4 text-xs text-slate-400">
											{new Date(h.generated_at).toLocaleString()}
										</td>
										<td className="py-2.5 pr-4">
											<span className={`font-bold ${ScoreColor(h.score)}`}>
												{h.score}
											</span>
										</td>
										<td className="py-2.5 pr-4 hidden md:table-cell">
											<Badge variant={h.threats > 0 ? 'danger' : 'success'}>
												{h.threats}
											</Badge>
										</td>
										<td className="py-2.5 pr-4 text-xs text-slate-400 hidden md:table-cell">
											{h.waf_blocks.toLocaleString()}
										</td>
										<td className="py-2.5 text-xs hidden lg:table-cell">
											<Badge variant={h.open_vulns > 0 ? 'warning' : 'success'}>
												{h.open_vulns}
											</Badge>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				</Card>
			)}
		</div>
	);
};
