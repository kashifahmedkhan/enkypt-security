<?php
/**
 * Security Reports module
 *
 * @package Enkypt Security
 * @subpackage Modules
 * @since 1.0.0
 */

declare( strict_types=1 );

namespace Enkypt\Modules; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Enkypt\Utils\Enkypt_Logger;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Module requires aggregate/security reporting queries.

/**
 * Class Enkypt_Reports
 *
 * Generates security reports aggregating data from all active modules:
 * health score, malware scan results, WAF events, vulnerabilities,
 * and recent activity logs.
 *
 * Reports are stored as JSON in the `enkypt_latest_report` option and
 * the last 10 reports are kept in `enkypt_report_history`.
 *
 * Supports scheduled delivery via wp_cron (daily / weekly).
 *
 * @since 1.0.0
 */
class Enkypt_Reports {

	/**
	 * Option key for the latest report.
	 */
	const LATEST_REPORT_OPTION = 'enkypt_latest_report';

	/**
	 * Option key for report history (last 10).
	 */
	const HISTORY_OPTION = 'enkypt_report_history';

	/**
	 * Maximum reports to keep in history.
	 */
	const MAX_HISTORY = 10;

	/**
	 * Cron hook name for scheduled reports.
	 */
	const CRON_HOOK = 'enkypt_send_scheduled_report';

	// -------------------------------------------------------------------------
	// Hooks
	// -------------------------------------------------------------------------

	/**
	 * Register cron hook callback.
	 *
	 * Called from Enkypt_Core::init().
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( self::CRON_HOOK, array( $this, 'send_scheduled_report' ) );
	}

	/**
	 * Send the scheduled email report (called by wp-cron).
	 *
	 * @return void
	 */
	public function send_scheduled_report(): void {
		$report = self::generate();
		self::send_email( $report );
	}

	// -------------------------------------------------------------------------
	// Public static API
	// -------------------------------------------------------------------------

	/**
	 * Generate a full security report and persist it.
	 *
	 * @return array<string, mixed> Report data.
	 */
	public static function generate(): array {
		global $wpdb;

		$report = array(
			'generated_at'    => current_time( 'mysql' ),
			'site_url'        => get_site_url(),
			'site_name'       => get_bloginfo( 'name' ),
			'wp_version'      => get_bloginfo( 'version' ),
			'health'          => self::collect_health(),
			'malware'         => self::collect_malware( $wpdb ),
			'waf'             => self::collect_waf( $wpdb ),
			'vulnerabilities' => self::collect_vulnerabilities( $wpdb ),
			'activity'        => self::collect_activity( $wpdb ),
		);

		// Persist latest report.
		update_option( self::LATEST_REPORT_OPTION, $report, false );

		// Append to history.
		$history = (array) get_option( self::HISTORY_OPTION, array() );
		$summary = array(
			'generated_at' => $report['generated_at'],
			'score'        => $report['health']['score'] ?? 0,
			'threats'      => $report['malware']['total_active'] ?? 0,
			'waf_blocks'   => $report['waf']['total_month'] ?? 0,
			'open_vulns'   => $report['vulnerabilities']['total_open'] ?? 0,
		);
		array_unshift( $history, $summary );
		$history = array_slice( $history, 0, self::MAX_HISTORY );
		update_option( self::HISTORY_OPTION, $history, false );

		Enkypt_Logger::log( 'report_generated', __( 'Security report generated', 'enkypt-security' ), 'info' );

		return $report;
	}

	/**
	 * Return the most recently generated report, or null if none exists.
	 *
	 * @return array<string, mixed>|null Report data.
	 */
	public static function get_latest(): ?array {
		$report = get_option( self::LATEST_REPORT_OPTION, null );
		return is_array( $report ) ? $report : null;
	}

	/**
	 * Return the report history summaries.
	 *
	 * @return array<int, array<string, mixed>> History entries.
	 */
	public static function get_history(): array {
		return (array) get_option( self::HISTORY_OPTION, array() );
	}

