import React from 'react';
import clsx from 'clsx';

interface CardProps {
	title?: string;
	description?: string;
	action?: React.ReactNode;
	children: React.ReactNode;
	className?: string;
	padding?: boolean;
}

export const Card: React.FC<CardProps> = ({
	title,
	description,
	action,
	children,
	className,
	padding = true,
}) => {
	return (
		<div
			className={clsx(
				'rounded-xl bg-slate-800 border border-slate-700/50',
				className,
			)}
		>
			{(title || action) && (
				<div className="flex items-center justify-between px-6 py-4 border-b border-slate-700/50">
					<div>
						{title && (
							<h3 className="text-base font-semibold text-text-primary">
								{title}
							</h3>
						)}
						{description && (
							<p className="text-sm text-slate-400 mt-0.5">
								{description}
							</p>
						)}
					</div>
					{action}
				</div>
			)}
			<div className={clsx(padding && 'p-6')}>{children}</div>
		</div>
	);
};
