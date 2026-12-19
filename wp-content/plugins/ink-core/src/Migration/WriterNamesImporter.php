<?php
/**
 * Once-off: the old by-line table becomes each writer's "other names" on the account.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Migration;

use Ink\Challenges\WriterNames;
use Ink\Kernel\MigrationData;

defined( 'ABSPATH' ) || exit;

/**
 * Reads `writer-accounts.csv` (`name,user_login`) once, at the cutover, and records each by-line as one of
 * the account's other names ({@see WriterNames}). Idempotent. After go-live the names are edited on the
 * site, on the writer's user screen; this file is never read again by the live site.
 *
 * @package Ink\Core
 */
final class WriterNamesImporter {

	/**
	 * The WP-CLI command name — the `writer-names` step of `migrate-all`.
	 *
	 * @var string
	 */
	public const CLI_COMMAND = 'ink import-writer-names';

	/**
	 * Register the WP-CLI command — only under WP-CLI.
	 */
	public function register(): void {
		if ( ! ( defined( 'WP_CLI' ) && constant( 'WP_CLI' ) ) || ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		\WP_CLI::add_command(
			self::CLI_COMMAND,
			function (): void {
				$done = $this->run();
				\WP_CLI::success( sprintf( 'Skrywersname: %d bygevoeg, %d reeds bekend, %d rekeninge nie gevind nie.', $done['added'], $done['known'], $done['missing'] ) );
			}
		);
	}

	/**
	 * Add every by-line to its account.
	 *
	 * @return array{added:int, known:int, missing:int}
	 * @throws \RuntimeException When the file cannot be read.
	 */
	public function run(): array {
		$done = array(
			'added'   => 0,
			'known'   => 0,
			'missing' => 0,
		);

		foreach ( $this->rows() as $row ) {
			$account = get_user_by( 'login', (string) ( $row['user_login'] ?? '' ) );

			if ( false === $account ) {
				++$done['missing'];
				continue;
			}

			WriterNames::add( (int) $account->ID, (string) ( $row['name'] ?? '' ) ) ? ++$done['added'] : ++$done['known'];
		}

		return $done;
	}

	/**
	 * The rows of `writer-accounts.csv`, header-keyed. Overridable seam.
	 *
	 * @return list<array<string, string>>
	 * @throws \RuntimeException When the file is missing.
	 */
	protected function rows(): array {
		$path = MigrationData::path( 'writer-accounts.csv' );

		if ( ! is_readable( $path ) ) {
			throw new \RuntimeException( sprintf( 'writer-accounts.csv kan nie gelees word nie (%s).', $path ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI message.
		}

		$lines = file( $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
		$rows  = array();
		$head  = null;

		foreach ( false === $lines ? array() : $lines as $line ) {
			$cells = str_getcsv( ltrim( $line, "\xEF\xBB\xBF" ), ',', '"', '\\' );

			if ( null === $head ) {
				$head = array_map( 'trim', $cells );
				continue;
			}

			$row = array();

			foreach ( $head as $i => $key ) {
				$row[ $key ] = trim( (string) ( $cells[ $i ] ?? '' ) );
			}

			$rows[] = $row;
		}

		return $rows;
	}
}