	/**
	 * Generate a simple PDF document for the provided report payload.
	 *
	 * @param array<string, mixed> $report Report data array.
	 * @return string Raw PDF contents.
	 */
	public static function generate_pdf( array $report ): string {
		$checks   = array_slice(
			is_array( $report['health']['checks'] ?? null ) ? $report['health']['checks'] : array(),
			0,
			10
		);
		$activity = array_slice(
			is_array( $report['activity'] ?? null ) ? $report['activity'] : array(),
			0,
			12
		);
		$history  = array_slice( self::get_history(), 0, 10 );

		$line_specs   = array();
		$line_specs[] = array(
			'style' => 'title',
			'text'  => __( 'Enkypt Security Report', 'enkypt-security' ),
		);
		$line_specs[] = array(
			'style' => 'meta',
			'text'  => __( 'Generated:', 'enkypt-security' ) . ' ' . self::truncate_pdf_text(
				(string) ( $report['generated_at'] ?? current_time( 'mysql' ) ),
				40
			),
		);
		$line_specs[] = array(
			'style' => 'meta',
			'text'  => __( 'Site:', 'enkypt-security' ) . ' ' . self::truncate_pdf_text(
				(string) ( $report['site_name'] ?? get_bloginfo( 'name' ) ),
				70
			),
		);
		$line_specs[] = array(
			'style' => 'meta',
			'text'  => __( 'URL:', 'enkypt-security' ) . ' ' . self::truncate_pdf_text(
				(string) ( $report['site_url'] ?? get_site_url() ),
				90
			),
		);
		$line_specs[] = array(
			'style' => 'spacer',
			'text'  => '',
		);

		$line_specs[] = array(
			'style' => 'section',
			'text'  => __( 'Executive Summary', 'enkypt-security' ),
		);
		$line_specs[] = array(
			'style' => 'body',
			'text'  => sprintf(
				/* translators: 1: numeric score, 2: letter grade */
				__( 'Security Score: %1$d/100 (Grade %2$s)', 'enkypt-security' ),
				(int) ( $report['health']['score'] ?? 0 ),
				self::truncate_pdf_text( (string) ( $report['health']['grade'] ?? 'F' ), 3 )
			),
		);
		$line_specs[] = array(
			'style' => 'body',
			'text'  => sprintf(
				/* translators: 1: threat count, 2: WAF block count, 3: vulnerability count */
				__( 'Active Threats: %1$d | WAF Blocks (30d): %2$d | Open Vulnerabilities: %3$d', 'enkypt-security' ),
				(int) ( $report['malware']['total_active'] ?? 0 ),
				(int) ( $report['waf']['total_month'] ?? 0 ),
				(int) ( $report['vulnerabilities']['total_open'] ?? 0 )
			),
		);
		$line_specs[] = array(
			'style' => 'spacer',
			'text'  => '',
		);

		$line_specs[] = array(
			'style' => 'section',
			'text'  => __( 'Health Checks', 'enkypt-security' ),
		);
		if ( empty( $checks ) ) {
			$line_specs[] = array(
				'style' => 'body',
				'text'  => __( '- No health checks available.', 'enkypt-security' ),
			);
		} else {
			foreach ( $checks as $check ) {
				$status = self::normalize_status_label( (string) ( $check['status'] ?? 'skipped' ) );
				$name   = self::truncate_pdf_text( (string) ( $check['name'] ?? 'Unnamed check' ), 70 );
				$msg    = self::truncate_pdf_text( (string) ( $check['message'] ?? '' ), 80 );

				$line_specs[] = array(
					'style' => 'body',
					'text'  => '' !== $msg
						? sprintf( '- [%s] %s - %s', $status, $name, $msg )
						: sprintf( '- [%s] %s', $status, $name ),
				);
			}
		}
		$line_specs[] = array(
			'style' => 'spacer',
			'text'  => '',
		);

		$line_specs[] = array(
			'style' => 'section',
			'text'  => __( 'Recent Activity (max 12)', 'enkypt-security' ),
		);
		if ( empty( $activity ) ) {
			$line_specs[] = array(
				'style' => 'body',
				'text'  => __( '- No activity records found.', 'enkypt-security' ),
			);
		} else {
			foreach ( $activity as $entry ) {
				$date        = self::truncate_pdf_text( (string) ( $entry['created_at'] ?? '' ), 19 );
				$severity    = self::normalize_status_label( (string) ( $entry['severity'] ?? 'info' ) );
				$event_type  = self::truncate_pdf_text( (string) ( $entry['event_type'] ?? 'event' ), 40 );
				$description = self::truncate_pdf_text( (string) ( $entry['description'] ?? '' ), 70 );

				$line_specs[] = array(
					'style' => 'body',
					'text'  => '' !== $description
						? sprintf( '- %s | %s | %s | %s', $date, $severity, $event_type, $description )
						: sprintf( '- %s | %s | %s', $date, $severity, $event_type ),
				);
			}
		}
		$line_specs[] = array(
			'style' => 'spacer',
			'text'  => '',
		);

		$line_specs[] = array(
			'style' => 'section',
			'text'  => __( 'Report History', 'enkypt-security' ),
		);
		if ( empty( $history ) ) {
			$line_specs[] = array(
				'style' => 'body',
				'text'  => __( '- No previous reports available.', 'enkypt-security' ),
			);
		} else {
			foreach ( $history as $item ) {
				$line_specs[] = array(
					'style' => 'body',
					'text'  => sprintf(
						'- %s | Score %d | Threats %d | WAF %d | Open Vulns %d',
						self::truncate_pdf_text( (string) ( $item['generated_at'] ?? '' ), 19 ),
						(int) ( $item['score'] ?? 0 ),
						(int) ( $item['threats'] ?? 0 ),
						(int) ( $item['waf_blocks'] ?? 0 ),
						(int) ( $item['open_vulns'] ?? 0 )
					),
				);
			}
		}

		$render_lines = array();
		foreach ( $line_specs as $spec ) {
			$style = (string) ( $spec['style'] ?? 'body' );
			$text  = (string) ( $spec['text'] ?? '' );

			if ( 'spacer' === $style ) {
				$render_lines[] = array(
					'style' => 'spacer',
					'text'  => '',
				);
				continue;
			}

			$max_width = in_array( $style, array( 'title', 'section' ), true ) ? 72 : 96;
			$wrapped   = self::wrap_pdf_text( $text, $max_width );

			foreach ( $wrapped as $wrapped_line ) {
				$render_lines[] = array(
					'style' => $style,
					'text'  => $wrapped_line,
				);
			}
		}

		$max_render_lines = 58;
		if ( count( $render_lines ) > $max_render_lines ) {
			$render_lines   = array_slice( $render_lines, 0, $max_render_lines - 1 );
			$render_lines[] = array(
				'style' => 'detail',
				'text'  => __( '... Output truncated to keep the PDF on a single page.', 'enkypt-security' ),
			);
		}

		$pdf_stream    = "BT\n/F1 11 Tf\n14 TL\n50 770 Td\n";
		$current_style = '';

		foreach ( $render_lines as $index => $line ) {
			if ( $index > 0 ) {
				$pdf_stream .= "T*\n";
			}

			$style = (string) ( $line['style'] ?? 'body' );
			if ( $style !== $current_style ) {
				$pdf_stream   .= self::pdf_font_command( $style );
				$current_style = $style;
			}

			if ( 'spacer' === $style ) {
				continue;
			}

			$pdf_stream .= '(' . self::escape_pdf_text( (string) $line['text'] ) . ") Tj\n";
		}
		$pdf_stream .= 'ET';

		$objects   = array();
		$objects[] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj';
		$objects[] = '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj';
		$objects[] = '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >> endobj';
		$objects[] = '4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';
		$objects[] = '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >> endobj';
		$objects[] = '6 0 obj << /Length ' . strlen( $pdf_stream ) . " >> stream\n" . $pdf_stream . "\nendstream endobj";

		$pdf_content = "%PDF-1.4\n";
		$offsets     = array( 0 );

		foreach ( $objects as $index => $object ) {
			$offsets[ $index + 1 ] = strlen( $pdf_content );
			$pdf_content          .= $object . "\n";
		}

		$xref_offset = strlen( $pdf_content );
		$obj_count   = count( $objects ) + 1;

		$pdf_content .= "xref\n0 {$obj_count}\n";
		$pdf_content .= "0000000000 65535 f \n";

		for ( $i = 1; $i < $obj_count; $i++ ) {
			$pdf_content .= sprintf( "%010d 00000 n \n", $offsets[ $i ] );
		}

		$pdf_content .= "trailer << /Size {$obj_count} /Root 1 0 R >>\n";
		$pdf_content .= "startxref\n{$xref_offset}\n%%EOF";

		return $pdf_content;
	}

