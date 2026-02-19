/** @type {import('tailwindcss').Config} */
module.exports = {
	content: ['./admin/src/**/*.{ts,tsx}'],
	theme: {
		extend: {
			colors: {
				'bg-primary': 'var(--color-bg-primary)',
				'bg-secondary': 'var(--color-bg-secondary)',
				'text-primary': 'var(--color-text-primary)',
				'accent-primary': 'var(--color-accent-primary)',
			},
		},
	},
	plugins: [],
};
