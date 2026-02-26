import React, { useRef, useState } from 'react';
import { Download, Upload } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Switch } from '@/components/ui/Switch';
import { Select } from '@/components/ui/Select';
import { Button } from '@/components/ui/Button';
import { Alert } from '@/components/ui/Alert';
import {
	exportSettings,
	importSettings,
} from '@/api/client';
import type {
	PluginSettings,
	SettingsExportPayload,
} from '@/api/types';

type SaveStatus = 'idle' | 'saving' | 'saved' | 'error';
type SettingsScope = 'site' | 'network';

interface AdvancedSettingsProps {
	settings: Partial<PluginSettings>;
	onChange: <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => void;
	onSave: () => void;
	onClearLogs: () => void;
	onImportedSettings: (settings: PluginSettings) => void;
	saveStatus: SaveStatus;
	settingsScope: SettingsScope;
}

const SCHEDULE_OPTIONS = [
	{ value: 'hourly', label: 'Hourly' },
	{ value: 'daily', label: 'Daily' },
	{ value: 'weekly', label: 'Weekly' },
];

export const AdvancedSettings: React.FC<AdvancedSettingsProps> = ({
	settings,
	onChange,
	onSave,
	onClearLogs,
	onImportedSettings,
	saveStatus,
	settingsScope,
}) => {
	const [isExporting, setIsExporting] = useState(false);
	const [isImporting, setIsImporting] = useState(false);
	const [error, setError] = useState<string | null>(null);
	const [message, setMessage] = useState<string | null>(null);
	const fileInputRef = useRef<HTMLInputElement | null>(null);

	const handleExport = async () => {
		setIsExporting(true);
		setError(null);
		setMessage(null);
		try {
			const res = await exportSettings(settingsScope);
			if (!res.success || !res.data) {
				throw new Error(res.message || 'Export failed.');
			}

			const payload: SettingsExportPayload = res.data;
			const json = JSON.stringify(payload, null, 2);
			const blob = new Blob([json], { type: 'application/json' });
			const url = URL.createObjectURL(blob);
			const a = document.createElement('a');
			a.href = url;
			a.download = `enkypt-security-settings-${payload.scope}-${payload.exported_at.replace(
				/[^0-9]/g,
				'',
			)}.json`;
			a.click();
			URL.revokeObjectURL(url);
			setMessage('Settings exported successfully.');
		} catch (err) {
			const msg =
				err instanceof Error ? err.message : 'Export failed.';
			setError(msg);
		} finally {
			setIsExporting(false);
		}
	};

	const handleImportClick = () => {
		fileInputRef.current?.click();
	};

	const handleImportFile = async (
		e: React.ChangeEvent<HTMLInputElement>,
	) => {
		const file = e.target.files?.[0];
		if (!file) {
			return;
		}

		setIsImporting(true);
		setError(null);
		setMessage(null);

		try {
			const text = await file.text();
			const parsed = JSON.parse(text) as unknown;

			if (!parsed || typeof parsed !== 'object') {
				throw new Error('Invalid import file format.');
			}

			const record = parsed as Record<string, unknown>;
			const settingsPayload =
				record.settings && typeof record.settings === 'object'
					? (record.settings as Partial<PluginSettings>)
					: (record as Partial<PluginSettings>);

			const res = await importSettings(settingsPayload, settingsScope);
			if (!res.success || !res.data) {
				throw new Error(res.message || 'Import failed.');
			}

			onImportedSettings(res.data);
			setMessage('Settings imported successfully.');
		} catch (err) {
			const msg =
				err instanceof Error ? err.message : 'Import failed.';
			setError(msg);
		} finally {
			setIsImporting(false);
			e.target.value = '';
		}
	};

	return (
		<div className="space-y-6">
			{error && (
				<Alert variant="danger" title="Advanced Settings Error">
					{error}
				</Alert>
			)}
			{message && <Alert variant="success">{message}</Alert>}

			<Card
				title="Scheduler"
				description="Configure recurring maintenance and security jobs."
			>
				<div className="space-y-4">
					<Switch
						label="Debug Mode"
						description="Enable verbose diagnostic mode for troubleshooting."
						checked={settings.debug_mode ?? false}
						onChange={(checked) => onChange('debug_mode', checked)}
					/>
					<Switch
						label="Scheduled Malware Scans"
						description="Run recurring quick scans automatically."
						checked={settings.malware_scan_enabled ?? true}
						onChange={(checked) =>
							onChange('malware_scan_enabled', checked)
						}
					/>

					<div className="grid grid-cols-1 md:grid-cols-2 gap-4">
						<Select
							label="Malware Scan Schedule"
							options={SCHEDULE_OPTIONS}
							value={settings.malware_scan_schedule ?? 'daily'}
							onChange={(e) =>
								onChange(
									'malware_scan_schedule',
									e.target.value,
								)
							}
						/>
						<Select
							label="File Integrity Schedule"
							options={SCHEDULE_OPTIONS}
							value={settings.file_check_schedule ?? 'daily'}
							onChange={(e) =>
								onChange(
									'file_check_schedule',
									e.target.value,
								)
							}
						/>
						<Select
							label="Report Schedule"
							options={SCHEDULE_OPTIONS}
							value={settings.reports_schedule ?? 'weekly'}
							onChange={(e) =>
								onChange(
									'reports_schedule',
									e.target.value,
								)
							}
						/>
						<Select
							label="Log Cleanup Schedule"
							options={SCHEDULE_OPTIONS}
							value={settings.log_cleanup_schedule ?? 'daily'}
							onChange={(e) =>
								onChange(
									'log_cleanup_schedule',
									e.target.value,
								)
							}
						/>
					</div>
				</div>
			</Card>

			<Card
				title="Data Management"
				description="Retention, maintenance, and settings transport."
			>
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

					<div className="flex flex-wrap gap-3">
						<Button
							variant="danger"
							size="sm"
							onClick={onClearLogs}
						>
							Clear Activity Logs
						</Button>
					</div>

					<div className="pt-2 border-t border-slate-700/50">
						<p className="text-sm text-slate-400 mb-3">
							Import/Export settings for the current{' '}
							{settingsScope} scope.
						</p>
						<div className="flex flex-wrap gap-3">
							<Button
								variant="secondary"
								size="sm"
								onClick={handleExport}
								disabled={isExporting || isImporting}
							>
								<Download className="h-4 w-4" />
								{isExporting
									? 'Exporting...'
									: 'Export Settings'}
							</Button>
							<Button
								variant="secondary"
								size="sm"
								onClick={handleImportClick}
								disabled={isImporting || isExporting}
							>
								<Upload className="h-4 w-4" />
								{isImporting
									? 'Importing...'
									: 'Import Settings'}
							</Button>
							<input
								ref={fileInputRef}
								type="file"
								accept="application/json"
								className="hidden"
								aria-label="Import settings file"
								onChange={handleImportFile}
							/>
						</div>
					</div>
				</div>
			</Card>

			<div className="flex items-center justify-end gap-3">
				{saveStatus === 'saved' && (
					<span className="text-sm text-green-400">Saved</span>
				)}
				{saveStatus === 'error' && (
					<span className="text-sm text-red-400">
						Save failed
					</span>
				)}
				<Button
					variant="primary"
					onClick={onSave}
					disabled={saveStatus === 'saving' || isImporting}
				>
					{saveStatus === 'saving'
						? 'Saving...'
						: 'Save Advanced Settings'}
				</Button>
			</div>
		</div>
	);
};
