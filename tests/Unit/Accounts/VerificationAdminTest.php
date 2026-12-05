<?php
/**
 * Unit tests for the wp-admin Users column + view of unverified accounts (owner ruling D25).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Accounts\EmailVerification;
use Ink\Accounts\VerificationAdmin;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->alias( static fn ( string $v ): string => strtolower( $v ) );
	Functions\when( 'number_format_i18n' )->alias( static fn ( $n ): string => (string) $n );
	Functions\when( 'admin_url' )->alias( static fn ( string $p = '' ): string => 'https://ink.test/wp-admin/' . $p );
	Functions\when( 'add_query_arg' )->alias( static fn ( string $k, string $v, string $url ): string => $url . '?' . $k . '=' . $v );
	\WP_User_Query::$ink_test_total = 0;
} );

afterEach( function (): void {
	unset( $_GET[ VerificationAdmin::VIEW_ARG ], $GLOBALS['pagenow'] );
	Monkey\tearDown();
} );

test( 'register wires the column, the view and the query filter', function (): void {
	( new VerificationAdmin() )->register();

	expect( has_filter( 'manage_users_columns', array( VerificationAdmin::class, 'addColumn' ) ) )->toBe( 10 )
		->and( has_filter( 'manage_users_custom_column', array( VerificationAdmin::class, 'renderColumn' ) ) )->toBe( 10 )
		->and( has_filter( 'views_users', array( VerificationAdmin::class, 'addView' ) ) )->toBe( 10 )
		->and( has_action( 'pre_get_users', array( VerificationAdmin::class, 'filterQuery' ) ) )->toBe( 10 );
} );

test( 'the column is "E-pos bevestig"', function (): void {
	expect( VerificationAdmin::addColumn( array( 'name' => 'Naam' ) ) )
		->toBe( array( 'name' => 'Naam', VerificationAdmin::COLUMN => 'E-pos bevestig' ) );
} );

test( 'the column says Nee for an unverified account and Ja otherwise', function (): void {
	Functions\when( 'get_user_meta' )->alias( static fn ( int $id ): string => 7 === $id ? '1' : '' );

	expect( VerificationAdmin::renderColumn( '', VerificationAdmin::COLUMN, 7 ) )->toBe( 'Nee' )
		->and( VerificationAdmin::renderColumn( '', VerificationAdmin::COLUMN, 8 ) )->toBe( 'Ja' )
		->and( VerificationAdmin::renderColumn( 'x', 'other', 7 ) )->toBe( 'x' );
} );

test( 'the view links to the unverified list with its count', function (): void {
	\WP_User_Query::$ink_test_total = 3;

	$views = VerificationAdmin::addView( array( 'all' => '<a href="users.php" class="current" aria-current="page">Alle</a>' ) );

	expect( $views[ VerificationAdmin::COLUMN ] )->toContain( 'users.php?ink_epos=onbevestig' )
		->toContain( '(3)' )
		->not->toContain( 'current' )
		->and( $views['all'] )->toContain( 'class="current"' );
} );

test( 'the chosen view is current and All is not', function (): void {
	$_GET[ VerificationAdmin::VIEW_ARG ] = VerificationAdmin::VIEW_VALUE;

	$views = VerificationAdmin::addView( array( 'all' => '<a href="users.php" class="current" aria-current="page">Alle</a>' ) );

	expect( $views[ VerificationAdmin::COLUMN ] )->toContain( 'class="current" aria-current="page"' )
		->and( $views['all'] )->toBe( '<a href="users.php">Alle</a>' );
} );

test( 'filterQuery narrows the Users list only when the view is chosen on users.php', function (): void {
	Functions\when( 'is_admin' )->justReturn( true );
	$GLOBALS['pagenow'] = 'users.php';

	$query = new \WP_User_Query();
	VerificationAdmin::filterQuery( $query );
	expect( $query->get( 'meta_query' ) )->toBeNull();

	$_GET[ VerificationAdmin::VIEW_ARG ] = VerificationAdmin::VIEW_VALUE;
	VerificationAdmin::filterQuery( $query );
	expect( $query->get( 'meta_query' ) )->toBe(
		array(
			array(
				'key'     => EmailVerification::META_UNVERIFIED,
				'compare' => 'EXISTS',
			),
		)
	);

	$GLOBALS['pagenow'] = 'admin-ajax.php';
	$other              = new \WP_User_Query();
	VerificationAdmin::filterQuery( $other );
	expect( $other->get( 'meta_query' ) )->toBeNull();
} );

test( 'metaQuery keeps an existing meta query', function (): void {
	$existing = array( array( 'key' => 'x' ) );

	expect( VerificationAdmin::metaQuery( $existing ) )->toBe(
		array(
			'relation' => 'AND',
			$existing,
			array(
				'key'     => EmailVerification::META_UNVERIFIED,
				'compare' => 'EXISTS',
			),
		)
	);
} );
