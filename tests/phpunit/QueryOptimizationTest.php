<?php
/**
 * Regression tests for Week 14 query optimizations.
 */

declare( strict_types=1 );

namespace Enkypt\Tests\PHPUnit; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Project namespace prefix.

use Enkypt\Modules\Enkypt_WAF;
use Enkypt\Utils\Enkypt_Logger;

final class QueryOptimizationTest extends Enkypt_Test_Case {
	public function test_logger_get_logs_returns_total_and_rows_without_filters(): void {
		Enkypt_Logger::log( 'event_a', 'Description A', 'info' );
		Enkypt_Logger::log( 'event_b', 'Description B', 'warning' );

		$result = Enkypt_Logger::get_logs(
			array(
				'limit'  => 50,
				'offset' => 0,
			)
		);

		$this->assertSame( 2, $result['total'] );
		$this->assertCount( 2, $result['logs'] );
	}

	public function test_waf_stats_uses_aggregate_counts_row_and_type_breakdown(): void {
		global $wpdb;

		$wpdb->query_overrides['get_row']['SUM(CASE WHEN created_at >='] = array(
			'total_today' => 3,
			'total_week'  => 11,
			'total_month' => 24,
		);

		$wpdb->query_overrides['get_results']['GROUP BY attack_type'] = array(
			array(
				'attack_type' => 'xss',
				'count'       => 7,
			),
			array(
				'attack_type' => 'sql_injection',
				'count'       => 5,
			),
		);

		update_option(
			'enkypt_settings',
			array(
				'waf_mode'    => 'block',
				'waf_enabled' => true,
			)
		);

		$stats = Enkypt_WAF::get_stats();

		$this->assertSame( 3, $stats['total_today'] );
		$this->assertSame( 11, $stats['total_week'] );
		$this->assertSame( 24, $stats['total_month'] );
		$this->assertSame( 7, $stats['by_type']['xss'] );
		$this->assertSame( 'block', $stats['mode'] );
		$this->assertTrue( $stats['enabled'] );
	}
}
