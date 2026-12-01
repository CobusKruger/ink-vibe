<?php
/**
 * Notices module bootstrap.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Notices;

use Ink\Kernel\Module as ModuleContract;

defined( 'ABSPATH' ) || exit;

/**
 * Notices module: general notices (worklist 2026-12, section 4). The `kennisgewing` post type lives
 * with the other post types ({@see \Ink\Content\PostTypes}); this module is the read-model
 * ({@see Notices}), the Tuis banner ({@see Banner}), the notice page ({@see NoticePage}) and the
 * results-announcement hook ({@see ResultsNotice}).
 *
 * @package Ink\Core
 */
final class Module implements ModuleContract {

	/**
	 * Register this module's blocks and hooks.
	 */
	public function register(): void {
		( new Banner() )->register();
		( new NoticePage() )->register();
		( new ResultsNotice() )->register();
	}
}
