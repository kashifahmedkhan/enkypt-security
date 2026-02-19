import React, { useState, useEffect, useCallback } from 'react';
import {
	Settings as SettingsIcon,
	Key,
	Wrench,
	Shield,
	CheckCircle,
	AlertCircle,
	ExternalLink,
} from 'lucide-react';
import { Tabs } from '@/components/ui/Tabs';
import { Card } from '@/components/ui/Card';
import { Switch } from '@/components/ui/Switch';
import { Select } from '@/components/ui/Select';
import { Input } from '@/components/ui/Input';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { useUserStore } from '@/stores/userStore';
import { useSettingsStore } from '@/stores/settingsStore';
import {
	getSettings,
	updateSettings,
	clearLogs,
	activateLicense,
	deactivateLicense,
	getLicenseStatus,
} from '@/api/client';
import type { PluginSettings } from '@/api/types';

// ---------------------------------------------------------------------------
// Tabs config
// ---------------------------------------------------------------------------

const settingsTabs = [
	{
		id: 'general',
		label: 'General',
		icon: <SettingsIcon className="h-4 w-4" />,
	},
	{ id: 'license', label: 'License', icon: <Key className="h-4 w-4" /> },
	{ id: 'advanced', label: 'Advanced', icon: <Wrench className="h-4 w-4" /> },
];

// ---------------------------------------------------------------------------
// Save status banner
// ---------------------------------------------------------------------------

interface SaveStatusProps {
	status: 'idle' | 'saving' | 'saved' | 'error';
}

const SaveStatus: React.FC<SaveStatusProps> = ({ status }) => {
	if (status === 'idle') return null;
	if (status === 'saving')
		return (
			<div className="flex items-center gap-2 text-sm text-slate-400">
				<LoadingSpinner size="sm" />
				Saving…
			</div>
		);
	if (status === 'saved')
		return (
			<div className="flex items-center gap-2 text-sm text-green-400">
				<CheckCircle className="h-4 w-4" />
				Saved
			</div>
		);
	return (
		<div className="flex items-center gap-2 text-sm text-red-400">
			<AlertCircle className="h-4 w-4" />
			Save failed — please try again
		</div>
	);
};

// ---------------------------------------------------------------------------
// General settings tab
// ---------------------------------------------------------------------------

interface GeneralSettingsProps {
	settings: Partial<PluginSettings>;
	onChange: <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => void;
	onSave: () => void;
	saveStatus: SaveStatusProps['status'];
}

const GeneralSettings: React.FC<GeneralSettingsProps> = ({
	settings,
	onChange,
	onSave,
	saveStatus,
}) => (
	<div className="space-y-6">
		<Card
			title="Security Features"
			description="Toggle core security features on or off"
		>
			<div className="space-y-5">
				<Switch
					label="Activity Logging"
					description="Record security events and user actions"
					checked={settings.activity_log_enabled ?? true}
					onChange={(checked) =>
						onChange('activity_log_enabled', checked)
					}
				/>
				<Switch
					label="Login Protection"
					description="Rate limit failed login attempts"
					checked={true}
					onChange={() => {}}
					disabled
				/>
				<Switch
					label="File Integrity Monitoring"
					description="Monitor core WordPress files for changes"
					checked={true}
					onChange={() => {}}
					disabled
				/>
			</div>
		</Card>

		<Card
			title="Login Protection"
			description="Configure login security settings"
		>
			<div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
				<Select
					label="Max Login Attempts"
					options={[
						{ value: '3', label: '3 attempts' },
						{ value: '5', label: '5 attempts' },
						{ value: '10', label: '10 attempts' },
					]}
					value={String(settings.login_attempts_max ?? 5)}
					onChange={(e) =>
						onChange('login_attempts_max', Number(e.target.value))
					}
				/>
				<Select
					label="Lockout Duration"
					options={[
						{ value: '300', label: '5 minutes' },
						{ value: '900', label: '15 minutes' },
						{ value: '1800', label: '30 minutes' },
						{ value: '3600', label: '1 hour' },
					]}
					value={String(settings.login_lockout_duration ?? 900)}
					onChange={(e) =>
						onChange(
							'login_lockout_duration',
							Number(e.target.value),
						)
					}
				/>
			</div>
		</Card>

		<Card
			title="Notifications"
			description="Configure email notifications"
		>
			<div className="space-y-4">
				<Input
					label="Notification Email"
					type="email"
					placeholder="admin@example.com"
					value={settings.reports_email ?? ''}
					onChange={(e) =>
						onChange('reports_email', e.target.value)
					}
				/>
					<Switch
						label="Email on Critical Events"
						description="Receive email alerts for critical security events"
						checked={settings.reports_enabled ?? false}
						onChange={(checked) =>
							onChange('reports_enabled', checked)
						}
					/>
					<Select
						label="Security Report Schedule"
						options={[
							{ value: 'weekly', label: 'Weekly' },
							{ value: 'daily', label: 'Daily' },
						]}
						value={settings.reports_schedule ?? 'weekly'}
						onChange={(e) =>
							onChange('reports_schedule', e.target.value)
						}
					/>
				</div>
			</Card>

		<div className="flex items-center justify-end gap-4">
			<SaveStatus status={saveStatus} />
			<Button
				variant="primary"
				onClick={onSave}
				disabled={saveStatus === 'saving'}
			>
				Save Settings
			</Button>
		</div>
	</div>
);

