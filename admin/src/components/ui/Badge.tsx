import React from 'react';
import clsx from 'clsx';

interface BadgeProps {
	variant?: 'success' | 'warning' | 'danger' | 'info' | 'neutral';
	size?: 'sm' | 'md';
	children: React.ReactNode;
	className?: string;
}

export const Badge: React.FC<BadgeProps> = ({
	variant = 'neutral',
	size = 'sm',
	children,
	className,
}) => {
	const variantClasses = {
		success: 'bg-green-500/10 text-green-400 ring-green-500/20',
		warning: 'bg-yellow-500/10 text-yellow-400 ring-yellow-500/20',
		danger: 'bg-red-500/10 text-red-400 ring-red-500/20',
		info: 'bg-blue-500/10 text-blue-400 ring-blue-500/20',
		neutral: 'bg-slate-500/10 text-slate-400 ring-slate-500/20',
	};

	const sizeClasses = {
		sm: 'px-2 py-0.5 text-xs',
		md: 'px-2.5 py-1 text-sm',
	};

	return (
		<span
			className={clsx(
				'inline-flex items-center rounded-full font-medium ring-1 ring-inset',
				variantClasses[variant],
				sizeClasses[size],
				className,
			)}
		>
			{children}
		</span>
	);
};
