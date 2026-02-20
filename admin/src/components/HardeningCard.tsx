import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Shield, ShieldCheck, ShieldOff, AlertTriangle } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { getSettings, updateSettings } from '@/api/client';

type NoticeType = 'success' | 'error';

const NOTICE_STYLES: Record<NoticeType, string> = {
	success: 'border-green-500/30 bg-green-500/10 text-green-300',
	error: 'border-red-500/30 bg-red-500/10 text-red-300',
};

const DISABLED_PROTECTION_LEVEL = 20;
const ENABLED_PROTECTION_LEVEL = 100;

export const HardeningCard: React.FC = () => {
	const settingsScope = window.wpcipherData?.isNetwork ? 'network' : 'site';
	const [isLoading, setIsLoading] = useState(true);
	const [isApplying, setIsApplying] = useState(false);
	const [isEnabled, setIsEnabled] = useState(false);
	const [pendingTargetEnabled, setPendingTargetEnabled] = useState<
		boolean | null
	>(null);
	const [progress, setProgress] = useState(DISABLED_PROTECTION_LEVEL);
	const [notice, setNotice] = useState<{
		type: NoticeType;
		text: string;
	} | null>(null);

	const progressIntervalRef = useRef<ReturnType<typeof setInterval> | null>(
		null,
	);
	const progressDoneTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(
		null,
	);

	const clearProgressTimers = useCallback(() => {
		if (progressIntervalRef.current) {
			clearInterval(progressIntervalRef.current);
			progressIntervalRef.current = null;
		}

		if (progressDoneTimeoutRef.current) {
			clearTimeout(progressDoneTimeoutRef.current);
			progressDoneTimeoutRef.current = null;
		}
	}, []);

	const loadHardeningState = useCallback(async () => {
		setIsLoading(true);
		try {
			const res = await getSettings(settingsScope);
			if (res.success) {
				const enabled = Boolean(res.data.hardening_enabled);
				setIsEnabled(enabled);
				setProgress(
					enabled
						? ENABLED_PROTECTION_LEVEL
						: DISABLED_PROTECTION_LEVEL,
				);
			}
		} finally {
			setIsLoading(false);
		}
	}, [settingsScope]);

	useEffect(() => {
		loadHardeningState();
		return () => {
			clearProgressTimers();
		};
	}, [clearProgressTimers, loadHardeningState]);

	const runHardeningToggle = async () => {
		const nextEnabled = !isEnabled;
		setNotice(null);
		setIsApplying(true);
		setPendingTargetEnabled(nextEnabled);

		clearProgressTimers();
		progressIntervalRef.current = setInterval(() => {
			setProgress((prev) => {
				if (nextEnabled) {
					if (prev >= 90) {
						return prev;
					}
					return Math.min(90, prev + 6);
				}

				if (prev <= DISABLED_PROTECTION_LEVEL + 6) {
					return prev;
				}
				return Math.max(DISABLED_PROTECTION_LEVEL + 6, prev - 6);
			});
		}, 140);

		try {
			const res = await updateSettings(
				{ hardening_enabled: nextEnabled },
				settingsScope,
			);

			if (!res.success) {
				throw new Error('Unable to update hardening settings.');
			}

			const enabled = Boolean(res.data.hardening_enabled);
			setIsEnabled(enabled);
			setNotice({
				type: 'success',
				text: enabled
					? 'Hardening applied successfully.'
					: 'Hardening reverted successfully.',
			});
			clearProgressTimers();
			setProgress(
				enabled ? ENABLED_PROTECTION_LEVEL : DISABLED_PROTECTION_LEVEL,
			);
			progressDoneTimeoutRef.current = setTimeout(() => {
				setIsApplying(false);
				setPendingTargetEnabled(null);
			}, 350);
		} catch {
			clearProgressTimers();
			setProgress(
				isEnabled ? ENABLED_PROTECTION_LEVEL : DISABLED_PROTECTION_LEVEL,
			);
			setIsApplying(false);
			setPendingTargetEnabled(null);
			setNotice({
				type: 'error',
				text: 'Could not update hardening. Please try again.',
			});
		}
	};

	const isApplyingEnableFlow = pendingTargetEnabled === true;
	const progressHue = Math.round((progress / 100) * 120);
	const isFullyProtected = isEnabled && !isApplying && progress >= 100;
	const progressLabel = `${Math.round(progress)}% protected`;
	const barFillStyle = isFullyProtected
		? {
				width: '100%',
				background: 'linear-gradient(90deg, #22c55e 0%, #16a34a 100%)',
			}
		: {
				width: `${progress}%`,
				background: `linear-gradient(90deg, #ef4444 0%, hsl(${progressHue} 80% 45%) 100%)`,
			};
	const barTrackClassName = isFullyProtected
		? 'h-4 rounded-full border border-green-500/50 bg-green-500/15 overflow-hidden'
		: 'h-4 rounded-full border border-slate-600/70 bg-slate-700/80 overflow-hidden';
	const progressStatusText = isApplying
		? isApplyingEnableFlow
			? 'Applying security hardening'
			: 'Reverting security hardening'
		: isEnabled
			? 'Security hardening active'
			: 'Security hardening inactive';

	return (
		<Card
			title="One-Click Security Hardening"
			description="Apply baseline hardening for XML-RPC, version visibility, and user enumeration vectors."
		>
			<div className="space-y-5">
				<div className="flex items-start justify-between gap-4">
					<div className="space-y-1">
						<p className="text-sm text-slate-300">
							{isEnabled
								? 'Baseline hardening is currently active.'
								: 'Baseline hardening is currently inactive.'}
						</p>
						<p className="text-xs text-slate-400">
							Use this control to quickly apply or revert the
							default hardening profile.
						</p>
					</div>
					<Badge variant={isEnabled ? 'success' : 'neutral'}>
						{isEnabled ? 'Enabled' : 'Disabled'}
					</Badge>
				</div>

				<div className="grid grid-cols-1 md:grid-cols-3 gap-3">
					<div className="rounded-lg border border-slate-700/50 bg-slate-900/40 p-3">
						<div className="flex items-center gap-2 text-sm text-slate-200">
							<Shield className="h-4 w-4 text-blue-400" />
							Disable XML-RPC
						</div>
					</div>
					<div className="rounded-lg border border-slate-700/50 bg-slate-900/40 p-3">
						<div className="flex items-center gap-2 text-sm text-slate-200">
							<ShieldCheck className="h-4 w-4 text-green-400" />
							Hide WP version
						</div>
					</div>
					<div className="rounded-lg border border-slate-700/50 bg-slate-900/40 p-3">
						<div className="flex items-center gap-2 text-sm text-slate-200">
							<ShieldOff className="h-4 w-4 text-amber-400" />
							Block user enumeration
						</div>
					</div>
				</div>

				<div className="flex flex-wrap items-center gap-3">
					<Button
						variant={isEnabled ? 'secondary' : 'primary'}
						onClick={runHardeningToggle}
						disabled={isLoading || isApplying}
					>
						{isLoading ? (
							<>
								<LoadingSpinner size="sm" />
								Loading…
							</>
						) : isApplying ? (
							<>
								<LoadingSpinner size="sm" />
								{isApplyingEnableFlow
									? 'Applying hardening…'
									: 'Reverting hardening…'}
							</>
						) : isEnabled ? (
							'Revert Hardening'
						) : (
							'Apply Hardening'
						)}
					</Button>
				</div>

				<div className="space-y-2">
					<div className="flex items-center justify-between text-xs text-slate-400">
						<span>{progressStatusText}</span>
						<span>{progressLabel}</span>
					</div>
					<div className={barTrackClassName}>
						<div
							className={`h-full transition-all duration-200 ease-linear ${isApplying ? 'animate-pulse' : ''}`}
							style={barFillStyle}
						/>
					</div>
				</div>

				{isEnabled && (
					<div className="rounded-lg border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-200">
						<div className="flex items-start gap-2">
							<AlertTriangle className="h-4 w-4 shrink-0 mt-0.5" />
							<p>
								Hardening may affect XML-RPC integrations and
								services that depend on public user endpoints.
							</p>
						</div>
					</div>
				)}

				{notice && (
					<div
						className={`rounded-lg border px-3 py-2 text-sm ${NOTICE_STYLES[notice.type]}`}
					>
						{notice.text}
					</div>
				)}
			</div>
		</Card>
	);
};
