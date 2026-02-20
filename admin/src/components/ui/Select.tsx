import React from 'react';
import clsx from 'clsx';

interface SelectOption {
	value: string;
	label: string;
}

interface SelectProps
	extends React.SelectHTMLAttributes<HTMLSelectElement> {
	label?: string;
	options: SelectOption[];
	error?: string;
}

export const Select: React.FC<SelectProps> = ({
	label,
	options,
	error,
	className,
	id,
	...props
}) => {
	const selectId = id ?? label?.toLowerCase().replace(/\s+/g, '-');
	const errorId = error && selectId ? `${selectId}-error` : undefined;

	return (
		<div className="space-y-1">
			{label && (
				<label
					htmlFor={selectId}
					className="block text-sm font-medium text-text-primary"
				>
					{label}
				</label>
			)}
			<select
				id={selectId}
				aria-invalid={Boolean(error)}
				aria-describedby={errorId}
				className={clsx(
					'w-full rounded-lg border bg-slate-800 px-3 py-2 text-sm text-text-primary',
					'focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent',
					'transition-colors duration-200',
					error
						? 'border-red-500'
						: 'border-slate-600 hover:border-slate-500',
					className,
				)}
				{...props}
			>
				{options.map((option) => (
					<option key={option.value} value={option.value}>
						{option.label}
					</option>
				))}
			</select>
			{error && (
				<p id={errorId} className="text-sm text-red-400">
					{error}
				</p>
			)}
		</div>
	);
};