	/**
	 * Send the report via email to the configured address.
	 *
	 * @param array<string, mixed> $report Report data array.
	 * @return bool True if the email was sent.
	 */
	public static function send_email( array $report ): bool {
		$settings = get_option( 'enkypt_settings', array() );
		$to       = ! empty( $settings['reports_email'] )
			? $settings['reports_email']
			: get_option( 'admin_email' );
		$to       = sanitize_email( (string) $to );

		if ( ! is_email( $to ) ) {
			return false;
		}

		$subject = sprintf(
			/* translators: 1: site name, 2: date */
			__( '[%1$s] Security Report — %2$s', 'enkypt-security' ),
			get_bloginfo( 'name' ),
			wp_date( 'Y-m-d' )
		);

		$body = self::render_email_html( $report );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			sprintf( 'From: Enkypt Security <%s>', get_option( 'admin_email' ) ),
		);

		$sent = wp_mail( $to, $subject, $body, $headers );

		if ( $sent ) {
			Enkypt_Logger::log(
				'report_emailed',
				/* translators: %s: email address */
				sprintf( __( 'Security report emailed to %s', 'enkypt-security' ), $to ),
				'info'
			);
		}

		return $sent;
	}

	// -------------------------------------------------------------------------
	// Data collectors
	// -------------------------------------------------------------------------

	/**
	 * Collect health score data.
	 *
	 * @return array<string, mixed> Health score summary.
	 */
	private static function collect_health(): array {
		try {
			$health = new Enkypt_Health_Score();
			$result = $health->calculate_score();
			return array(
				'score'  => $result['score'] ?? 0,
				'grade'  => $result['grade'] ?? 'F',
				'checks' => array_map(
					function ( $check ) {
						return array(
							'name'    => $check['name'] ?? '',
							'status'  => $check['status'] ?? 'skipped',
							'message' => $check['message'] ?? '',
						);
					},
					$result['checks'] ?? array()
				),
			);
		} catch ( \Throwable $e ) {
			return array(
				'score'  => 0,
				'grade'  => 'F',
				'checks' => array(),
			);
		}
	}

	/**
	 * Collect malware scan summary.
	 *
	 * @param \wpdb $wpdb WordPress DB object.
	 * @return array<string, mixed> Malware summary.
	 */
	private static function collect_malware( \wpdb $wpdb ): array {
		$table = $wpdb->prefix . ENKYPT_DB_PREFIX . 'scan_results';

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$total_active    = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE status = %s',
				'infected'
			)
		);
		$quarantined     = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE status = %s',
				'quarantined'
			)
		);
			$by_severity = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT threat_severity, COUNT(*) AS cnt FROM ' . $table . ' WHERE status IN (%s, %s) GROUP BY threat_severity',
					'infected',
					'quarantined'
				),
				ARRAY_A
			);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		$severity_map = array();
		foreach ( (array) $by_severity as $row ) {
			$severity_map[ $row['threat_severity'] ] = (int) $row['cnt'];
		}

		return array(
			'total_active' => $total_active,
			'quarantined'  => $quarantined,
			'by_severity'  => $severity_map,
		);
	}

	/**
	 * Collect WAF statistics.
	 *
	 * @param \wpdb $wpdb WordPress DB object.
	 * @return array<string, mixed> WAF summary.
	 */
	private static function collect_waf( \wpdb $wpdb ): array {
		$table = $wpdb->prefix . ENKYPT_DB_PREFIX . 'waf_logs';
		$now   = current_time( 'mysql' );

		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$total_today = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE DATE(created_at) = DATE(%s)',
				$now
			)
		);
		$total_week  = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE created_at >= %s',
				gmdate( 'Y-m-d H:i:s', strtotime( '-7 days' ) )
			)
		);
		$total_month = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $table . ' WHERE created_at >= %s',
				gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) )
			)
		);
			$by_type = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT attack_type, COUNT(*) AS cnt FROM ' . $table . ' WHERE created_at >= %s GROUP BY attack_type ORDER BY cnt DESC LIMIT 5',
					gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) )
				),
				ARRAY_A
			);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		$type_map = array();
		foreach ( (array) $by_type as $row ) {
			$type_map[ $row['attack_type'] ] = (int) $row['cnt'];
		}

		return array(
			'total_today' => $total_today,
			'total_week'  => $total_week,
			'total_month' => $total_month,
			'top_types'   => $type_map,
		);
	}

	/**
	 * Collect vulnerability summary.
	 *
	 * @param \wpdb $wpdb WordPress DB object.
	 * @return array<string, mixed> Vulnerability summary.
	 */
	private static function collect_vulnerabilities( \wpdb $wpdb ): array {
		$table = $wpdb->prefix . ENKYPT_DB_PREFIX . 'vulnerabilities';
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$total_open = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table . ' WHERE status = %s', 'open' ) );
		$critical   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table . ' WHERE status = %s AND severity = %s', 'open', 'critical' ) );
		$high       = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . $table . ' WHERE status = %s AND severity = %s', 'open', 'high' ) );
			$recent = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT plugin_slug, severity, description, fixed_in FROM ' . $table . ' WHERE status = %s ORDER BY severity DESC LIMIT 5',
					'open'
				),
				ARRAY_A
			);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		return array(
			'total_open' => $total_open,
			'critical'   => $critical,
			'high'       => $high,
			'recent'     => is_array( $recent ) ? $recent : array(),
		);
	}

	/**
	 * Collect recent activity log entries.
	 *
	 * @param \wpdb $wpdb WordPress DB object.
	 * @return array<int, array<string, mixed>> Recent log entries.
	 */
	private static function collect_activity( \wpdb $wpdb ): array {
		$table = $wpdb->prefix . ENKYPT_DB_PREFIX . 'logs';
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Plugin table names are static/trusted.
		$rows = $wpdb->get_results(
			'SELECT event_type, ip_address, description, severity, created_at FROM ' . $table . ' ORDER BY created_at DESC LIMIT 20',
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared

		return is_array( $rows ) ? $rows : array();
	}

	// -------------------------------------------------------------------------
	// Email rendering
	// -------------------------------------------------------------------------

	/**
	 * Render an HTML email body for the given report.
	 *
	 * @param array<string, mixed> $report Report data.
	 * @return string HTML email body.
	 */
	private static function render_email_html( array $report ): string {
		$site  = (string) ( $report['site_name'] ?? get_bloginfo( 'name' ) );
		$url   = (string) ( $report['site_url'] ?? get_site_url() );
		$date  = (string) ( $report['generated_at'] ?? '' );
		$score = (int) ( $report['health']['score'] ?? 0 );
		$grade = (string) ( $report['health']['grade'] ?? 'F' );

		$score_color = $score >= 80 ? '#22c55e' : ( $score >= 60 ? '#f59e0b' : '#ef4444' );

		$threats_count = (int) ( $report['malware']['total_active'] ?? 0 );
		$waf_month     = (int) ( $report['waf']['total_month'] ?? 0 );
		$open_vulns    = (int) ( $report['vulnerabilities']['total_open'] ?? 0 );

		ob_start();
		// phpcs:disable Generic.WhiteSpace.DisallowSpaceIndent,Universal.WhiteSpace.PrecisionAlignment
		?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#0f172a;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#0f172a;padding:24px 0;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#1e293b;border-radius:12px;overflow:hidden;">

  <!-- Header -->
  <tr><td style="background:#1d4ed8;padding:24px 32px;">
    <h1 style="margin:0;color:#fff;font-size:20px;"><?php echo esc_html__( 'Enkypt Security Report', 'enkypt-security' ); ?></h1>
    <p style="margin:4px 0 0;color:#bfdbfe;font-size:13px;"><?php echo esc_html( $site ); ?> &bull; <?php echo esc_html( $date ); ?></p>
  </td></tr>

  <!-- Score -->
  <tr><td style="padding:24px 32px;border-bottom:1px solid #334155;">
    <table width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td>
          <p style="margin:0;color:#94a3b8;font-size:12px;text-transform:uppercase;letter-spacing:1px;"><?php echo esc_html__( 'Security Score', 'enkypt-security' ); ?></p>
          <p style="margin:4px 0 0;font-size:40px;font-weight:bold;color:<?php echo esc_attr( $score_color ); ?>;"><?php echo esc_html( (string) $score ); ?>/100</p>
          <p style="margin:4px 0 0;color:#94a3b8;font-size:14px;">Grade: <strong style="color:#fff;"><?php echo esc_html( $grade ); ?></strong></p>
        </td>
        <td align="right">
          <table cellpadding="0" cellspacing="0">
            <tr>
              <td style="padding:8px 16px;background:#0f172a;border-radius:8px;text-align:center;margin:4px;">
                <p style="margin:0;font-size:24px;font-weight:bold;color:<?php echo esc_attr( $threats_count > 0 ? '#ef4444' : '#22c55e' ); ?>;"><?php echo esc_html( (string) $threats_count ); ?></p>
                <p style="margin:2px 0 0;font-size:11px;color:#94a3b8;"><?php echo esc_html__( 'Active Threats', 'enkypt-security' ); ?></p>
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
  </td></tr>

  <!-- Stats row -->
  <tr><td style="padding:16px 32px;border-bottom:1px solid #334155;">
    <table width="100%" cellpadding="0" cellspacing="0">
      <tr>
        <td style="text-align:center;padding:12px;background:#0f172a;border-radius:8px;width:31%;">
          <p style="margin:0;font-size:22px;font-weight:bold;color:#f97316;"><?php echo esc_html( (string) $waf_month ); ?></p>
          <p style="margin:2px 0 0;font-size:11px;color:#94a3b8;"><?php echo esc_html__( 'WAF Blocks (30d)', 'enkypt-security' ); ?></p>
        </td>
        <td style="width:3%;"></td>
        <td style="text-align:center;padding:12px;background:#0f172a;border-radius:8px;width:31%;">
          <p style="margin:0;font-size:22px;font-weight:bold;color:<?php echo esc_attr( $open_vulns > 0 ? '#ef4444' : '#22c55e' ); ?>;"><?php echo esc_html( (string) $open_vulns ); ?></p>
          <p style="margin:2px 0 0;font-size:11px;color:#94a3b8;"><?php echo esc_html__( 'Open Vulnerabilities', 'enkypt-security' ); ?></p>
        </td>
        <td style="width:3%;"></td>
        <td style="text-align:center;padding:12px;background:#0f172a;border-radius:8px;width:31%;">
          <p style="margin:0;font-size:22px;font-weight:bold;color:#22c55e;"><?php echo esc_html( (string) (int) ( $report['malware']['quarantined'] ?? 0 ) ); ?></p>
          <p style="margin:2px 0 0;font-size:11px;color:#94a3b8;"><?php echo esc_html__( 'Quarantined Files', 'enkypt-security' ); ?></p>
        </td>
      </tr>
    </table>
  </td></tr>

  <!-- Footer -->
  <tr><td style="padding:16px 32px;">
    <p style="margin:0;font-size:12px;color:#475569;text-align:center;">
      Generated by <strong style="color:#94a3b8;">Enkypt Security</strong> for <a href="<?php echo esc_url( $url ); ?>" style="color:#60a5fa;"><?php echo esc_html( $url ); ?></a>
    </p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
		<?php
		// phpcs:enable Generic.WhiteSpace.DisallowSpaceIndent,Universal.WhiteSpace.PrecisionAlignment
		return (string) ob_get_clean();
	}

	/**
	 * Build a PDF font/color command based on line style.
	 *
	 * @param string $style Line style.
	 * @return string PDF command sequence.
	 */
	private static function pdf_font_command( string $style ): string {
		switch ( $style ) {
			case 'title':
				return "/F2 17 Tf\n0 0 0 rg\n";
			case 'section':
				return "/F2 12 Tf\n0.12 0.24 0.48 rg\n";
			case 'meta':
				return "/F1 10 Tf\n0.25 0.25 0.25 rg\n";
			case 'detail':
				return "/F1 10 Tf\n0.15 0.15 0.15 rg\n";
			default:
				return "/F1 11 Tf\n0 0 0 rg\n";
		}
	}

	/**
	 * Truncate text safely for PDF output.
	 *
	 * @param string $text Input text.
	 * @param int    $max_length Maximum output length.
	 * @return string Normalized and truncated text.
	 */
	private static function truncate_pdf_text( string $text, int $max_length ): string {
		$normalized = trim( (string) ( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) ?? '' ) );
		if ( strlen( $normalized ) <= $max_length ) {
			return $normalized;
		}

		return substr( $normalized, 0, max( 0, $max_length - 3 ) ) . '...';
	}

	/**
	 * Wrap text into multiple lines for fixed-width PDF layout.
	 *
	 * @param string $text Input text.
	 * @param int    $max_width Approximate characters per line.
	 * @return array<int, string> Wrapped lines.
	 */
	private static function wrap_pdf_text( string $text, int $max_width ): array {
		$text = trim( $text );
		if ( '' === $text ) {
			return array( '' );
		}

		$wrapped = wordwrap( $text, max( 20, $max_width ), "\n", true );
		$lines   = array_map( 'trim', explode( "\n", $wrapped ) );
		$lines   = array_filter(
			$lines,
			static function ( $line ) {
				return '' !== $line;
			}
		);

		return array_values( $lines );
	}

	/**
	 * Normalize status labels for compact report rendering.
	 *
	 * @param string $status Status string.
	 * @return string Normalized label.
	 */
	private static function normalize_status_label( string $status ): string {
		$status = strtoupper( self::truncate_pdf_text( $status, 12 ) );
		$map    = array(
			'PASS'     => 'PASS',
			'WARNING'  => 'WARN',
			'WARN'     => 'WARN',
			'FAIL'     => 'FAIL',
			'CRITICAL' => 'CRIT',
			'INFO'     => 'INFO',
			'SKIPPED'  => 'SKIP',
		);

		return $map[ $status ] ?? $status;
	}

	/**
	 * Escape plain text for a PDF literal string.
	 *
	 * @param string $text Input text.
	 * @return string Escaped text.
	 */
	private static function escape_pdf_text( string $text ): string {
		return str_replace(
			array( '\\', '(', ')' ),
			array( '\\\\', '\(', '\)' ),
			preg_replace( '/\s+/', ' ', $text ) ?? ''
		);
	}
}
