import React, { useState, useEffect, useCallback } from 'react';
import {
	Settings as SettingsIcon,
	Wrench,
	CheckCircle,
	AlertCircle,
} from 'lucide-react';
import { Tabs } from '@/components/ui/Tabs';
import { Card } from '@/components/ui/Card';
import { Switch } from '@/components/ui/Switch';
import { Select } from '@/components/ui/Select';
import { Input } from '@/components/ui/Input';
import { Button } from '@/components/ui/Button';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import { useSettingsStore } from '@/stores/settingsStore';
import {
	getSettings,
	updateSettings,
	clearLogs,
	sendTestEmail,
} from '@/api/client';
import type { PluginSettings } from '@/api/types';
import { AdvancedSettings } from '@/pages/Settings/AdvancedSettings';

// ---------------------------------------------------------------------------
// Tabs config
// ---------------------------------------------------------------------------

const settingsTabs = [
	{
		id: 'general',
		label: 'General',
		icon: <SettingsIcon className="h-4 w-4" />,
	},
	{ id: 'advanced', label: 'Advanced', icon: <Wrench className="h-4 w-4" /> },
];

// ---------------------------------------------------------------------------
// Save status banner
// ---------------------------------------------------------------------------

interface SaveStatusProps {
	status: 'idle' | 'saving' | 'saved' | 'error';
	message?: string;
}

const SaveStatus: React.FC<SaveStatusProps> = ({ status, message }) => {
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
			{message ?? 'Save failed — please try again'}
		</div>
	);
};

type TestEmailStatus = 'idle' | 'sending' | 'sent' | 'error';

function validateNotificationEmail(
	email: string,
	reportsEnabled: boolean,
): string | null {
	const trimmed = email.trim();
	if (reportsEnabled && trimmed.length === 0) {
		return 'Notification email is required when email alerts are enabled.';
	}

	if (trimmed.length === 0) {
		return null;
	}

	if (trimmed.length > 254 || /[\r\n]/.test(trimmed)) {
		return 'Please enter a valid email address.';
	}

	const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	if (!emailPattern.test(trimmed)) {
		return 'Please enter a valid email address.';
	}

	return null;
}

function getErrorMessage(error: unknown): string {
	if (error instanceof Error && error.message) {
		return error.message;
	}

	return 'An unexpected error occurred. Please try again.';
}

// ---------------------------------------------------------------------------
// General settings tab
// ---------------------------------------------------------------------------

interface GeneralSettingsProps {
	settings: Partial<PluginSettings>;
	onChange: <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => void;
	onEmailChange: (value: string) => void;
	onSendTestEmail: () => void;
	onSave: () => void;
	saveStatus: SaveStatusProps['status'];
	saveMessage: string;
	emailError: string | null;
	testEmailStatus: TestEmailStatus;
	testEmailMessage: string;
}

