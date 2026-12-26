<?php
/**
 * The mandjie reminder e-mails (board MandjieHerinnering, owner ruling D13, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Kernel\Sast;
use Ink\Notifications\Api as Notifications;
use Ink\Notifications\Template;

defined( 'ABSPATH' ) || exit;

/**
 * Four reminders to a writer who has entries waiting, unpaid, in the mandjie of an open competition:
 *
 *  - **{@see self::KIND_AFTER}** a day after the LAST entry was added;
 *  - **{@see self::KIND_TWO_WEEKS}** two weeks before the competition closes (owner, 2026-12-06);
 *  - **{@see self::KIND_WEEK}** a week before it closes (owner, 2026-12-06);
 *  - **{@see self::KIND_LAST_DAY}** the day before it closes.
 *
 * All go through the Notifications mechanism ({@see Notifications::send()}): four templates whose
 * send toggle stays OFF until staff enable them, so nothing is mailed before the copy is
 * confirmed. The sender is not set here: the site-wide sender address applies through the
 * `wp_mail_from` filters.
 *
 * **Scheduling** is Action Scheduler, as {@see \Ink\Entitlement\LifecycleEmails}: each entry added
 * ({@see Entries::EVENT_RECORDED}) clears and re-schedules both single actions for that writer and
 * edition, so "a day after the last entry" is a rolling date. Each action carries the identity
 * `[ user, edition, kind ]`.
 *
 * **Stopping:** an entry paid or removed ({@see Entries::EVENT_PAID}, {@see Entries::EVENT_REMOVED})
 * clears both actions when nothing is left waiting; and on SEND everything is re-read live
 * ({@see self::due()}): an edition that is no longer open, a basket that is empty, a last entry that is
 * not yet a day old, or a day that is not the day before closing sends nothing. So a stale action
 * can never mail a writer who has paid or emptied the basket.
 *
 * @package Ink\Core
 */
final class BasketReminders {

	/**
	 * Template/event key: a day after the last entry.
	 *
	 * @var string
	 */
	public const KEY_AFTER = 'ink_mandjie_herinnering_email';

	/**
	 * Template/event key: the day before the competition closes.
	 *
	 * @var string
	 */
	public const KEY_LAST_DAY = 'ink_mandjie_laaste_dag_email';

	/**
	 * Template/event key: a week before the competition closes.
	 *
	 * @var string
	 */
	public const KEY_WEEK = 'ink_mandjie_week_voor_email';

	/**
	 * Template/event key: two weeks before the competition closes.
	 *
	 * @var string
	 */
	public const KEY_TWO_WEEKS = 'ink_mandjie_twee_weke_voor_email';

	/**
	 * Kind: a week before closing.
	 *
	 * @var string
	 */
	public const KIND_WEEK = 'week';

	/**
	 * Kind: two weeks before closing.
	 *
	 * @var string
	 */
	public const KIND_TWO_WEEKS = 'twee_weke';

	/**
	 * How many days before closing each "before closing" kind goes.
	 *
	 * @var array<string, int>
	 */
	public const DAYS_BEFORE = array(
		self::KIND_TWO_WEEKS => 14,
		self::KIND_WEEK      => 7,
		self::KIND_LAST_DAY  => 1,
	);

	/**
	 * Kind: a day after the last entry was added.
	 *
	 * @var string
	 */
	public const KIND_AFTER = 'na';

	/**
	 * Kind: the day before closing.
	 *
	 * @var string
	 */
	public const KIND_LAST_DAY = 'laaste';

	/**
	 * The Action Scheduler hook both reminders fire on: `( int $user_id, int $kompetisie_id, string $kind )`.
	 *
	 * @var string
	 */
	public const HOOK_SEND = 'ink_kompetisie_mandjie_herinnering';

	/**
	 * The Action Scheduler group all INK scheduled actions share.
	 *
	 * @var string
	 */
	public const AS_GROUP = 'ink';

	/**
	 * How long after the last entry the first reminder goes, in seconds (a day).
	 *
	 * @var int
	 */
	public const AFTER_SECONDS = 86400;

	/**
	 * How much younger than a day the last entry may be at send time, in seconds: absorbs the
	 * scheduler's lag so the reminder is not skipped by a minute.
	 *
	 * @var int
	 */
	public const AFTER_TOLERANCE = 3600;

