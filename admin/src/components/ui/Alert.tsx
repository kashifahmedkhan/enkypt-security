import React from 'react';
import clsx from 'clsx';
import {
	AlertCircle,
	CheckCircle2,
	AlertTriangle,
	Info,
	X,
} from 'lucide-react';

interface AlertProps {
	variant?: 'success' | 'warning' | 'danger' | 'info';
	title?: string;
	children: React.ReactNode;
	onDismiss?: () => void;
	className?: string;
}

const icons = {
	success: CheckCircle2,
	warning: AlertTriangle,
	danger: AlertCircle,
	info: Info,
};

const variantStyles = {
	success: 'bg-green-500/10 border-green-500/20 text-green-400',
	warning: 'bg-yellow-500/10 border-yellow-500/20 text-yellow-400',
	danger: 'bg-red-500/10 border-red-500/20 text-red-400',
	info: 'bg-blue-500/10 border-blue-500/20 text-blue-400',
};

export const Alert: React.FC<AlertProps> = ({
	variant = 'info',
	title,
	children,
	onDismiss,
	className,
}) => {
	const Icon = icons[variant];

	return (
		<div
			className={clsx(
				'rounded-lg border p-4',
				variantStyles[variant],
				className,
			)}
			role="alert"
			aria-live={variant === 'danger' ? 'assertive' : 'polite'}
		>
			<div className="flex">
				<Icon className="h-5 w-5 shrink-0 mt-0.5" />
				<div className="ml-3 flex-1">
					{title && (
						<h3 className="text-sm font-semibold">{title}</h3>
					)}
					<div className="text-sm opacity-90">{children}</div>
				</div>
				{onDismiss && (
					<button
						type="button"
						onClick={onDismiss}
						className="ml-auto -mr-1 -mt-1 p-1 rounded-md opacity-70 hover:opacity-100 transition-opacity"
						aria-label="Dismiss"
					>
						<X className="h-4 w-4" />
					</button>
				)}
			</div>
		</div>
	);
};
