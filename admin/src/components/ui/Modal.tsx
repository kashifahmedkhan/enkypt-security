import React, { useEffect, useId, useRef } from 'react';
import clsx from 'clsx';
import { X } from 'lucide-react';

interface ModalProps {
	isOpen: boolean;
	onClose: () => void;
	title?: string;
	children: React.ReactNode;
	size?: 'sm' | 'md' | 'lg';
}

export const Modal: React.FC<ModalProps> = ({
	isOpen,
	onClose,
	title,
	children,
	size = 'md',
}) => {
	const overlayRef = useRef<HTMLDivElement>(null);
	const panelRef = useRef<HTMLDivElement>(null);
	const previousFocusRef = useRef<HTMLElement | null>(null);
	const titleId = useId();

	useEffect(() => {
		if (!isOpen) {
			return;
		}

		previousFocusRef.current = document.activeElement as HTMLElement | null;

		const focusable = panelRef.current?.querySelectorAll<HTMLElement>(
			'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
		);
		if (focusable && focusable.length > 0) {
			focusable[0].focus();
		} else {
			panelRef.current?.focus();
		}

		const handleKeydown = (e: KeyboardEvent) => {
			if (e.key === 'Escape') {
				onClose();
				return;
			}

			if (e.key !== 'Tab' || !panelRef.current) {
				return;
			}

			const focusableElements = panelRef.current.querySelectorAll<HTMLElement>(
				'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
			);

			if (focusableElements.length === 0) {
				e.preventDefault();
				return;
			}

			const first = focusableElements[0];
			const last = focusableElements[focusableElements.length - 1];
			const active = document.activeElement;

			if (e.shiftKey && active === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && active === last) {
				e.preventDefault();
				first.focus();
			}
		};

		document.addEventListener('keydown', handleKeydown);
		document.body.style.overflow = 'hidden';

		return () => {
			document.removeEventListener('keydown', handleKeydown);
			document.body.style.overflow = '';
			previousFocusRef.current?.focus();
		};
	}, [isOpen, onClose]);

	if (!isOpen) return null;

	const sizeClasses = {
		sm: 'max-w-sm',
		md: 'max-w-lg',
		lg: 'max-w-2xl',
	};

	const handleOverlayClick = (e: React.MouseEvent) => {
		if (e.target === overlayRef.current) onClose();
	};

	return (
		<div
			ref={overlayRef}
			onClick={handleOverlayClick}
			className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
			role="dialog"
			aria-modal="true"
			aria-labelledby={title ? titleId : undefined}
		>
			<div
				ref={panelRef}
				tabIndex={-1}
				className={clsx(
					'w-full rounded-xl bg-slate-800 border border-slate-700 shadow-2xl',
					sizeClasses[size],
				)}
			>
				{title && (
					<div className="flex items-center justify-between px-6 py-4 border-b border-slate-700">
						<h2
							id={titleId}
							className="text-lg font-semibold text-text-primary"
						>
							{title}
						</h2>
						<button
							type="button"
							onClick={onClose}
							className="p-1 rounded-md text-slate-400 hover:text-text-primary hover:bg-slate-700 transition-colors"
							aria-label="Close"
						>
							<X className="h-5 w-5" />
						</button>
					</div>
				)}
				<div className="px-6 py-4">{children}</div>
			</div>
		</div>
	);
};
