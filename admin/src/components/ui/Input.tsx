import React from 'react';
import clsx from 'clsx';

interface InputProps extends React.InputHTMLAttributes<HTMLInputElement> {
	label?: string;
	error?: string;
}

export const Input: React.FC<InputProps> = ({
	label,
	error,
	className,
	id,
	...props
}) => {
	const inputId = id ?? label?.toLowerCase().replace(/\s+/g, '-');
	const errorId = error && inputId ? `${inputId}-error` : undefined;

	return (
		<div className="space-y-1">
			{label && (
				<label
					htmlFor={inputId}
					className="block text-sm font-medium text-text-primary"
				>
					{label}
				</label>
			)}
			<input
				id={inputId}
				aria-invalid={Boolean(error)}
				aria-describedby={errorId}
				className={clsx(
					'w-full rounded-lg border bg-slate-800 px-3 py-2 text-sm text-text-primary placeholder-slate-500',
					'focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent',
					'transition-colors duration-200',
					error
						? 'border-red-500'
						: 'border-slate-600 hover:border-slate-500',
					className,
				)}
				{...props}
			/>
			{error && (
				<p id={errorId} className="text-sm text-red-400">
					{error}
				</p>
			)}
		</div>
	);
};
