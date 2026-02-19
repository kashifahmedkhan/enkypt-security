export function isValidEmail(email: string): boolean {
	const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
	return pattern.test(email);
}

export function isValidLicenseKey(key: string): boolean {
	const pattern = /^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/;
	return pattern.test(key.toUpperCase());
}

export function isValidIpAddress(ip: string): boolean {
	const ipv4Pattern =
		/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/;
	const ipv6Pattern = /^([0-9a-fA-F]{1,4}:){7}[0-9a-fA-F]{1,4}$/;

	return ipv4Pattern.test(ip) || ipv6Pattern.test(ip);
}

export function isPositiveInteger(value: unknown): boolean {
	if (typeof value === 'number') {
		return Number.isInteger(value) && value > 0;
	}
	if (typeof value === 'string') {
		const num = parseInt(value, 10);
		return !isNaN(num) && num > 0;
	}
	return false;
}
