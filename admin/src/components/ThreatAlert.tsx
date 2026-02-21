import React from 'react';
import { AlertTriangle } from 'lucide-react';
import { Modal } from '@/components/ui/Modal';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import type { Threat } from '@/api/types';

interface ThreatAlertProps {
	threat: Threat;
	action: 'quarantine' | 'delete' | 'whitelist';
	onConfirm: () => void;
	onCancel: () => void;
}

const ACTION_LABELS: Record<ThreatAlertProps['action'], string> = {
	quarantine: 'Quarantine File',
	delete: 'Delete Threat',
	whitelist: 'Whitelist File',
};

const ACTION_DESCRIPTIONS: Record<ThreatAlertProps['action'], string> = {
	quarantine:
		'This will move the file to the cipherwiz-quarantine directory and block web access to it. The file will be removed from your active WordPress installation.',
	delete:
		'This will permanently delete the threat record and the quarantined file (if present) from disk. This action cannot be undone.',
	whitelist:
		'This will mark the file as trusted and exclude it from future scan results. Only whitelist files you are certain are safe.',
};

const ACTION_VARIANTS: Record<
	ThreatAlertProps['action'],
	'primary' | 'danger' | 'secondary'
> = {
	quarantine: 'primary',
	delete: 'danger',
	whitelist: 'secondary',
};

const SEVERITY_VARIANTS: Record<
	Threat['severity'],
	'danger' | 'warning' | 'neutral' | 'success'
> = {
	critical: 'danger',
	high: 'warning',
	medium: 'neutral',
	low: 'success',
};

export const ThreatAlert: React.FC<ThreatAlertProps> = ({
	threat,
	action,
	onConfirm,
	onCancel,
}) => {
	return (
		<Modal
			isOpen
			onClose={onCancel}
			title={ACTION_LABELS[action]}
			size="md"
		>
			<div className="space-y-4">
				<div className="flex items-start gap-3 p-3 rounded-lg bg-slate-700/40">
					<AlertTriangle className="h-5 w-5 text-yellow-400 mt-0.5 shrink-0" />
					<div className="min-w-0">
						<p className="text-sm font-medium text-white break-all">
							{threat.file}
						</p>
						<div className="flex items-center gap-2 mt-1">
							<Badge variant={SEVERITY_VARIANTS[threat.severity]}>
								{threat.severity.toUpperCase()}
							</Badge>
							<span className="text-xs text-slate-400">{threat.type}</span>
						</div>
					</div>
				</div>

				<p className="text-sm text-slate-300">
					{ACTION_DESCRIPTIONS[action]}
				</p>

				<div className="flex justify-end gap-3 pt-2">
					<Button variant="secondary" size="sm" onClick={onCancel}>
						Cancel
					</Button>
					<Button
						variant={ACTION_VARIANTS[action]}
						size="sm"
						onClick={onConfirm}
					>
						{ACTION_LABELS[action]}
					</Button>
				</div>
			</div>
		</Modal>
	);
};