	/**
	 * The hour of the day before closing the last-day reminder goes, site-local.
	 *
	 * @var int
	 */
	public const LAST_DAY_HOUR = 8;

	/**
	 * Wire the templates, the entry events and the send callback. Runs on `init`.
	 */
	public function register(): void {
		self::registerTemplates();

		add_action( Entries::EVENT_RECORDED, array( self::class, 'onRecorded' ), 10, 2 );
		add_action( Entries::EVENT_PAID, array( self::class, 'onSettled' ), 10, 2 );
		add_action( Entries::EVENT_REMOVED, array( self::class, 'onSettled' ), 10, 2 );
		add_action( self::HOOK_SEND, array( self::class, 'send' ), 10, 3 );
	}

	/**
	 * Register the two templates. Copy is the board's (MandjieHerinnering); the send toggles are
	 * registered ON by default (owner D72, 2026-12-06; staff can switch them off), and the admin
	 * labels are copy debt.
	 */
	public static function registerTemplates(): void {
		$tokens = array( 'skrywer', 'kompetisie', 'aantal', 'inskrywings', 'woord', 'inskrywings_los', 'hulle', 'hulle_hoof', 'werke', 'sluitdatum', 'skakel' );

		Notifications::registerTemplate(
			new Template(
				self::KEY_AFTER,
				__( 'Jou {woord} wag vir betaling', 'ink-core' ),
				'<p><strong>' . __( 'Jy het {inskrywings} wat nog nie ingedien is nie', 'ink-core' ) . '</strong></p>'
				. '<p>' . __( 'Hallo {skrywer},', 'ink-core' ) . '</p>'
				. '<p>' . __( 'Jy het begin inskryf vir die {kompetisie}, maar jou mandjie is nog nie betaal nie:', 'ink-core' ) . '</p>'
				. '<p>{werke}</p>'
				. '<p>' . __( '{hulle_hoof} sal eers oorweeg word nadat jy betaal het. Die kompetisie sluit op <strong>{sluitdatum}</strong>.', 'ink-core' ) . '</p>'
				. '<p><a href="{skakel}">' . __( 'Gaan na jou mandjie', 'ink-core' ) . '</a></p>'
				. '<p>' . __( 'Jy kry hierdie e-pos omdat jy {inskrywings_los} in jou INK-mandjie het. Dit sal ophou sodra jy betaal of jou mandjie leegmaak.', 'ink-core' ) . '</p>',
				true,
				group: __( 'Kompetisies', 'ink-core' ),
				label: __( 'Herinnering: Inskrywing wag nog in die mandjie', 'ink-core' ),
				tokens: $tokens
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::KEY_LAST_DAY,
				__( 'Laaste dag: betaal vir jou {woord}', 'ink-core' ),
				'<p><strong>' . __( 'Môre sluit die kompetisie', 'ink-core' ) . '</strong></p>'
				. '<p>' . __( 'Hallo {skrywer},', 'ink-core' ) . '</p>'
				. '<p>' . __( 'Jou {inskrywings} is nog nie ingedien nie. Betaal vandag sodat {hulle} vir die kompetisie oorweeg sal word:', 'ink-core' ) . '</p>'
				. '<p>{werke}</p>'
				. '<p>' . __( '{hulle_hoof} tel eers nadat jy betaal het. Die kompetisie sluit op <strong>{sluitdatum}</strong>.', 'ink-core' ) . '</p>'
				. '<p><a href="{skakel}">' . __( 'Gaan na jou mandjie', 'ink-core' ) . '</a></p>'
				. '<p>' . __( 'Jy kry hierdie e-pos omdat jy {inskrywings_los} in jou INK-mandjie het. Dit sal ophou sodra jy betaal of jou mandjie leegmaak.', 'ink-core' ) . '</p>',
				true,
				group: __( 'Kompetisies', 'ink-core' ),
				label: __( 'Herinnering: Inskrywings is nog nie betaal nie', 'ink-core' ),
				tokens: $tokens
			)
		);

		// A week and two weeks before closing (owner, 2026-12-06). Subject, heading and admin name are the owner's (D68);
		// the body is the first reminder's, which already says when the competition closes.
		$earlier = static function ( string $key, string $subject, string $heading, string $label ) use ( $tokens ): Template {
			return new Template(
				$key,
				$subject,
				'<p><strong>' . $heading . '</strong></p>'
				. '<p>' . __( 'Hallo {skrywer},', 'ink-core' ) . '</p>'
				. '<p>' . __( 'Jy het begin inskryf vir die {kompetisie}, maar jou mandjie is nog nie betaal nie:', 'ink-core' ) . '</p>'
				. '<p>{werke}</p>'
				. '<p>' . __( '{hulle_hoof} sal eers oorweeg word nadat jy betaal het. Die kompetisie sluit op <strong>{sluitdatum}</strong>.', 'ink-core' ) . '</p>'
				. '<p><a href="{skakel}">' . __( 'Gaan na jou mandjie', 'ink-core' ) . '</a></p>'
				. '<p>' . __( 'Jy kry hierdie e-pos omdat jy {inskrywings_los} in jou INK-mandjie het. Dit sal ophou sodra jy betaal of jou mandjie leegmaak.', 'ink-core' ) . '</p>',
				true,
				group: __( 'Kompetisies', 'ink-core' ),
				label: $label,
				tokens: $tokens
			);
		};

		Notifications::registerTemplate(
			$earlier(
				self::KEY_TWO_WEEKS,
				__( 'Jou {woord} wag nog vir betaling', 'ink-core' ),
				__( 'Die INK-kompetisie sluit oor twee weke', 'ink-core' ),
				__( 'Herinnering: onbetaalde inskrywings (twee weke voor sluiting)', 'ink-core' )
			)
		);

		Notifications::registerTemplate(
			$earlier(
				self::KEY_WEEK,
				__( 'Jou {woord} wag nog vir betaling', 'ink-core' ),
				__( 'Die INK-kompetisie sluit oor ’n week', 'ink-core' ),
				__( 'Herinnering: onbetaalde inskrywings (’n week voor sluiting)', 'ink-core' )
			)
		);
	}

