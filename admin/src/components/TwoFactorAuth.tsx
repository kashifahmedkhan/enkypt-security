import React, { useState, useEffect, useCallback } from 'react';
import {
	KeyRound,
	ShieldCheck,
	ShieldOff,
	RefreshCw,
	Copy,
	Check,
} from 'lucide-react';
import QRCode from 'qrcode';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { Alert } from '@/components/ui/Alert';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import {
	getTwoFactorStatus,
	setupTwoFactor,
	confirmTwoFactor,
	disableTwoFactor,
	regenerateBackupCodes,
} from '@/api/client';
import type { TwoFactorStatus, TwoFactorSetup } from '@/api/types';

type Step = 'status' | 'setup' | 'confirm' | 'backup_codes' | 'disable';

export const TwoFactorAuth: React.FC = () => {
	const [status, setStatus] = useState<TwoFactorStatus | null>(null);
	const [setup, setSetup] = useState<TwoFactorSetup | null>(null);
	const [backupCodes, setBackupCodes] = useState<string[]>([]);
	const [step, setStep] = useState<Step>('status');
	const [code, setCode] = useState('');
	const [loading, setLoading] = useState(true);
	const [submitting, setSubmitting] = useState(false);
	const [error, setError] = useState<string | null>(null);
	const [copied, setCopied] = useState(false);
	const [qrCodeDataUrl, setQrCodeDataUrl] = useState<string | null>(null);
	const [qrGenerating, setQrGenerating] = useState(false);
	const [qrError, setQrError] = useState<string | null>(null);

	const fetchStatus = useCallback(async () => {
		const res = await getTwoFactorStatus();
		if (res.success) setStatus(res.data);
	}, []);

	useEffect(() => {
		fetchStatus().finally(() => setLoading(false));
	}, [fetchStatus]);

	useEffect(() => {
		let mounted = true;

		if (!setup?.provisioning_uri) {
			setQrCodeDataUrl(null);
			setQrError(null);
			return () => {
				mounted = false;
			};
		}

		setQrGenerating(true);
		setQrError(null);

		QRCode.toDataURL(setup.provisioning_uri, {
			width: 220,
			margin: 1,
			errorCorrectionLevel: 'M',
		})
			.then((url) => {
				if (mounted) {
					setQrCodeDataUrl(url);
				}
			})
			.catch(() => {
				if (mounted) {
					setQrCodeDataUrl(null);
					setQrError(
						'Could not render QR code in browser. Use the manual key below.',
					);
				}
			})
			.finally(() => {
				if (mounted) {
					setQrGenerating(false);
				}
			});

		return () => {
			mounted = false;
		};
	}, [setup?.provisioning_uri]);

	const handleStartSetup = async () => {
		setSubmitting(true);
		setError(null);
		try {
			const res = await setupTwoFactor();
			if (res.success) {
				setSetup(res.data);
				setQrCodeDataUrl(null);
				setQrError(null);
				setStep('setup');
			} else {
				setError(res.message ?? 'Failed to start setup.');
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to start setup.');
		} finally {
			setSubmitting(false);
		}
	};

	const handleConfirm = async () => {
		if (!code.trim()) return;
		setSubmitting(true);
		setError(null);
		try {
			const res = await confirmTwoFactor(code.trim());
			if (res.success) {
				setBackupCodes(res.data.backup_codes);
				setCode('');
				setStep('backup_codes');
				await fetchStatus();
			} else {
				setError(res.message ?? 'Invalid code. Please try again.');
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Verification failed.');
		} finally {
			setSubmitting(false);
		}
	};

	const handleDisable = async () => {
		if (!code.trim()) return;
		setSubmitting(true);
		setError(null);
		try {
			const res = await disableTwoFactor(code.trim());
			if (res.success) {
				setCode('');
				setStep('status');
				await fetchStatus();
			} else {
				setError(res.message ?? 'Invalid code. Could not disable 2FA.');
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to disable 2FA.');
		} finally {
			setSubmitting(false);
		}
	};

	const handleRegenerateCodes = async () => {
		setSubmitting(true);
		setError(null);
		try {
			const res = await regenerateBackupCodes();
			if (res.success) {
				setBackupCodes(res.data.backup_codes);
				setStep('backup_codes');
			} else {
				setError(res.message ?? 'Failed to regenerate codes.');
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to regenerate codes.');
		} finally {
			setSubmitting(false);
		}
	};

	const copyBackupCodes = async () => {
		await navigator.clipboard.writeText(backupCodes.join('\n'));
		setCopied(true);
		setTimeout(() => setCopied(false), 2000);
	};

	if (loading) {
		return (
			<div className="flex justify-center py-16">
				<LoadingSpinner />
			</div>
		);
	}

	return (
		<div className="space-y-6">
			{error && (
				<Alert variant="danger" onDismiss={() => setError(null)}>
					{error}
				</Alert>
			)}

			{/* Status header */}
			<Card>
				<div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
					<div>
						<h2 className="text-lg font-semibold text-white">
							Two-Factor Authentication
						</h2>
						<p className="text-sm text-slate-400 mt-0.5">
							Add an extra layer of login security with TOTP-based 2FA.
							Compatible with Google Authenticator and Authy.
						</p>
					</div>
					<div className="flex items-center gap-3">
						<Badge
							variant={status?.enabled ? 'success' : 'neutral'}
						>
							{status?.enabled ? 'Enabled' : 'Disabled'}
						</Badge>
						<Button
							variant="ghost"
							size="sm"
							onClick={() => fetchStatus()}
							aria-label="Refresh two-factor status"
						>
							<RefreshCw className="h-4 w-4" />
						</Button>
					</div>
				</div>
			</Card>

			{/* Step: status — show enable / manage options */}
			{step === 'status' && (
				<Card title="Setup">
					{status?.enabled ? (
						<div className="space-y-4">
							<div className="flex items-center gap-3 p-4 rounded-lg bg-green-500/10 border border-green-500/20">
								<ShieldCheck className="h-6 w-6 text-green-400 shrink-0" />
								<p className="text-sm text-slate-300">
									Two-factor authentication is active for your account.
									You will be prompted for a code each time you log in.
								</p>
							</div>
							<div className="flex flex-wrap gap-3">
								<Button
									variant="secondary"
									size="sm"
									onClick={handleRegenerateCodes}
									isLoading={submitting}
								>
									<RefreshCw className="h-4 w-4" />
									Regenerate Backup Codes
								</Button>
								<Button
									variant="danger"
									size="sm"
									onClick={() => {
										setCode('');
										setError(null);
										setStep('disable');
									}}
								>
									<ShieldOff className="h-4 w-4" />
									Disable 2FA
								</Button>
							</div>
						</div>
					) : (
						<div className="space-y-4">
							<div className="flex items-center gap-3 p-4 rounded-lg bg-slate-700/30 border border-slate-600/40">
								<KeyRound className="h-6 w-6 text-slate-400 shrink-0" />
								<p className="text-sm text-slate-400">
									Two-factor authentication is not enabled. Enable it to
									significantly reduce the risk of unauthorized account access.
								</p>
							</div>
							<Button
								variant="primary"
								size="sm"
								onClick={handleStartSetup}
								isLoading={submitting}
							>
								<ShieldCheck className="h-4 w-4" />
								Enable Two-Factor Authentication
							</Button>
						</div>
					)}
				</Card>
			)}

			{/* Step: setup — scan QR code */}
			{step === 'setup' && setup && (
				<Card
					title="Scan QR Code"
					description="Open your authenticator app and scan this QR code, then enter the 6-digit code below to confirm."
				>
					<div className="flex flex-col items-center gap-6">
						<div className="p-3 bg-white rounded-xl min-h-[226px] min-w-[226px] flex items-center justify-center">
							{qrGenerating ? (
								<LoadingSpinner />
							) : qrCodeDataUrl ? (
								<img
									src={qrCodeDataUrl}
									alt="Two-factor authentication QR code"
									width={200}
									height={200}
								/>
							) : (
								<p className="text-xs text-slate-700 text-center px-2">
									QR unavailable
								</p>
							)}
						</div>
						{qrError && <p className="text-xs text-yellow-400">{qrError}</p>}

						<div className="text-center">
							<p className="text-xs text-slate-400 mb-1">
								Can't scan? Enter this key manually:
							</p>
							<code className="text-sm font-mono text-white bg-slate-700/50 px-3 py-1.5 rounded-lg select-all">
								{setup.secret}
							</code>
						</div>

						<div className="w-full max-w-sm space-y-3">
							<div>
								<label
									htmlFor="totp_code"
									className="block text-sm text-slate-300 mb-1"
								>
									Verification Code
								</label>
								<input
									id="totp_code"
									type="text"
									value={code}
									onChange={(e) => setCode(e.target.value)}
									onKeyDown={(e) => e.key === 'Enter' && handleConfirm()}
									placeholder="000000"
									maxLength={6}
									inputMode="numeric"
									autoComplete="one-time-code"
									className="w-full px-3 py-2 rounded-lg bg-slate-700 border border-slate-600 text-white text-sm placeholder-slate-400 text-center text-lg tracking-widest focus:outline-none focus:ring-2 focus:ring-blue-500"
								/>
							</div>
							<div className="flex gap-3">
								<Button
									variant="ghost"
									size="sm"
									onClick={() => setStep('status')}
								>
									Cancel
								</Button>
								<Button
									variant="primary"
									size="sm"
									onClick={handleConfirm}
									isLoading={submitting}
									disabled={code.trim().length < 6}
								>
									Confirm &amp; Enable
								</Button>
							</div>
						</div>
					</div>
				</Card>
			)}

			{/* Step: backup codes — display after enable */}
			{step === 'backup_codes' && backupCodes.length > 0 && (
				<Card
					title="Save Your Backup Codes"
					description="Store these codes in a safe place. Each code can only be used once to log in if you lose access to your authenticator app."
				>
					<div className="space-y-4">
						<div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
							{backupCodes.map((c) => (
								<code
									key={c}
									className="px-3 py-2 text-sm font-mono text-white bg-slate-700/60 border border-slate-600/40 rounded-lg text-center select-all"
								>
									{c}
								</code>
							))}
						</div>
						<div className="flex gap-3">
							<Button
								variant="secondary"
								size="sm"
								onClick={copyBackupCodes}
							>
								{copied ? (
									<>
										<Check className="h-4 w-4" />
										Copied!
									</>
								) : (
									<>
										<Copy className="h-4 w-4" />
										Copy All
									</>
								)}
							</Button>
							<Button
								variant="primary"
								size="sm"
								onClick={() => setStep('status')}
							>
								Done
							</Button>
						</div>
					</div>
				</Card>
			)}

			{/* Step: disable — confirm with code */}
			{step === 'disable' && (
				<Card
					title="Disable Two-Factor Authentication"
					description="Enter your current 6-digit authenticator code (or a backup code) to confirm."
				>
					<div className="w-full max-w-sm space-y-3">
						<div>
							<label
								htmlFor="disable_code"
								className="block text-sm text-slate-300 mb-1"
							>
								Authentication Code
							</label>
							<input
								id="disable_code"
								type="text"
								value={code}
								onChange={(e) => setCode(e.target.value)}
								onKeyDown={(e) => e.key === 'Enter' && handleDisable()}
								placeholder="000000"
								maxLength={9}
								autoComplete="one-time-code"
								className="w-full px-3 py-2 rounded-lg bg-slate-700 border border-slate-600 text-white text-sm placeholder-slate-400 text-center text-lg tracking-widest focus:outline-none focus:ring-2 focus:ring-red-500"
							/>
						</div>
						<div className="flex gap-3">
							<Button
								variant="ghost"
								size="sm"
								onClick={() => {
									setCode('');
									setStep('status');
								}}
							>
								Cancel
							</Button>
							<Button
								variant="danger"
								size="sm"
								onClick={handleDisable}
								isLoading={submitting}
								disabled={!code.trim()}
							>
								Disable 2FA
							</Button>
						</div>
					</div>
				</Card>
			)}
		</div>
	);
};
