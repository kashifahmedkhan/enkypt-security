import React from 'react';
import ReactDOM from 'react-dom/client';
import apiFetch from '@wordpress/api-fetch';
import { App } from './App';
import './styles/tailwind.css';

// Configure apiFetch before the app renders.
//
// Without createRootURLMiddleware, apiFetch uses the raw path string as the
// fetch() URL (e.g. "/enkypt/v1/health-score" → same-origin path, missing
// /wp-json/). Every request hits the wrong URL and returns 404.
//
// Without createNonceMiddleware, WordPress rejects all REST requests with 401.
//
// Order matters: root URL middleware must be registered first so it runs last
// in the chain (middlewares execute in reverse registration order), converting
// the path to a full URL before the nonce header is attached.
if (window.enkyptData?.restRoot) {
	apiFetch.use(
		apiFetch.createRootURLMiddleware(window.enkyptData.restRoot),
	);
}

if (window.enkyptData?.nonce) {
	apiFetch.use(apiFetch.createNonceMiddleware(window.enkyptData.nonce));
}

const rootElement = document.getElementById('enkypt-root');

if (rootElement) {
	const root = ReactDOM.createRoot(rootElement);
	root.render(
		<React.StrictMode>
			<App />
		</React.StrictMode>,
	);
}