// ---------------------------------------------------------------------------
// License settings tab
// ---------------------------------------------------------------------------

const TIER_BADGE_VARIANT: Record<string, 'success' | 'info' | 'neutral'> = {
	scale: 'success',
	growth: 'info',
	starter: 'neutral',
};

const STATUS_BADGE_VARIANT: Record<string, 'success' | 'warning' | 'danger'> =
	{
		active: 'success',
		inactive: 'warning',
		expired: 'danger',
	};

const LicenseSettings: React.FC = () => {
	const { licenseTier, licenseInfo, setLicenseTier, setLicenseInfo } =
		useUserStore();

	const [licenseKey, setLicenseKey] = useState('');
	const [isActivating, setIsActivating] = useState(false);
	const [isDeactivating, setIsDeactivating] = useState(false);
	const [isLoadingStatus, setIsLoadingStatus] = useState(true);
	const [feedbackMsg, setFeedbackMsg] = useState<{
		type: 'success' | 'error';
		text: string;
	} | null>(null);

	const upgradeUrl = `${window.wpcipherData?.adminUrl ?? ''}admin.php?page=wp-cipher-upgrade`;

	// Load license status from API on mount.
	const fetchStatus = useCallback(async () => {
		setIsLoadingStatus(true);
		try {
			const res = await getLicenseStatus();
			if (res.success && res.data) {
				setLicenseTier(res.data.tier);
				setLicenseInfo({
					keyMasked: res.data.key_masked,
					status: res.data.status,
					expiresAt: res.data.expires_at,
					activations: res.data.activations,
					activationLimit: res.data.activation_limit,
				});
			}
		} catch {
			// Silently ignore
		} finally {
			setIsLoadingStatus(false);
		}
	}, [setLicenseTier, setLicenseInfo]);

	useEffect(() => {
		fetchStatus();
	}, [fetchStatus]);

	const showFeedback = (type: 'success' | 'error', text: string) => {
		setFeedbackMsg({ type, text });
		setTimeout(() => setFeedbackMsg(null), 5000);
	};

	const handleActivate = async () => {
		if (!licenseKey.trim()) return;
		setIsActivating(true);
		try {
			const res = await activateLicense(licenseKey.trim());
			if (res.success && res.data) {
				setLicenseTier(res.data.tier);
				setLicenseInfo({
					keyMasked: '',
					status: res.data.status,
					expiresAt: res.data.expires_at,
					activations: res.data.activations,
					activationLimit: res.data.activation_limit,
				});
				setLicenseKey('');
				showFeedback(
					'success',
					res.message ?? 'License activated successfully.',
				);
				// Re-fetch to get the masked key.
				await fetchStatus();
			} else {
				showFeedback('error', res.message ?? 'Activation failed.');
			}
		} catch {
			showFeedback('error', 'Activation failed. Please try again.');
		} finally {
			setIsActivating(false);
		}
	};

	const handleDeactivate = async () => {
		if (
			!window.confirm(
				'Are you sure you want to deactivate your license on this site?',
			)
		) {
			return;
		}
		setIsDeactivating(true);
		try {
			const res = await deactivateLicense();
			if (res.success) {
				setLicenseTier('starter');
				setLicenseInfo({
					keyMasked: '',
					status: 'inactive',
					expiresAt: null,
					activations: 0,
					activationLimit: 1,
				});
				showFeedback('success', 'License deactivated.');
			} else {
				showFeedback('error', 'Deactivation failed. Please try again.');
			}
		} catch {
			showFeedback('error', 'Deactivation failed. Please try again.');
		} finally {
			setIsDeactivating(false);
		}
	};

	const hasActiveLicense =
		licenseInfo.status === 'active' && licenseTier !== 'starter';

	const planFeatures = [
		{ name: 'Security Health Score', included: true },
		{ name: 'Login Protection', included: true },
		{ name: 'Activity Logging', included: true },
		{ name: 'File Integrity Checks', included: true },
		{ name: 'Malware Scanner', included: licenseTier !== 'starter' },
		{
			name: 'Web Application Firewall',
			included: licenseTier !== 'starter',
		},
		{
			name: 'Vulnerability Scanner',
			included: licenseTier !== 'starter',
		},
		{ name: 'Two-Factor Auth', included: licenseTier !== 'starter' },
		{ name: 'Country Blocking', included: licenseTier !== 'starter' },
		{ name: 'Security Reports', included: licenseTier !== 'starter' },
		{ name: 'White-Label', included: licenseTier === 'scale' },
		{
			name: 'Multi-Site Dashboard',
			included: licenseTier === 'growth' || licenseTier === 'scale',
		},
	];

	if (isLoadingStatus) {
		return (
			<div className="flex items-center justify-center py-24">
				<LoadingSpinner size="lg" />
			</div>
		);
	}

	return (
		<div className="space-y-6">
			{/* Feedback banner */}
			{feedbackMsg && (
				<div
					className={`flex items-center gap-2 rounded-lg px-4 py-3 text-sm ${
						feedbackMsg.type === 'success'
							? 'bg-green-500/10 text-green-400'
							: 'bg-red-500/10 text-red-400'
					}`}
				>
					{feedbackMsg.type === 'success' ? (
						<CheckCircle className="h-4 w-4 shrink-0" />
					) : (
						<AlertCircle className="h-4 w-4 shrink-0" />
					)}
					{feedbackMsg.text}
				</div>
			)}

			{/* License status card */}
			<Card
				title="License Status"
				description="Manage your WP Cipher license key"
			>
				<div className="space-y-5">
					{/* Current plan + status */}
					<div className="flex flex-wrap items-center gap-3">
						<span className="text-sm text-slate-400">
							Current Plan:
						</span>
						<Badge
							variant={
								TIER_BADGE_VARIANT[licenseTier] ?? 'neutral'
							}
							size="md"
						>
							{licenseTier.charAt(0).toUpperCase() +
								licenseTier.slice(1)}
						</Badge>
						{hasActiveLicense && (
							<Badge
								variant={
									STATUS_BADGE_VARIANT[
										licenseInfo.status
									] ?? 'neutral'
								}
								size="md"
							>
								{licenseInfo.status.charAt(0).toUpperCase() +
									licenseInfo.status.slice(1)}
							</Badge>
						)}
					</div>

					{/* Active license details */}
					{hasActiveLicense && (
						<div className="rounded-lg bg-slate-900/50 p-4 space-y-2 text-sm">
							{licenseInfo.keyMasked && (
								<div className="flex items-center gap-2">
									<span className="text-slate-500 w-32">
										License Key
									</span>
									<span className="font-mono text-slate-300">
										{licenseInfo.keyMasked}
									</span>
								</div>
							)}
							{licenseInfo.expiresAt ? (
								<div className="flex items-center gap-2">
									<span className="text-slate-500 w-32">
										Expires
									</span>
									<span className="text-slate-300">
										{new Date(
											licenseInfo.expiresAt,
										).toLocaleDateString()}
									</span>
								</div>
							) : (
								<div className="flex items-center gap-2">
									<span className="text-slate-500 w-32">
										Expires
									</span>
									<span className="text-slate-300">
										Never
									</span>
								</div>
							)}
							<div className="flex items-center gap-2">
								<span className="text-slate-500 w-32">
									Activations
								</span>
								<span className="text-slate-300">
									{licenseInfo.activations} /{' '}
									{licenseInfo.activationLimit}
								</span>
							</div>
						</div>
					)}

					<div className="border-t border-slate-700/50 pt-4 space-y-3">
						<Input
							label={
								hasActiveLicense
									? 'Enter a new key to replace'
									: 'License Key'
							}
							type="text"
							placeholder="XXXX-XXXX-XXXX-XXXX"
							value={licenseKey}
							onChange={(e) => setLicenseKey(e.target.value)}
						/>

						<div className="flex flex-wrap gap-3">
							<Button
								variant="primary"
								onClick={handleActivate}
								disabled={
									isActivating ||
									isDeactivating ||
									!licenseKey.trim()
								}
							>
								{isActivating ? (
									<>
										<LoadingSpinner size="sm" />
										Activating…
									</>
								) : (
									'Activate License'
								)}
							</Button>

							{hasActiveLicense && (
								<Button
									variant="ghost"
									onClick={handleDeactivate}
									disabled={isDeactivating || isActivating}
								>
									{isDeactivating ? (
										<>
											<LoadingSpinner size="sm" />
											Deactivating…
										</>
									) : (
										'Deactivate'
									)}
								</Button>
							)}

							{licenseTier === 'starter' && (
								<a href={upgradeUrl}>
									<Button variant="secondary">
										<ExternalLink className="h-4 w-4" />
										View Plans
									</Button>
								</a>
							)}
						</div>
					</div>
				</div>
			</Card>

			{/* Plan features card */}
			<Card
				title="Plan Features"
				description="Features included in your current plan"
			>
				<div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
					{planFeatures.map((feature) => (
						<div
							key={feature.name}
							className="flex items-center gap-2 text-sm"
						>
							<Shield
								className={`h-4 w-4 shrink-0 ${
									feature.included
										? 'text-green-400'
										: 'text-slate-600'
								}`}
							/>
							<span
								className={
									feature.included
										? 'text-slate-200'
										: 'text-slate-500'
								}
							>
								{feature.name}
							</span>
						</div>
					))}
				</div>

				{licenseTier === 'starter' && (
					<div className="mt-5 pt-5 border-t border-slate-700/50">
						<a href={upgradeUrl}>
							<Button variant="primary" className="w-full sm:w-auto">
								Upgrade to Growth — $17/month
							</Button>
						</a>
					</div>
				)}
			</Card>
		</div>
	);
};

