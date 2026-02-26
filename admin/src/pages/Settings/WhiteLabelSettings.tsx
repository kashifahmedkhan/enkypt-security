import React from 'react';
import { Palette, Shield, Lock } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Switch } from '@/components/ui/Switch';
import { Input } from '@/components/ui/Input';
import { Button } from '@/components/ui/Button';
import { Alert } from '@/components/ui/Alert';
import type { PluginSettings } from '@/api/types';

type SaveStatus = 'idle' | 'saving' | 'saved' | 'error';

interface WhiteLabelSettingsProps {
	settings: Partial<PluginSettings>;
	onChange: <K extends keyof PluginSettings>(
		key: K,
		value: PluginSettings[K],
	) => void;
	onSave: () => void;
	saveStatus: SaveStatus;
	isUnlocked: boolean;
}

export const WhiteLabelSettings: React.FC<WhiteLabelSettingsProps> = ({
	settings,
	onChange,
	onSave,
	saveStatus,
	isUnlocked,
}) => {
	const pluginName = settings.white_label_plugin_name || 'Enkypt Security';
	const logoUrl = settings.white_label_logo_url || '';
	const supportEmail = settings.white_label_support_email || '';
	const isEnabled = Boolean(settings.white_label_enabled) && isUnlocked;

	return (
		<div className="space-y-6">
			{!isUnlocked && (
				<Alert variant="warning" title="Scale Plan Required">
					White-label branding is available on the Scale plan.
				</Alert>
			)}

			<Card
				title="White-Label Branding"
				description="Customize plugin identity shown to clients."
			>
				<div className="space-y-5">
					<Switch
						label="Enable White-Label Mode"
						description="Replace Enkypt Security branding in the admin interface."
						checked={isEnabled}
						onChange={(checked) =>
							onChange('white_label_enabled', checked)
						}
						disabled={!isUnlocked}
					/>

					<div className="grid grid-cols-1 md:grid-cols-2 gap-4">
						<Input
							label="Plugin Display Name"
							placeholder="Your Agency Security"
							value={pluginName}
							onChange={(e) =>
								onChange(
									'white_label_plugin_name',
									e.target.value,
								)
							}
							disabled={!isUnlocked}
						/>
						<Input
							label="Support Email"
							type="email"
							placeholder="support@agency.com"
							value={supportEmail}
							onChange={(e) =>
								onChange(
									'white_label_support_email',
									e.target.value,
								)
							}
							disabled={!isUnlocked}
						/>
					</div>

					<Input
						label="Logo URL"
						placeholder="https://example.com/logo.png"
						value={logoUrl}
						onChange={(e) =>
							onChange('white_label_logo_url', e.target.value)
						}
						disabled={!isUnlocked}
					/>
				</div>
			</Card>

			<Card
				title="Brand Preview"
				description="Approximate header appearance after branding is applied."
			>
				<div className="flex items-center gap-3 rounded-lg border border-slate-700/60 bg-slate-900/50 px-4 py-3">
					{isEnabled && logoUrl ? (
						<img
							src={logoUrl}
							alt={pluginName}
							className="h-8 w-8 rounded object-contain"
						/>
					) : (
						<div className="h-8 w-8 rounded bg-slate-800 flex items-center justify-center">
							{isUnlocked ? (
								<Palette className="h-4 w-4 text-blue-400" />
							) : (
								<Lock className="h-4 w-4 text-slate-500" />
							)}
						</div>
					)}
					<div className="flex-1">
						<p className="text-sm text-slate-400">Plugin Name</p>
						<p className="text-base font-semibold text-white">
							{isEnabled ? pluginName : 'Enkypt Security'}
						</p>
						{isEnabled && supportEmail && (
							<p className="text-xs text-slate-400 mt-1">
								Support: {supportEmail}
							</p>
						)}
					</div>
					<Shield className="h-5 w-5 text-slate-500" />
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
					disabled={saveStatus === 'saving' || !isUnlocked}
				>
					{saveStatus === 'saving'
						? 'Saving...'
						: 'Save Branding'}
				</Button>
			</div>
		</div>
	);
};
