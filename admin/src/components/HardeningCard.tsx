import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Shield, ShieldCheck, ShieldOff, AlertTriangle } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { Switch } from '@/components/ui/Switch';
import { Select } from '@/components/ui/Select';
import { Input } from '@/components/ui/Input';
import { getSettings, updateSettings } from '@/api/client';
import type { PluginSettings } from '@/api/types';
import { useUserStore } from '@/stores/userStore';

type NoticeType = 'success' | 'error';

const NOTICE_STYLES: Record<NoticeType, string> = {
	success: 'border-green-500/30 bg-green-500/10 text-green-400',
	error: 'border-red-500/30 bg-red-500/10 text-red-300',
};

const DISABLED_PROTECTION_LEVEL = 20;
const ENABLED_PROTECTION_LEVEL = 100;

const toCommaSeparated = (values: string[] | undefined): string =>
	Array.isArray(values) ? values.join(', ') : '';

const fromCommaSeparated = (value: string): string[] =>
	value
		.split(',')
		.map((item) => item.trim())
		.filter((item) => item.length > 0);

export const HardeningCard: React.FC = () => {
	const settingsScope = window.cipherwizData?.isNetwork ? 'network' : 'site';
	const isMultisite = Boolean(window.cipherwizData?.isMultisite);
	const isNetwork = Boolean(window.cipherwizData?.isNetwork);
	const licenseTier = useUserStore((state) => state.licenseTier);
	const hasAdvancedPolicy =
		licenseTier === 'growth' || licenseTier === 'scale';
	const canUseSiteOverride = hasAdvancedPolicy && licenseTier === 'scale' && isMultisite && !isNetwork;
	const [isLoading, setIsLoading] = useState(true);
	const [isApplying, setIsApplying] = useState(false);
	const [isSavingAdvanced, setIsSavingAdvanced] = useState(false);
	const [isEnabled, setIsEnabled] = useState(false);
	const [pendingTargetEnabled, setPendingTargetEnabled] = useState<
		boolean | null
	>(null);
	const [progress, setProgress] = useState(DISABLED_PROTECTION_LEVEL);
	const [xmlrpcPolicy, setXmlrpcPolicy] = useState<
		'disabled' | 'allow_jetpack' | 'allowlist_only'
	>('disabled');
	const [enumBlockQueryParam, setEnumBlockQueryParam] = useState(true);
	const [enumBlockAuthorArchive, setEnumBlockAuthorArchive] = useState(false);
	const [restUsersPolicy, setRestUsersPolicy] = useState<
		'hide_all' | 'hide_directory' | 'allow'
	>('hide_all');
	const [ipAllowlist, setIpAllowlist] = useState('');
	const [routeAllowlist, setRouteAllowlist] = useState('');
	const [pluginAllowlist, setPluginAllowlist] = useState('');
	const [temporaryBypassUntil, setTemporaryBypassUntil] = useState('');
	const [advancedOverride, setAdvancedOverride] = useState(false);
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
				const data = res.data;
				const enabled = Boolean(data.hardening_enabled);
				setIsEnabled(enabled);
				setProgress(
					enabled
						? ENABLED_PROTECTION_LEVEL
						: DISABLED_PROTECTION_LEVEL,
				);
				setXmlrpcPolicy(data.hardening_xmlrpc_policy ?? 'disabled');
				setEnumBlockQueryParam(
					Boolean(data.hardening_enum_block_query_param ?? true),
				);
				setEnumBlockAuthorArchive(
					Boolean(data.hardening_enum_block_author_archive ?? false),
				);
				setRestUsersPolicy(
					data.hardening_enum_rest_users_policy ?? 'hide_all',
				);
				setIpAllowlist(
					toCommaSeparated(data.hardening_exception_ip_allowlist),
				);
				setRouteAllowlist(
					toCommaSeparated(data.hardening_exception_route_allowlist),
				);
				setPluginAllowlist(
					toCommaSeparated(data.hardening_exception_plugin_allowlist),
				);
				setTemporaryBypassUntil(
					data.hardening_exception_bypass_until ?? '',
				);
				setAdvancedOverride(
					Boolean(data.hardening_advanced_override ?? false),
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

	const saveAdvancedPolicy = async () => {
		if (!hasAdvancedPolicy) {
			return;
		}

		setNotice(null);
		setIsSavingAdvanced(true);

		const payload: Partial<PluginSettings> = {
			hardening_xmlrpc_policy: xmlrpcPolicy,
			hardening_enum_block_query_param: enumBlockQueryParam,
			hardening_enum_block_author_archive: enumBlockAuthorArchive,
			hardening_enum_rest_users_policy: restUsersPolicy,
			hardening_exception_ip_allowlist: fromCommaSeparated(ipAllowlist),
			hardening_exception_route_allowlist:
				fromCommaSeparated(routeAllowlist),
			hardening_exception_plugin_allowlist:
				fromCommaSeparated(pluginAllowlist),
			hardening_exception_bypass_until: temporaryBypassUntil.trim(),
		};

		if (canUseSiteOverride) {
			payload.hardening_advanced_override = advancedOverride;
		}

		try {
			const res = await updateSettings(payload, settingsScope);
			if (!res.success) {
				throw new Error('Unable to save advanced hardening policy.');
			}

			setNotice({
				type: 'success',
				text: 'Advanced hardening policy saved.',
			});
		} catch {
			setNotice({
				type: 'error',
				text: 'Could not save advanced hardening policy.',
			});
		} finally {
			setIsSavingAdvanced(false);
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

				<div className="rounded-lg border border-slate-700/60 bg-slate-900/40 p-4 space-y-4">
					<div className="flex items-center justify-between gap-3">
						<div>
							<h4 className="text-sm font-semibold text-white">
								Advanced Policy Controls
							</h4>
							<p className="text-xs text-slate-400 mt-1">
								Granular policy modes, enumeration rules, and
								exception allowlists.
							</p>
						</div>
						<Badge variant={hasAdvancedPolicy ? 'info' : 'warning'}>
							{hasAdvancedPolicy
								? `${licenseTier.toUpperCase()} policy`
								: 'Growth/Scale required'}
						</Badge>
					</div>

					{hasAdvancedPolicy ? (
						<div className="space-y-4">
							<div className="grid grid-cols-1 md:grid-cols-2 gap-4">
								<Select
									label="XML-RPC Policy"
									value={xmlrpcPolicy}
									options={[
										{
											value: 'disabled',
											label: 'Disabled (block all)',
										},
										{
											value: 'allow_jetpack',
											label: 'Allow Jetpack only',
										},
										{
											value: 'allowlist_only',
											label: 'Allowlist only',
										},
									]}
									onChange={(event) =>
										setXmlrpcPolicy(
											event.target.value as
												| 'disabled'
												| 'allow_jetpack'
												| 'allowlist_only',
										)
									}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
								<Select
									label="REST Users Policy"
									value={restUsersPolicy}
									options={[
										{
											value: 'hide_all',
											label: 'Hide all user endpoints',
										},
										{
											value: 'hide_directory',
											label: 'Hide users list only',
										},
										{
											value: 'allow',
											label: 'Allow user endpoints',
										},
									]}
									onChange={(event) =>
										setRestUsersPolicy(
											event.target.value as
												| 'hide_all'
												| 'hide_directory'
												| 'allow',
										)
									}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
							</div>

							<div className="space-y-3">
								<Switch
									label="Block author query parameter"
									description="Block numeric author query-string enumeration (e.g. ?author=1)."
									checked={enumBlockQueryParam}
									onChange={setEnumBlockQueryParam}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
								<Switch
									label="Block author archive enumeration"
									description="Block author archive slug enumeration routes."
									checked={enumBlockAuthorArchive}
									onChange={setEnumBlockAuthorArchive}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
								{canUseSiteOverride && (
									<Switch
										label="Override network advanced policy"
										description="Scale only: apply this site's advanced policy instead of network defaults."
										checked={advancedOverride}
										onChange={setAdvancedOverride}
										disabled={isLoading || isApplying || isSavingAdvanced}
									/>
								)}
							</div>

							<div className="grid grid-cols-1 md:grid-cols-2 gap-4">
								<Input
									label="IP Allowlist"
									placeholder="127.0.0.1, 10.0.0.0/24"
									value={ipAllowlist}
									onChange={(event) =>
										setIpAllowlist(event.target.value)
									}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
								<Input
									label="Route Allowlist"
									placeholder="/xmlrpc.php, /wp-json/*"
									value={routeAllowlist}
									onChange={(event) =>
										setRouteAllowlist(event.target.value)
									}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
							</div>

							<div className="grid grid-cols-1 md:grid-cols-2 gap-4">
								<Input
									label="Plugin Allowlist (slugs)"
									placeholder="jetpack, wp-mobile-app"
									value={pluginAllowlist}
									onChange={(event) =>
										setPluginAllowlist(event.target.value)
									}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
								<Input
									label="Temporary Bypass Until (UTC)"
									placeholder="2026-12-31 23:59:59"
									value={temporaryBypassUntil}
									onChange={(event) =>
										setTemporaryBypassUntil(
											event.target.value,
										)
									}
									disabled={isLoading || isApplying || isSavingAdvanced}
								/>
							</div>

							<div className="flex justify-end">
								<Button
									variant="secondary"
									onClick={saveAdvancedPolicy}
									disabled={isLoading || isApplying || isSavingAdvanced}
								>
									{isSavingAdvanced ? (
										<>
											<LoadingSpinner size="sm" />
											Saving policy…
										</>
									) : (
										'Save Advanced Policy'
									)}
								</Button>
							</div>
						</div>
					) : (
						<div className="rounded-md border border-yellow-500/20 bg-yellow-500/10 px-3 py-2 text-xs text-yellow-400">
							Advanced hardening controls are available on Growth and Scale plans.
						</div>
					)}
				</div>

				{isEnabled && (
					<div className="rounded-lg border border-yellow-500/20 bg-yellow-500/10 p-3 text-xs text-yellow-400">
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
