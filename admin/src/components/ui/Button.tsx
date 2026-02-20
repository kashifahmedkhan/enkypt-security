import React from 'react';
import clsx from 'clsx';

interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
	variant?: 'primary' | 'secondary' | 'danger' | 'ghost';
	size?: 'sm' | 'md' | 'lg';
	isLoading?: boolean;
}

export const Button: React.FC<ButtonProps> = ({
	variant = 'primary',
	size = 'md',
	isLoading = false,
	type,
	className,
	children,
	disabled,
	...props
}) => {
	const baseClasses =
		'inline-flex items-center justify-center rounded-lg font-semibold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-bg-primary';

	const variantClasses = {
		primary:
			'bg-blue-600 hover:bg-blue-700 text-white focus:ring-blue-500',
		secondary:
			'bg-slate-700 hover:bg-slate-600 text-white focus:ring-slate-500',
		danger: 'bg-red-600 hover:bg-red-700 text-white focus:ring-red-500',
		ghost: 'bg-transparent hover:bg-slate-700/50 text-slate-300 focus:ring-slate-500',
	};

	const sizeClasses = {
		sm: 'px-3 py-1.5 text-sm gap-1.5',
		md: 'px-4 py-2 text-sm gap-2',
		lg: 'px-6 py-3 text-base gap-2.5',
	};

	return (
		<button
			type={type ?? 'button'}
			className={clsx(
				baseClasses,
				variantClasses[variant],
				sizeClasses[size],
				(isLoading || disabled) && 'opacity-50 cursor-not-allowed',
				className,
			)}
			disabled={isLoading || disabled}
			{...props}
		>
			{isLoading && (
				<svg
					className="animate-spin -ml-1 h-4 w-4"
					fill="none"
					viewBox="0 0 24 24"
				>
					<circle
						className="opacity-25"
						cx="12"
						cy="12"
						r="10"
						stroke="currentColor"
						strokeWidth="4"
					/>
					<path
						className="opacity-75"
						fill="currentColor"
						d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
					/>
				</svg>
			)}
			{children}
		</button>
	);
};
