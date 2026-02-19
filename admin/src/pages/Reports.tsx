import React from 'react';
import { FileText, Download, Mail, Calendar, Rocket } from 'lucide-react';
import { Card } from '@/components/ui/Card';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { useUserStore } from '@/stores/userStore';

export const Reports: React.FC = () => {
	const { licenseTier } = useUserStore();
	const isFreeTier = licenseTier === 'starter';

	return (
		<div className="space-y-6">
			<div>
				<h1 className="text-2xl font-bold text-white">Reports</h1>
				<p className="text-slate-400 mt-1">
					Security reports and activity summaries
				</p>
			</div>

			{isFreeTier ? (
				<Card>
					<div className="flex flex-col items-center justify-center py-16 text-center">
						<div className="p-4 rounded-2xl bg-slate-700/30 mb-4">
							<FileText className="h-10 w-10 text-blue-400" />
						</div>
						<h3 className="text-lg font-semibold text-white mb-2">
							Security Reports
						</h3>
						<p className="text-sm text-slate-400 max-w-md mb-4">
							Generate detailed PDF security reports for your site.
							Schedule automatic weekly or daily reports delivered
							to your email.
						</p>
						<div className="flex flex-col items-center gap-3">
							<Badge variant="warning">
								Growth Tier Required
							</Badge>
							<a
								href={`${window.wpcipherData?.adminUrl ?? ''}admin.php?page=wp-cipher-upgrade`}
							>
								<Button variant="primary" size="sm">
									<Rocket className="h-4 w-4" />
									Upgrade to Growth
								</Button>
							</a>
						</div>
					</div>
				</Card>
			) : (
				<div className="space-y-6">
					{/* Report Actions */}
					<div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
						<Card>
							<div className="flex items-center gap-3 mb-3">
								<Download className="h-5 w-5 text-blue-400" />
								<span className="text-sm font-medium text-white">
									Generate Report
								</span>
							</div>
							<p className="text-xs text-slate-400 mb-3">
								Create a PDF security report for your site.
							</p>
							<Button variant="secondary" size="sm" className="w-full">
								Generate
							</Button>
						</Card>

						<Card>
							<div className="flex items-center gap-3 mb-3">
								<Calendar className="h-5 w-5 text-green-400" />
								<span className="text-sm font-medium text-white">
									Scheduled Reports
								</span>
							</div>
							<p className="text-xs text-slate-400 mb-3">
								Configure automatic report delivery.
							</p>
							<Button variant="secondary" size="sm" className="w-full">
								Configure
							</Button>
						</Card>

						<Card>
							<div className="flex items-center gap-3 mb-3">
								<Mail className="h-5 w-5 text-purple-400" />
								<span className="text-sm font-medium text-white">
									Email Reports
								</span>
							</div>
							<p className="text-xs text-slate-400 mb-3">
								Manage email delivery settings.
							</p>
							<Button variant="secondary" size="sm" className="w-full">
								Settings
							</Button>
						</Card>
					</div>

					{/* Report History */}
					<Card
						title="Report History"
						description="Previously generated security reports"
					>
						<div className="flex flex-col items-center justify-center py-12 text-center">
							<FileText className="h-12 w-12 text-slate-600 mb-3" />
							<p className="text-sm text-slate-400">
								No reports generated yet. Generate your first
								security report above.
							</p>
						</div>
					</Card>
				</div>
			)}
		</div>
	);
};
