import React from 'react';
import clsx from 'clsx';

interface SwitchProps {
	label?: string;
	description?: string;
	checked: boolean;
	onChange: (checked: boolean) => void;
	disabled?: boolean;
}

export const Switch: React.FC<SwitchProps> = ({
	label,
	description,
	checked,
	onChange,
	disabled = false,
}) => {
	return (
		<div className="flex items-center justify-between">
			{(label || description) && (
				<div className="flex-1 mr-4">
					{label && (
						<span className="text-sm font-medium text-text-primary">
							{label}
						</span>
					)}
					{description && (
						<p className="text-xs text-slate-400 mt-0.5">
							{description}
						</p>
					)}
				</div>
			)}
			<button
				type="button"
				role="switch"
				aria-checked={checked}
				aria-label={label}
				onClick={() => !disabled && onChange(!checked)}
				className={clsx(
					'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent',
					'transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-bg-primary',
					checked ? 'bg-blue-600' : 'bg-slate-600',
					disabled && 'opacity-50 cursor-not-allowed',
				)}
			>
				<span
					className={clsx(
						'pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow-lg',
						'transform transition duration-200 ease-in-out',
						checked ? 'translate-x-5' : 'translate-x-0',
					)}
				/>
			</button>
		</div>
	);
};
