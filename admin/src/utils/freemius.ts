const DEFAULT_UPGRADE_URL = 'https://enkypt.com';

const isUsableUrl = (value: unknown): value is string => {
	if (typeof value !== 'string') {
		return false;
	}

	const normalized = value.trim();
	if (!normalized || normalized === '#') {
		return false;
	}

	return !normalized.toLowerCase().startsWith('javascript:');
};

const resolvePricingFallbackUrl = (): string => {
	const adminUrl = window.enkyptData?.adminUrl ?? '';
	if (isUsableUrl(adminUrl)) {
		return `${adminUrl}admin.php?page=enkypt-security-pricing`;
	}
	return DEFAULT_UPGRADE_URL;
};

export const resolveFreemiusUpgradeUrl = (isConnected: boolean): string => {
	const freemius = window.enkyptData?.freemius;
	const fallbackUrl = resolvePricingFallbackUrl();

	if (!isConnected) {
		return fallbackUrl;
	}

	const candidates = [freemius?.upgradeUrl, window.enkyptData?.upgradeUrl, fallbackUrl];

	for (const candidate of candidates) {
		if (isUsableUrl(candidate)) {
			return candidate;
		}
	}

	return DEFAULT_UPGRADE_URL;
};

export const openFreemiusUpgrade = (url: string): void => {
	if (!isUsableUrl(url)) {
		window.location.assign(resolvePricingFallbackUrl());
		return;
	}

	window.location.assign(url);
};