// ---------------------------------------------------------------------------
// Advanced settings tab
// ---------------------------------------------------------------------------

interface AdvancedSettingsProps {
	settings: Partial<PluginSettings>;
	onChange: <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => void;
	onSave: () => void;
	onClearLogs: () => void;
	saveStatus: SaveStatusProps['status'];
}

const AdvancedSettings: React.FC<AdvancedSettingsProps> = ({
	settings,
	onChange,
	onSave,
	onClearLogs,
	saveStatus,
}) => (
	<div className="space-y-6">
		<Card title="Scan Settings" description="Configure scan behaviour">
			<div className="space-y-4">
				<Select
					label="Malware Scan Schedule"
					options={[
						{ value: 'daily', label: 'Daily' },
						{ value: 'weekly', label: 'Weekly' },
						{ value: 'monthly', label: 'Monthly' },
					]}
					value={settings.malware_scan_schedule ?? 'daily'}
					onChange={(e) =>
						onChange('malware_scan_schedule', e.target.value)
					}
				/>
				<Select
					label="File Integrity Check Schedule"
					options={[
						{ value: 'hourly', label: 'Hourly' },
						{ value: 'daily', label: 'Daily' },
						{ value: 'weekly', label: 'Weekly' },
					]}
					value={settings.file_check_schedule ?? 'daily'}
					onChange={(e) =>
						onChange('file_check_schedule', e.target.value)
					}
				/>
			</div>
		</Card>

		<Card title="Data Management" description="Manage plugin data and logs">
			<div className="space-y-4">
				<Select
					label="Activity Log Retention"
					options={[
						{ value: '7', label: '7 days' },
						{ value: '14', label: '14 days' },
						{ value: '30', label: '30 days' },
						{ value: '60', label: '60 days' },
						{ value: '90', label: '90 days' },
					]}
					value={String(settings.activity_log_retention ?? 30)}
					onChange={(e) =>
						onChange(
							'activity_log_retention',
							Number(e.target.value),
						)
					}
				/>
				<div className="flex gap-3 pt-2">
					<Button
						variant="danger"
						size="sm"
						onClick={onClearLogs}
					>
						Clear Activity Logs
					</Button>
				</div>
			</div>
		</Card>

		<Card title="Debug" description="Debugging tools for troubleshooting">
			<div className="rounded-lg bg-slate-900/50 p-4">
				<div className="grid grid-cols-2 gap-y-2 text-sm">
					<span className="text-slate-500">Plugin Version</span>
					<span className="text-slate-300">
						{window.wpcipherData?.version ?? '2.0.0'}
					</span>
					<span className="text-slate-500">Current Tier</span>
					<span className="text-slate-300 capitalize">
						{window.wpcipherData?.licenseTier ?? 'starter'}
					</span>
					<span className="text-slate-500">Database Tables</span>
					<span className="text-slate-300">5 tables</span>
				</div>
			</div>
		</Card>

		<div className="flex items-center justify-end gap-4">
			<SaveStatus status={saveStatus} />
			<Button
				variant="primary"
				onClick={onSave}
				disabled={saveStatus === 'saving'}
			>
				Save Settings
			</Button>
		</div>
	</div>
);

