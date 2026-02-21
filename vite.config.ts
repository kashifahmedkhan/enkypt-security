import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig({
	plugins: [react()],
	build: {
		target: 'es2018',
		outDir: 'admin/dist',
		emptyOutDir: true,
		rollupOptions: {
			input: {
				dashboard: path.resolve(__dirname, 'admin/src/main.tsx'),
			},
			output: {
				format: 'iife',
				name: 'CipherWizDashboard',
				banner: '/* phpcs:ignoreFile */',
				entryFileNames: '[name].js',
				chunkFileNames: 'chunks/[name]-[hash].js',
				assetFileNames: 'assets/[name]-[hash][extname]',
			},
		},
	},
	resolve: {
		alias: {
			'@': path.resolve(__dirname, 'admin/src'),
		},
	},
});