const GeneralSettings: React.FC<GeneralSettingsProps> = ({
	settings,
	onChange,
	onEmailChange,
	onSendTestEmail,
	onSave,
	saveStatus,
	saveMessage,
	emailError,
	testEmailStatus,
	testEmailMessage,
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
					onChange={(checked) => onChange('activity_log_enabled', checked)}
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
						onChange('login_lockout_duration', Number(e.target.value))
					}
				/>
			</div>
		</Card>

		<Card title="Notifications" description="Configure email notifications">
			<div className="space-y-4">
				<Input
					label="Notification Email"
					type="email"
					placeholder="admin@example.com"
					value={settings.reports_email ?? ''}
					onChange={(e) => onEmailChange(e.target.value)}
					error={emailError ?? undefined}
				/>
				<div className="flex items-center gap-3">
					<Button
						variant="secondary"
						size="sm"
						onClick={onSendTestEmail}
						isLoading={testEmailStatus === 'sending'}
						disabled={saveStatus === 'saving'}
					>
						Send Test Email
					</Button>
					{testEmailStatus !== 'idle' && (
						<p
							className={`text-sm ${
								testEmailStatus === 'sent'
									? 'text-green-400'
									: testEmailStatus === 'sending'
										? 'text-slate-400'
										: 'text-red-400'
							}`}
						>
							{testEmailMessage}
						</p>
					)}
				</div>
				<Switch
					label="Email on Critical Events"
					description="Receive email alerts for critical security events"
					checked={settings.reports_enabled ?? false}
					onChange={(checked) => onChange('reports_enabled', checked)}
				/>
				<Select
					label="Security Report Schedule"
					options={[
						{ value: 'weekly', label: 'Weekly' },
						{ value: 'daily', label: 'Daily' },
					]}
					value={settings.reports_schedule ?? 'weekly'}
					onChange={(e) => onChange('reports_schedule', e.target.value)}
				/>
			</div>
		</Card>

		<div className="flex items-center justify-end gap-4">
			<SaveStatus status={saveStatus} message={saveMessage} />
			<Button
				variant="primary"
				onClick={onSave}
				disabled={saveStatus === 'saving' || Boolean(emailError)}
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
	const [saveMessage, setSaveMessage] = useState('');
	const [emailError, setEmailError] = useState<string | null>(null);
	const [testEmailStatus, setTestEmailStatus] =
		useState<TestEmailStatus>('idle');
	const [testEmailMessage, setTestEmailMessage] = useState('');
	const settingsScope = window.enkyptData?.isNetwork ? 'network' : 'site';

	const { settings, setSettings, updateSetting, isLoading, setLoading } =
		useSettingsStore();

	// Load settings from API on mount.
	const fetchSettings = useCallback(async () => {
		setLoading(true);
		try {
			const res = await getSettings(settingsScope);
			if (res.success) {
				setSettings(res.data);
				setEmailError(
					validateNotificationEmail(
						String(res.data.reports_email ?? ''),
						Boolean(res.data.reports_enabled ?? false),
					),
				);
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

		if (key === 'reports_email' || key === 'reports_enabled') {
			const email =
				key === 'reports_email'
					? String(value)
					: String(settings.reports_email ?? '');
			const reportsEnabled =
				key === 'reports_enabled'
					? Boolean(value)
					: Boolean(settings.reports_enabled ?? false);
			setEmailError(validateNotificationEmail(email, reportsEnabled));
		}
	};

	const handleEmailChange = (value: string) => {
		updateSetting('reports_email', value);
		setEmailError(
			validateNotificationEmail(
				value,
				Boolean(settings.reports_enabled ?? false),
			),
		);
		setTestEmailStatus('idle');
		setTestEmailMessage('');
	};

	const handleSave = async () => {
		const normalizedEmail = String(settings.reports_email ?? '').trim();
		const reportsEnabled = Boolean(settings.reports_enabled ?? false);
		const validationMessage = validateNotificationEmail(
			normalizedEmail,
			reportsEnabled,
		);

		if (validationMessage) {
			setEmailError(validationMessage);
			setSaveMessage(validationMessage);
			setSaveStatus('error');
			return;
		}

		setSaveStatus('saving');
		setSaveMessage('');
		try {
			const res = await updateSettings(
				{
					...(settings as Partial<PluginSettings>),
					reports_email: normalizedEmail,
				},
				settingsScope,
			);
			if (res.success) {
				setSettings(res.data);
				setEmailError(
					validateNotificationEmail(
						String(res.data.reports_email ?? ''),
						Boolean(res.data.reports_enabled ?? false),
					),
				);
				setSaveMessage('');
				setSaveStatus('saved');
				setTimeout(() => setSaveStatus('idle'), 3000);
			} else {
				setSaveMessage(res.message ?? 'Save failed — please try again');
				setSaveStatus('error');
			}
		} catch (error) {
			setSaveMessage(getErrorMessage(error));
			setSaveStatus('error');
		}
	};

	const handleSendTestEmail = async () => {
		const normalizedEmail = String(settings.reports_email ?? '').trim();
		const validationMessage = validateNotificationEmail(normalizedEmail, true);

		if (validationMessage) {
			setEmailError(validationMessage);
			setTestEmailStatus('error');
			setTestEmailMessage(validationMessage);
			return;
		}

		setTestEmailStatus('sending');
		setTestEmailMessage('Sending test email...');

		try {
			const res = await sendTestEmail(normalizedEmail);
			if (res.success && res.data?.sent) {
				setTestEmailStatus('sent');
				setTestEmailMessage(
					res.message ?? 'Test email sent successfully.',
				);
				return;
			}

			setTestEmailStatus('error');
			setTestEmailMessage(
				res.message ?? 'Test email could not be sent.',
			);
		} catch (error) {
			setTestEmailStatus('error');
			setTestEmailMessage(getErrorMessage(error));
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

	const handleImportedSettings = (imported: PluginSettings) => {
		setSettings(imported);
		setSaveStatus('saved');
		setTimeout(() => setSaveStatus('idle'), 3000);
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

			<Tabs tabs={settingsTabs} activeTab={activeTab} onChange={setActiveTab} />

			{activeTab === 'general' && (
				<GeneralSettings
					settings={settings}
					onChange={handleChange}
					onEmailChange={handleEmailChange}
					onSendTestEmail={handleSendTestEmail}
					onSave={handleSave}
					saveStatus={saveStatus}
					saveMessage={saveMessage}
					emailError={emailError}
					testEmailStatus={testEmailStatus}
					testEmailMessage={testEmailMessage}
				/>
			)}
			{activeTab === 'advanced' && (
				<AdvancedSettings
					settings={settings}
					onChange={handleChange}
					onSave={handleSave}
					onClearLogs={handleClearLogs}
					onImportedSettings={handleImportedSettings}
					saveStatus={saveStatus}
					settingsScope={settingsScope}
				/>
			)}
		</div>
	);
};