// ---------------------------------------------------------------------------
// Main Settings page
// ---------------------------------------------------------------------------

export const Settings: React.FC = () => {
	const [activeTab, setActiveTab] = useState('general');
	const [saveStatus, setSaveStatus] =
		useState<SaveStatusProps['status']>('idle');
	const settingsScope = window.wpcipherData?.isNetwork ? 'network' : 'site';

	const { settings, setSettings, updateSetting, isLoading, setLoading } =
		useSettingsStore();

	// Load settings from API on mount.
	const fetchSettings = useCallback(async () => {
		setLoading(true);
		try {
			const res = await getSettings(settingsScope);
			if (res.success) {
				setSettings(res.data);
			}
		} catch {
			// Silently fail
		} finally {
			setLoading(false);
		}
	}, [setSettings, setLoading, settingsScope]);

	useEffect(() => {
		fetchSettings();
	}, [fetchSettings]);

	const handleChange = <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => {
		updateSetting(key, value);
	};

	const handleSave = async () => {
		setSaveStatus('saving');
		try {
			const res = await updateSettings(
				settings as Partial<PluginSettings>,
				settingsScope,
			);
			if (res.success) {
				setSettings(res.data);
				setSaveStatus('saved');
				setTimeout(() => setSaveStatus('idle'), 3000);
			} else {
				setSaveStatus('error');
			}
		} catch {
			setSaveStatus('error');
		}
	};

	const handleClearLogs = async () => {
		if (
			!window.confirm(
				'Are you sure you want to permanently delete all activity logs?',
			)
		) {
			return;
		}
		await clearLogs();
	};

	if (isLoading) {
		return (
			<div className="flex items-center justify-center py-24">
				<LoadingSpinner size="lg" />
			</div>
		);
	}

	return (
		<div className="space-y-6">
			<div>
				<h1 className="text-2xl font-bold text-white">Settings</h1>
				<p className="text-slate-400 mt-1">
					{settingsScope === 'network'
						? 'Configure network-wide security defaults for all subsites'
						: 'Configure security preferences for this site'}
				</p>
			</div>

			<Tabs
				tabs={settingsTabs}
				activeTab={activeTab}
				onChange={setActiveTab}
			/>

			{activeTab === 'general' && (
				<GeneralSettings
					settings={settings}
					onChange={handleChange}
					onSave={handleSave}
					saveStatus={saveStatus}
				/>
			)}
			{activeTab === 'license' && <LicenseSettings />}
			{activeTab === 'advanced' && (
				<AdvancedSettings
					settings={settings}
					onChange={handleChange}
					onSave={handleSave}
					onClearLogs={handleClearLogs}
					saveStatus={saveStatus}
				/>
			)}
		</div>
	);
};
