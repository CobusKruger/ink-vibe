<?php
/**
 * Once-off creation of the three lidmaatskap products at cutover.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * Gives each lidmaatskap plan its WooCommerce product (owner, 2026-12-26).
 *
 * Production's Memberships plans are not linked to any product, so a fresh site has
 * nothing to sell. For each fixed term this finds the plan of that length
 * ({@see MembershipPlans::planFor()}), and where the plan has no live product it
 * creates one, links it to the plan and sets the plan to grant access on purchase.
 * Which product sells which term is then read off the plan
 * ({@see MembershipPlans}); no setting or map exists.
 *
 * The amounts in {@see STARTING_PRICES} are the cutover starting prices (owner,
 * 2026-12-26: R70, R400, R700). They are used ONLY when a product is created here.
 * After that WooCommerce owns the price: a redakteur edits it on the product, and
 * a re-run never touches a product that is already linked, so it never resets a
 * price. Nothing else in `ink-core` reads these amounts.
 *
 * Idempotent; WP-CLI only (`wp ink provision-lidmaatskap`, the `lidmaatskap-produkte`
 * step of `migrate-all`). A term with no plan of that length is a problem to resolve
 * in WooCommerce, never papered over by creating a plan.
 *
 * @package Ink\Core
 */
class PlanProvisioning {

	/**
	 * The WP-CLI command name (`wp ink provision-lidmaatskap`).
	 *
	 * @var string
	 */
	public const CLI_COMMAND = 'ink provision-lidmaatskap';

	/**
	 * The starting price of each term's product, in rand, keyed by term months.
	 *
	 * @var array<int, string>
	 */
	public const STARTING_PRICES = array(
		1  => '70',
		6  => '400',
		12 => '700',
	);

	/**
	 * Register the WP-CLI trigger — ONLY under WP-CLI (never a web request).
	 */
	public function register(): void {
		if ( ! ( defined( 'WP_CLI' ) && constant( 'WP_CLI' ) ) ) {
			return;
		}

		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		\WP_CLI::add_command(
			self::CLI_COMMAND,
			function (): void {
				$summary = $this->run();

				foreach ( $summary['problems'] as $problem ) {
					\WP_CLI::warning( $problem );
				}

				if ( array() !== $summary['problems'] ) {
					\WP_CLI::error( 'Lidmaatskapprodukte nie voltooi nie — herstel die planne in WooCommerce en hardloop weer.' );
				}

				\WP_CLI::success( self::summaryLine( $summary['created'], $summary['linked'] ) );
			}
		);
	}

	/**
	 * The one-line result `migrate-all` shows and judges. Pure.
	 *
	 * @param int $created Products created now.
	 * @param int $linked  Plans that already had a live product.
	 */
	public static function summaryLine( int $created, int $linked ): string {
		return sprintf( 'Lidmaatskapprodukte: %d geskep, %d reeds gekoppel.', $created, $linked );
	}

	/**
	 * Give every term's plan a product. Idempotent.
	 *
	 * @return array{created:int, linked:int, problems:list<string>}
	 */
	public function run(): array {
		$plans    = $this->plans();
		$created  = 0;
		$linked   = 0;
		$problems = array();

		foreach ( MembershipPlans::terms() as $term ) {
			$plan = $plans->planFor( $term );

			if ( null === $plan ) {
				$problems[] = sprintf( 'Geen lidmaatskapplan met %s toegang gevind nie.', $term->label() );
				continue;
			}

			if ( null !== $plans->linkedProductId( $plan ) ) {
				++$linked;
				continue;
			}

			$product_id = $this->createProduct( 'INK-lidmaatskap: ' . $term->label(), self::STARTING_PRICES[ $term->months() ] );

			if ( $product_id <= 0 ) {
				$problems[] = sprintf( 'Kon nie die %s-produk skep nie.', $term->label() );
				continue;
			}

			$this->linkToPlan( $plan, $product_id );
			++$created;
		}

		return array(
			'created'  => $created,
			'linked'   => $linked,
			'problems' => $problems,
		);
	}

	/**
	 * The plan registry. A seam so the orchestration is unit-testable without WooCommerce.
	 */
	protected function plans(): MembershipPlans {
		return new MembershipPlans();
	}

	/**
	 * Create a published, virtual, sold-individually product that the shop never lists.
	 *
	 * The lidmaatskap page is the only place it is sold, so it stays out of the catalogue.
	 *
	 * @param string $name  The product name.
	 * @param string $price The regular price in rand.
	 * @return int The new product id, or 0 when WooCommerce is absent or the save failed.
	 */
	protected function createProduct( string $name, string $price ): int {
		if ( ! class_exists( '\WC_Product_Simple' ) ) {
			return 0;
		}

		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->set_regular_price( $price );

		return (int) $product->save();
	}

	/**
	 * Make the product the plan's only grant and let a purchase grant access.
	 *
	 * Replaces the plan's product list (it held no live product), not merging, so a stale
	 * id left from the old site cannot stay behind.
	 *
	 * @param object $plan       The Memberships plan.
	 * @param int    $product_id The new product.
	 */
	protected function linkToPlan( object $plan, int $product_id ): void {
		if ( method_exists( $plan, 'set_product_ids' ) ) {
			$plan->set_product_ids( array( $product_id ) );
		}

		if ( method_exists( $plan, 'set_access_method' ) ) {
			$plan->set_access_method( 'purchase' );
		}
	}
}
