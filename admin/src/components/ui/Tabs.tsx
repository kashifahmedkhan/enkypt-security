import React, { useState } from 'react';
import clsx from 'clsx';

interface Tab {
	id: string;
	label: string;
	icon?: React.ReactNode;
}

interface TabsProps {
	tabs: Tab[];
	activeTab?: string;
	onChange: (tabId: string) => void;
	className?: string;
}

export const Tabs: React.FC<TabsProps> = ({
	tabs,
	activeTab,
	onChange,
	className,
}) => {
	const [active, setActive] = useState(activeTab ?? tabs[0]?.id ?? '');

	const currentTab = activeTab ?? active;

	const handleChange = (tabId: string) => {
		setActive(tabId);
		onChange(tabId);
	};

	return (
		<div
			className={clsx(
				'flex space-x-1 rounded-lg bg-slate-800/50 p-1',
				className,
			)}
			role="tablist"
		>
			{tabs.map((tab) => (
				<button
					key={tab.id}
					role="tab"
					aria-selected={currentTab === tab.id}
					onClick={() => handleChange(tab.id)}
					className={clsx(
						'flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium transition-all duration-200',
						currentTab === tab.id
							? 'bg-slate-700 text-white shadow-sm'
							: 'text-slate-400 hover:text-slate-200 hover:bg-slate-700/50',
					)}
				>
					{tab.icon}
					{tab.label}
				</button>
			))}
		</div>
	);
};