	/**
	 * The template key of a kind. Pure.
	 *
	 * @param string $kind {@see self::KIND_AFTER} or {@see self::KIND_LAST_DAY}.
	 * @return string
	 */
	public static function keyFor( string $kind ): string {
		return match ( $kind ) {
			self::KIND_LAST_DAY  => self::KEY_LAST_DAY,
			self::KIND_WEEK      => self::KEY_WEEK,
			self::KIND_TWO_WEEKS => self::KEY_TWO_WEEKS,
			default              => self::KEY_AFTER,
		};
	}

	/**
	 * The instant the last-day reminder goes: {@see self::LAST_DAY_HOUR}:00 on the day before the
	 * closing date; null when the closing date is blank or not a date. Pure.
	 *
	 * @param string $closeDay The closing date, `Y-m-d`.
	 * @return \DateTimeImmutable|null
	 */
	public static function lastDayAt( string $closeDay ): ?\DateTimeImmutable {
		return self::beforeClosingAt( $closeDay, 1 );
	}

	/**
	 * The instant a "before closing" reminder goes: {@see self::LAST_DAY_HOUR}:00, the given number of days
	 * before the closing date; null when the closing date is blank or not a date. Pure.
	 *
	 * @param string $closeDay The closing date, `Y-m-d`.
	 * @param int    $days     Days before closing.
	 * @return \DateTimeImmutable|null
	 */
	public static function beforeClosingAt( string $closeDay, int $days ): ?\DateTimeImmutable {
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $closeDay ) ) {
			return null;
		}

		$day = \DateTimeImmutable::createFromFormat( '!Y-m-d', $closeDay, new \DateTimeZone( Sast::TIMEZONE ) );

		return false === $day ? null : $day->modify( '-' . $days . ' day' )->setTime( self::LAST_DAY_HOUR, 0, 0 );
	}

	/**
	 * Whether a reminder is due right now. Pure.
	 *
	 * @param string             $kind     The kind.
	 * @param bool               $open     Whether the edition is open.
	 * @param int                $waiting  How many unpaid entries wait in this edition.
	 * @param string             $newest   When the newest of them was added, site-local `Y-m-d H:i:s`.
	 * @param string             $closeDay The closing date, `Y-m-d`, or ''.
	 * @param \DateTimeImmutable $now      Now.
	 * @return bool
	 */
	public static function due( string $kind, bool $open, int $waiting, string $newest, string $closeDay, \DateTimeImmutable $now ): bool {
		if ( ! $open || $waiting <= 0 ) {
			return false;
		}

		if ( isset( self::DAYS_BEFORE[ $kind ] ) ) {
			$at = self::beforeClosingAt( $closeDay, self::DAYS_BEFORE[ $kind ] );

			return null !== $at && $now->format( 'Y-m-d' ) === $at->format( 'Y-m-d' );
		}

		$added = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $newest, $now->getTimezone() );

		return false !== $added && $now->getTimestamp() - $added->getTimestamp() >= self::AFTER_SECONDS - self::AFTER_TOLERANCE;
	}

	/**
	 * The merge values of a reminder. Pure.
	 *
	 * @param string                     $skrywer The writer's name.
	 * @param Edition                    $edition The edition.
	 * @param list<array<string, mixed>> $rows    The writer's unpaid entries in it.
	 * @param string                     $basket  The mandjie's URL.
	 * @return array<string, int|string>
	 */
	public static function context( string $skrywer, Edition $edition, array $rows, string $basket ): array {
		$titles = array();

		foreach ( $rows as $row ) {
			// The board lists each work with its type: "Wolke oor die Karoo (gedig)". The post type slugs
			// (gedig, storie, artikel) are the Afrikaans words themselves.
			$type     = isset( $row['type'] ) ? (string) $row['type'] : '';
			$titles[] = (string) $row['title'] . ( '' === $type ? '' : ' (' . $type . ')' );
		}

		$close = $edition->field( 'sluitingsdatum' );

		return array(
			'skrywer'         => $skrywer,
			'kompetisie'      => $edition->title,
			'aantal'          => count( $rows ),
			'inskrywings'     => self::countPhrase( count( $rows ) ),
			'woord'           => _n( 'inskrywing', 'inskrywings', count( $rows ), 'ink-core' ),
			'inskrywings_los' => 1 === count( $rows ) ? __( '’n inskrywing', 'ink-core' ) : __( 'inskrywings', 'ink-core' ),
			'hulle'           => 1 === count( $rows ) ? __( 'dit', 'ink-core' ) : __( 'hulle', 'ink-core' ),
			'hulle_hoof'      => 1 === count( $rows ) ? __( 'Dit', 'ink-core' ) : __( 'Hulle', 'ink-core' ),
			'werke'           => implode( '; ', $titles ),
			'sluitdatum'      => '' === $close ? '' : Markup::date( $close ),
			'skakel'          => $basket,
		);
	}

	/**
	 * "1 inskrywing" or "3 inskrywings". Pure.
	 *
	 * @param int $count How many entries.
	 * @return string
	 */
	public static function countPhrase( int $count ): string {
		/* translators: %d: how many entries. */
		return sprintf( _n( '%d inskrywing', '%d inskrywings', $count, 'ink-core' ), $count );
	}

	/**
	 * An entry was added: (re)schedule both reminders for its writer and edition.
	 *
	 * @param mixed $post_id       The entry.
	 * @param mixed $kompetisie_id The edition.
	 */
	public static function onRecorded( mixed $post_id, mixed $kompetisie_id ): void {
		$user_id    = (int) get_post_field( 'post_author', (int) $post_id );
		$kompetisie = (int) $kompetisie_id;

		if ( $user_id <= 0 || $kompetisie <= 0 || ! function_exists( 'as_schedule_single_action' ) || ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}

		self::unschedule( $user_id, $kompetisie );

		$now = Sast::now();

		as_schedule_single_action( $now->getTimestamp() + self::AFTER_SECONDS, self::HOOK_SEND, self::identity( $user_id, $kompetisie, self::KIND_AFTER ), self::AS_GROUP );

		foreach ( Data::editions() as $edition ) {
			if ( $edition->postId !== $kompetisie ) {
				continue;
			}

			foreach ( self::DAYS_BEFORE as $kind => $days ) {
				$at = self::beforeClosingAt( $edition->field( 'sluitingsdatum' ), $days );

				if ( null !== $at && $at > $now ) {
					as_schedule_single_action( $at->getTimestamp(), self::HOOK_SEND, self::identity( $user_id, $kompetisie, $kind ), self::AS_GROUP );
				}
			}
		}
	}

	/**
	 * An entry was paid or removed: when the writer has nothing left waiting in that edition, stop
	 * both reminders. (Sending re-checks anyway.)
	 *
	 * @param mixed $post_id       The entry.
	 * @param mixed $kompetisie_id The edition.
	 */
	public static function onSettled( mixed $post_id, mixed $kompetisie_id ): void {
		$kompetisie = (int) $kompetisie_id;
		$user_id    = (int) get_post_field( 'post_author', (int) $post_id );

		if ( $user_id <= 0 || $kompetisie <= 0 || ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}

		if ( array() === self::waiting( $user_id, $kompetisie, (int) $post_id ) ) {
			self::unschedule( $user_id, $kompetisie );
		}
	}

	/**
	 * Send one reminder, re-read live. Does nothing unless {@see self::due()}.
	 *
	 * @param mixed $user_id       The writer.
	 * @param mixed $kompetisie_id The edition.
	 * @param mixed $kind          The kind.
	 */
	public static function send( mixed $user_id, mixed $kompetisie_id, mixed $kind ): void {
		$user       = get_userdata( (int) $user_id );
		$kompetisie = (int) $kompetisie_id;
		$kind       = is_string( $kind ) && isset( self::DAYS_BEFORE[ $kind ] ) ? $kind : self::KIND_AFTER;

		if ( ! ( $user instanceof \WP_User ) || '' === (string) $user->user_email ) {
			return;
		}

		$editions = Data::editions();
		$edition  = null;

		foreach ( $editions as $candidate ) {
			if ( $candidate->postId === $kompetisie ) {
				$edition = $candidate;
			}
		}

		if ( null === $edition ) {
			return;
		}

		$now  = Sast::now();
		$rows = self::waiting( (int) $user->ID, $kompetisie, 0 );

		$newest = '';

		foreach ( $rows as $row ) {
			$newest = max( $newest, (string) $row['date'] );
		}

		$open = EditionState::Open === Data::stateOf( $edition, $editions, $now );

		if ( ! self::due( $kind, $open, count( $rows ), $newest, self::closeDay( $edition ), $now ) ) {
			return;
		}

		$name = (string) $user->display_name;

		Notifications::send(
			self::keyFor( $kind ),
			(string) $user->user_email,
			self::context( '' !== $name ? $name : (string) $user->user_login, $edition, $rows, Basket::url() )
		);
	}

	/**
	 * The writer's unpaid entries in one edition, newest first.
	 *
	 * @param int $user_id    The writer.
	 * @param int $kompetisie The edition.
	 * @param int $except     An entry to leave out (the one just paid or removed); 0 for none.
	 * @return list<array<string, mixed>>
	 */
	private static function waiting( int $user_id, int $kompetisie, int $except ): array {
		return array_values(
			array_filter(
				Entries::unpaidFor( $user_id ),
				static fn ( array $row ): bool => (int) $row['kompetisie'] === $kompetisie && (int) $row['id'] !== $except
			)
		);
	}

	/**
	 * An edition's closing date as `Y-m-d`, or ''.
	 *
	 * @param Edition $edition The edition.
	 * @return string
	 */
	private static function closeDay( Edition $edition ): string {
		$day = $edition->field( 'sluitingsdatum' );

		return 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ? $day : '';
	}

	/**
	 * Clear both scheduled reminders of a writer in an edition.
	 *
	 * @param int $user_id    The writer.
	 * @param int $kompetisie The edition.
	 */
	private static function unschedule( int $user_id, int $kompetisie ): void {
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}

		foreach ( array( self::KIND_AFTER, self::KIND_TWO_WEEKS, self::KIND_WEEK, self::KIND_LAST_DAY ) as $kind ) {
			as_unschedule_all_actions( self::HOOK_SEND, self::identity( $user_id, $kompetisie, $kind ), self::AS_GROUP );
		}
	}

	/**
	 * The scheduled action's args, also its match key. Pure.
	 *
	 * @param int    $user_id    The writer.
	 * @param int    $kompetisie The edition.
	 * @param string $kind       The kind.
	 * @return array{0:int,1:int,2:string}
	 */
	public static function identity( int $user_id, int $kompetisie, string $kind ): array {
		return array( $user_id, $kompetisie, $kind );
	}
}
