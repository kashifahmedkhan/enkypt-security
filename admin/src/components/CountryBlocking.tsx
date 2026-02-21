import React, { useState, useEffect, useCallback } from 'react';
import {
	Globe,
	ShieldCheck,
	ShieldOff,
	RefreshCw,
	Search,
	X,
	Database,
	Upload,
} from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { Badge } from '@/components/ui/Badge';
import { Alert } from '@/components/ui/Alert';
import { LoadingSpinner } from '@/components/ui/LoadingSpinner';
import {
	getCountryBlockingConfig,
	updateCountryBlockingConfig,
	uploadCountryBlockingDatabase,
} from '@/api/client';
import type { CountryBlockingConfig, Country } from '@/api/types';

type BlockMode = 'block' | 'allow';

export const CountryBlocking: React.FC = () => {
	const [config, setConfig] = useState<CountryBlockingConfig | null>(null);
	const [loading, setLoading] = useState(true);
	const [saving, setSaving] = useState(false);
	const [error, setError] = useState<string | null>(null);
	const [success, setSuccess] = useState<string | null>(null);
	const [search, setSearch] = useState('');
	const [selectedDbFile, setSelectedDbFile] = useState<File | null>(null);
	const [uploadingDb, setUploadingDb] = useState(false);

	// Local editable state
	const [enabled, setEnabled] = useState(false);
	const [mode, setMode] = useState<BlockMode>('block');
	const [selectedCodes, setSelectedCodes] = useState<string[]>([]);

	const fetchConfig = useCallback(async () => {
		setLoading(true);
		setError(null);
		try {
			const res = await getCountryBlockingConfig();
			if (res.success) {
				const cfg = res.data;
				setConfig(cfg);
				setEnabled(cfg.enabled);
				setMode(cfg.mode);
				setSelectedCodes(
					cfg.mode === 'block' ? cfg.blocked_countries : cfg.allowed_countries,
				);
			}
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to load config.');
		} finally {
			setLoading(false);
		}
	}, []);

	useEffect(() => {
		fetchConfig();
	}, [fetchConfig]);

	const handleSave = async () => {
		setSaving(true);
		setError(null);
		setSuccess(null);
		try {
			const res = await updateCountryBlockingConfig({
				enabled,
				mode,
				countries: selectedCodes,
			});
			if (res.success) {
				setConfig(res.data);
			}
			setSuccess('Country blocking settings saved.');
		} catch (err: unknown) {
			setError(err instanceof Error ? err.message : 'Failed to save.');
		} finally {
			setSaving(false);
		}
	};

	const handleDatabaseUpload = async () => {
		if (!selectedDbFile) {
			return;
		}

		setUploadingDb(true);
		setError(null);
		setSuccess(null);

		try {
			const res = await uploadCountryBlockingDatabase(selectedDbFile);
			if (res.success) {
				setConfig(res.data);
			}
			setSelectedDbFile(null);
			setSuccess('GeoIP database uploaded successfully.');
		} catch (err: unknown) {
			setError(
				err instanceof Error
					? err.message
					: 'Failed to upload GeoIP database.',
			);
		} finally {
			setUploadingDb(false);
		}
	};

	const handleModeChange = (newMode: BlockMode) => {
		setMode(newMode);
		// Swap to the correct list for the new mode
		if (config) {
			setSelectedCodes(
				newMode === 'block'
					? config.blocked_countries
					: config.allowed_countries,
			);
		} else {
			setSelectedCodes([]);
		}
	};

	const toggleCountry = (code: string) => {
		setSelectedCodes((prev) =>
			prev.includes(code) ? prev.filter((c) => c !== code) : [...prev, code],
		);
	};

	const removeCountry = (code: string) => {
		setSelectedCodes((prev) => prev.filter((c) => c !== code));
	};

	if (loading) {
		return (
			<div className="flex justify-center py-16">
				<LoadingSpinner />
			</div>
		);
	}

	const allCountries: Country[] = config?.countries ?? [];
	const filtered = search.trim()
		? allCountries.filter(
				(c) =>
					c.name.toLowerCase().includes(search.toLowerCase()) ||
					c.code.toLowerCase().includes(search.toLowerCase()),
			)
		: allCountries;

	const selectedCountryNames = selectedCodes
		.map((code) => allCountries.find((c) => c.code === code))
		.filter(Boolean) as Country[];
	const geoipUploadDirectory = (() => {
		const expectedPath =
			config?.expected_path ?? 'wp-content/uploads/cipherwiz/GeoLite2-Country.mmdb';
		const lastSlash = expectedPath.lastIndexOf('/');
		return lastSlash >= 0 ? expectedPath.slice(0, lastSlash + 1) : expectedPath;
	})();

	return (
		<div className="space-y-6">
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

			{/* Controls */}
			<Card>
				<div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
					<div>
						<h2 className="text-lg font-semibold text-white">
							Country Blocking
						</h2>
						<p className="text-sm text-slate-400 mt-0.5">
							Block or restrict traffic based on the visitor's geographic
							location
						</p>
					</div>
					<div className="flex items-center gap-3">
						<Badge variant={enabled ? 'success' : 'neutral'}>
							{enabled ? 'Active' : 'Disabled'}
						</Badge>
						<Button
							variant="ghost"
							size="sm"
							onClick={fetchConfig}
							aria-label="Refresh country blocking data"
						>
							<RefreshCw className="h-4 w-4" />
						</Button>
					</div>
				</div>

				{/* DB status */}
				{!config?.has_database && (
					<div className="mt-4 flex items-start gap-3 p-3 rounded-lg bg-yellow-500/10 border border-yellow-500/20">
						<Database className="h-5 w-5 text-yellow-400 shrink-0 mt-0.5" />
						<div className="w-full">
							<p className="text-sm text-yellow-300 font-semibold">
								GeoIP Database Not Found
							</p>
							<div className="mt-1.5 space-y-1">
								<p className="text-sm leading-5 text-slate-200">
									Download the free{' '}
									<strong className="font-semibold text-white">
										GeoLite2-Country.mmdb
									</strong>{' '}
									from{' '}
									<a
										href="https://www.maxmind.com/en/geolite2/signup"
										target="_blank"
										rel="noopener noreferrer"
										className="text-blue-500 underline hover:text-blue-400"
									>
										MaxMind (free account)
									</a>
									.
								</p>
								<p className="text-sm leading-5 text-slate-200">
									You can upload it directly here, or place it at{' '}
									<code className="rounded border border-slate-600 bg-slate-900/60 px-1.5 py-0.5 text-slate-200">
										{geoipUploadDirectory}
									</code>
									.
								</p>
								<p className="text-sm leading-5 text-slate-200">
									This uploads path is persistent across plugin updates.
								</p>
							</div>
							<div className="mt-3 flex flex-col sm:flex-row sm:items-center gap-2">
								<input
									type="file"
									accept=".mmdb"
									onChange={(event) =>
										setSelectedDbFile(event.target.files?.[0] ?? null)
									}
									className="w-full sm:max-w-sm text-xs text-slate-300 file:mr-3 file:rounded file:border-0 file:bg-slate-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-200 hover:file:bg-slate-600"
								/>
								<Button
									variant="secondary"
									size="sm"
									onClick={handleDatabaseUpload}
									isLoading={uploadingDb}
									disabled={!selectedDbFile}
								>
									<Upload className="h-4 w-4" />
									Upload Database
								</Button>
							</div>
						</div>
					</div>
				)}

				{/* Settings form */}
				<div className="mt-5 space-y-4">
					{/* Enable toggle */}
					<div className="flex items-center gap-3">
						<button
							onClick={() => setEnabled((v) => !v)}
							className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none ${
								enabled ? 'bg-blue-600' : 'bg-slate-600'
							}`}
							aria-label="Toggle country blocking"
						>
							<span
								className={`inline-block h-4 w-4 transform rounded-full bg-white transition-transform ${
									enabled ? 'translate-x-6' : 'translate-x-1'
								}`}
							/>
						</button>
						<span className="text-sm text-slate-300">
							Enable country blocking
						</span>
					</div>

					{/* Mode selector */}
					<div>
						<p className="text-sm text-slate-400 mb-2">Mode</p>
						<div className="flex rounded-lg overflow-hidden border border-slate-600 w-fit">
							{(['block', 'allow'] as BlockMode[]).map((m) => (
								<button
									key={m}
									onClick={() => handleModeChange(m)}
									className={`px-4 py-1.5 text-sm font-medium capitalize transition-colors ${
										mode === m
											? 'bg-blue-600 text-white'
											: 'bg-slate-700 text-slate-300 hover:bg-slate-600'
									}`}
								>
									{m === 'block' ? 'Block listed' : 'Allow listed only'}
								</button>
							))}
						</div>
						<p className="text-xs text-slate-500 mt-1.5">
							{mode === 'block'
								? 'Deny access from the selected countries.'
								: 'Allow access only from the selected countries; deny all others.'}
						</p>
					</div>

					<Button
						variant="primary"
						size="sm"
						onClick={handleSave}
						isLoading={saving}
					>
						{enabled ? (
							<ShieldCheck className="h-4 w-4" />
						) : (
							<ShieldOff className="h-4 w-4" />
						)}
						Save Settings
					</Button>
				</div>
			</Card>

			{/* Selected countries */}
			{selectedCountryNames.length > 0 && (
				<Card
					title={
						mode === 'block'
							? `Blocked Countries (${selectedCodes.length})`
							: `Allowed Countries (${selectedCodes.length})`
					}
				>
					<div className="flex flex-wrap gap-2">
						{selectedCountryNames.map((c) => (
							<span
								key={c.code}
								className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-700 text-slate-200"
							>
								<span className="font-mono opacity-60">{c.code}</span>
								{c.name}
								<button
									onClick={() => removeCountry(c.code)}
									className="ml-1 text-slate-400 hover:text-red-400 transition-colors"
									aria-label={`Remove ${c.name}`}
								>
									<X className="h-3 w-3" />
								</button>
							</span>
						))}
					</div>
				</Card>
			)}

			{/* Country selector */}
			<Card
				title="Select Countries"
				description={
					mode === 'block'
						? 'Choose countries to block'
						: 'Choose countries to allow'
				}
			>
				<div className="relative mb-4">
					<Search className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
					<input
						type="text"
						value={search}
						onChange={(e) => setSearch(e.target.value)}
						placeholder="Search Countries..."
						aria-label="Search countries"
						className="w-full pl-9 pr-3 py-2 rounded-lg bg-slate-700 border border-slate-600 text-white text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
						style={{ paddingLeft: '2.75rem' }}
					/>
				</div>

				<div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-1 max-h-72 overflow-y-auto pr-1">
					{filtered.map((country) => {
						const selected = selectedCodes.includes(country.code);
						return (
							<button
								key={country.code}
								onClick={() => toggleCountry(country.code)}
								className={`flex items-center gap-2 px-3 py-2 rounded-lg text-left text-sm transition-colors ${
									selected
										? 'bg-blue-600/20 border border-blue-500/40 text-white'
										: 'bg-slate-700/40 border border-transparent text-slate-300 hover:bg-slate-700'
								}`}
							>
								<Globe className="h-3.5 w-3.5 shrink-0 text-slate-400" />
								<span className="font-mono text-xs text-slate-500 shrink-0 w-7">
									{country.code}
								</span>
								<span className="truncate">{country.name}</span>
							</button>
						);
					})}
				</div>
			</Card>

			{/* Stats */}
			{config && config.stats.total > 0 && (
				<Card title="Block Statistics">
					<div className="flex items-center gap-4 flex-wrap">
						<div className="text-center">
							<p className="text-2xl font-bold text-red-400">
								{config.stats.total.toLocaleString()}
							</p>
							<p className="text-xs text-slate-400 mt-0.5">Total Blocked</p>
						</div>
						{Object.entries(config.stats.by_country)
							.sort(([, a], [, b]) => b - a)
							.slice(0, 5)
							.map(([code, count]) => {
								const name =
									allCountries.find((c) => c.code === code)?.name ?? code;
								return (
									<div key={code} className="text-center">
										<p className="text-lg font-bold text-orange-400">
											{count.toLocaleString()}
										</p>
										<p className="text-xs text-slate-400 mt-0.5">{name}</p>
									</div>
								);
							})}
					</div>
				</Card>
			)}
		</div>
	);
};
