import React from 'react';
import { motion } from 'framer-motion';
import { RefreshCw } from 'lucide-react';
import { useSecurityStore } from '@/stores/securityStore';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { GRADE_COLORS } from '@/utils/constants';

interface SecurityScoreCardProps {
	onRefresh: () => void;
}

const RADIUS = 54;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;

function getGradeStops(grade: string): [string, string] {
	if (grade.startsWith('A')) return ['#22c55e', '#16a34a'];
	if (grade.startsWith('B')) return ['#3b82f6', '#2563eb'];
	if (grade.startsWith('C')) return ['#eab308', '#ca8a04'];
	if (grade.startsWith('D')) return ['#f97316', '#ea580c'];
	return ['#ef4444', '#dc2626'];
}

function getStatusLabel(score: number): { label: string; variant: 'success' | 'warning' | 'danger' | 'info' } {
	if (score >= 90) return { label: 'Excellent', variant: 'success' };
	if (score >= 80) return { label: 'Good', variant: 'success' };
	if (score >= 70) return { label: 'Fair', variant: 'warning' };
	if (score >= 60) return { label: 'Needs Improvement', variant: 'warning' };
	return { label: 'Critical', variant: 'danger' };
}

export const SecurityScoreCard: React.FC<SecurityScoreCardProps> = ({ onRefresh }) => {
	const { healthScore, grade, isLoadingHealthScore, lastScanDate } = useSecurityStore();

	const hasScore = grade !== 'F' || healthScore > 0;
	const offset = CIRCUMFERENCE - (healthScore / 100) * CIRCUMFERENCE;
	const [stopA, stopB] = getGradeStops(grade);
	const gradeColor = GRADE_COLORS[grade as keyof typeof GRADE_COLORS] ?? GRADE_COLORS.F;
	const status = getStatusLabel(healthScore);

	return (
		<Card
			title="Security Health Score"
			action={
				<Button
					variant="secondary"
					size="sm"
					onClick={onRefresh}
					disabled={isLoadingHealthScore}
				>
					<RefreshCw
						className={`h-4 w-4 ${isLoadingHealthScore ? 'animate-spin' : ''}`}
					/>
					{isLoadingHealthScore ? 'Checking...' : 'Refresh'}
				</Button>
			}
		>
			<div className="flex items-center gap-8">
				{/* SVG Progress Ring */}
				<div className="relative shrink-0">
					<svg
						width="140"
						height="140"
						viewBox="0 0 120 120"
						className="-rotate-90"
					>
						<defs>
							<linearGradient
								id="scoreGradient"
								x1="0%"
								y1="0%"
								x2="100%"
								y2="0%"
							>
								<stop offset="0%" stopColor={stopA} />
								<stop offset="100%" stopColor={stopB} />
							</linearGradient>
						</defs>

						{/* Background circle */}
						<circle
							cx="60"
							cy="60"
							r={RADIUS}
							fill="none"
							stroke="currentColor"
							className="text-slate-700"
							strokeWidth="8"
						/>

						{/* Progress circle */}
						{hasScore && (
							<motion.circle
								cx="60"
								cy="60"
								r={RADIUS}
								fill="none"
								stroke="url(#scoreGradient)"
								strokeWidth="8"
								strokeLinecap="round"
								strokeDasharray={CIRCUMFERENCE}
								initial={{ strokeDashoffset: CIRCUMFERENCE }}
								animate={{ strokeDashoffset: offset }}
								transition={{
									duration: 1,
									ease: 'easeOut',
									delay: 0.2,
								}}
							/>
						)}
					</svg>

					{/* Center grade text */}
					<div className="absolute inset-0 flex items-center justify-center">
						{hasScore ? (
							<motion.span
								initial={{ scale: 0, opacity: 0 }}
								animate={{ scale: 1, opacity: 1 }}
								transition={{
									type: 'spring',
									stiffness: 260,
									damping: 20,
									delay: 0.5,
								}}
								className={`text-4xl font-bold bg-gradient-to-r ${gradeColor} bg-clip-text text-transparent`}
							>
								{grade}
							</motion.span>
						) : (
							<span className="text-3xl font-bold text-slate-500">
								--
							</span>
						)}
					</div>
				</div>

				{/* Score details */}
				<div className="flex-1 min-w-0">
					{hasScore ? (
						<>
							<motion.div
								initial={{ opacity: 0, y: 8 }}
								animate={{ opacity: 1, y: 0 }}
								transition={{ delay: 0.3 }}
								className="mb-3"
							>
								<span className="text-3xl font-bold text-white">
									{healthScore}
								</span>
								<span className="text-lg text-slate-400">/100</span>
							</motion.div>

							{/* Progress bar */}
							<div className="w-full bg-slate-700 rounded-full h-2.5 overflow-hidden mb-3">
								<motion.div
									initial={{ width: 0 }}
									animate={{ width: `${healthScore}%` }}
									transition={{
										duration: 0.8,
										ease: 'easeOut',
										delay: 0.2,
									}}
									className={`h-full rounded-full bg-gradient-to-r ${gradeColor}`}
								/>
							</div>

							<div className="flex items-center gap-3">
								<Badge variant={status.variant} size="md">
									{status.label}
								</Badge>
								{lastScanDate && (
									<span className="text-xs text-slate-500">
										Last checked:{' '}
										{new Date(lastScanDate).toLocaleString()}
									</span>
								)}
							</div>
						</>
					) : (
						<div className="space-y-2">
							<p className="text-sm text-slate-400">
								Run a health check to calculate your site&apos;s
								security score across 10 criteria.
							</p>
							<Button
								variant="primary"
								size="sm"
								onClick={onRefresh}
								disabled={isLoadingHealthScore}
							>
								{isLoadingHealthScore
									? 'Calculating...'
									: 'Run Health Check'}
							</Button>
						</div>
					)}
				</div>
			</div>
		</Card>
	);
};
