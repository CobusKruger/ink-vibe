<?php
/**
 * My Profiel identity-strip edit-profile modal — My Profiel rebuild (§5.1).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Social;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the `ink/profiel-redigeer` block: the real inline "Wysig profiel"
 * modal (name / tagline / bio + a read-only avatar), matching Lovable's
 * `Profile.tsx` interaction shape — hidden by default, opened via a trigger,
 * an inline overlay/dialog (never a page navigation) — with a REAL persistence
 * layer behind it ({@see ProfileController}'s `ink/v1/profiel` route), unlike
 * Lovable's demo-only modal.
 *
 * NOT YET embedded in `my-profiel.php`'s live template (that is the later
 * identity-strip build step) — this is a self-contained, independently
 * reviewable/testable component, following the exact same precedent as
 * {@see FollowingList} (`ink/volg-lys`, registered + tested before its own
 * consumer existed). Registered as a real dynamic block now so it renders
 * correctly (and is fully covered by tests) the moment the identity-strip step
 * places `<!-- wp:ink/profiel-redigeer /-->` on the page.
 *
 * TRIGGER CONTRACT for the identity-strip step (see `profiel-edit.js`):
 * - Any element anywhere on the page carrying `data-ink-profiel-redigeer-trigger`
 *   opens this modal on click (e.g. the "Wysig profiel" button).
 * - After a successful save, the client updates any element carrying
 *   `data-ink-profiel-veld="naam"` / `="leuse"` / `="bio"` in place (textContent)
 *   with the newly-saved value — the identity strip's own name/tagline/bio
 *   markup should carry these attributes to get the live, no-reload update;
 *   their absence is safely a no-op (this modal does not require them to exist).
 *
 * AVATAR SCOPE (deliberately read-only here): this codebase has NO existing
 * avatar-assignment mechanism to reuse (every avatar read is Gravatar via
 * `get_avatar()`/`get_avatar_url()`) — unlike {@see CoverImage}, which is a
 * single-purpose banner image nothing else on the site reads. Building a
 * `pre_get_avatar_data` override would change avatar resolution SITE-WIDE
 * (comments, admin, notifications, every card that calls `get_avatar()`), plus
 * raise fresh questions (fallback behaviour, size variants, cache invalidation,
 * moderation of writer-uploaded images) that belong to their own reviewed pass,
 * not a name/tagline/bio persistence change. The modal shows the current
 * Gravatar-resolved avatar for visual completeness (matching Lovable's shape)
 * with no edit control — name/tagline/bio ship fully real and working; avatar
 * upload is an explicit, separate follow-up.
 *
 * @package Ink\Core
 */
final class ProfileEditor {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/profiel-redigeer';

	/**
	 * Register the server-rendered block.
	 *
	 * Invoked from {@see Module::register()}, which the Kernel already dispatches
	 * on `init` — so `registerBlock()` is called DIRECTLY here rather than nesting
	 * a second `add_action( 'init', … )` from within the running `init` hook.
	 */
	public function register(): void {
		self::registerBlock();
	}

	/**
	 * Register the `ink/profiel-redigeer` dynamic block.
	 */
	public static function registerBlock(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			self::BLOCK,
			array(
				'render_callback' => array( self::class, 'render' ),
			)
		);
	}

	/**
	 * Block render callback (the logged-in viewer's own profile only).
	 *
	 * @return string
	 */
	public static function render(): string {
		if ( ! is_user_logged_in() ) {
			return '';
		}

		$user_id = get_current_user_id();

		$profile = array(
			'name'    => (string) get_the_author_meta( 'display_name', $user_id ),
			// Same bio source SkrywerProfiel/FollowingList already read.
			'bio'     => ProfileBio::for( $user_id ),
			'tagline' => class_exists( Tagline::class ) ? Tagline::get( $user_id ) : '',
			'cover'   => class_exists( CoverImage::class ) ? CoverImage::urlFor( $user_id, 'medium_large' ) : '',
			'avatar'  => function_exists( 'get_avatar' ) ? (string) get_avatar( $user_id, 64, '', '', array( 'class' => 'ink-avatar ink-avatar--64' ) ) : '',
		);

		return self::toHtml( $profile );
	}

	/**
	 * Build the modal HTML. Pure — escaping only. Hidden by default
	 * (`is-hidden` + `aria-hidden="true"`); `profiel-edit.js` toggles both when
	 * a `[data-ink-profiel-redigeer-trigger]` is clicked anywhere on the page.
	 *
	 * @param array{name:string, bio:string, tagline:string, avatar:string, cover?:string} $profile The current user's editable fields.
	 * @return string
	 */
	public static function toHtml( array $profile ): string {
		$name    = isset( $profile['name'] ) ? (string) $profile['name'] : '';
		$bio     = isset( $profile['bio'] ) ? (string) $profile['bio'] : '';
		$tagline = isset( $profile['tagline'] ) ? (string) $profile['tagline'] : '';
		$avatar  = isset( $profile['avatar'] ) ? (string) $profile['avatar'] : '';
		$cover   = isset( $profile['cover'] ) ? (string) $profile['cover'] : '';

		$html = '<div class="ink-profiel-redigeer is-hidden" id="ink-profiel-redigeer" data-ink-profiel-redigeer-modal data-audit-id="profiel-edit-overlay" aria-hidden="true">'
			. '<div class="ink-profiel-redigeer__agtergrond" data-ink-profiel-redigeer-sluit data-audit-id="profiel-edit-backdrop"></div>'
			. '<div class="ink-card ink-profiel-redigeer__venster" data-audit-id="profiel-edit-card" role="dialog" aria-modal="true" aria-labelledby="ink-profiel-redigeer-titel">'
			// "Wysig profiel" is the already-ratified button copy
			// (`ui-copy-translations.md` "My Profiel-bladsy" > "Identiteitsstrook")
			// reused verbatim as the modal's own heading — not new copy.
			. '<h2 id="ink-profiel-redigeer-titel" class="ink-heading-h3 ink-profiel-redigeer__titel" data-audit-id="profiel-edit-title">' . esc_html__( 'Wysig profiel', 'ink-core' ) . '</h2>';

		// Foto en omslag (board "My profiel · Foto en omslag"): two `ink-foto-veld` rows
		// that open the ONE shared crop dialog (`image-crop.js`, wired by `profiel-foto.js`).
		// The "ink-profiel-redigeer__avatar" class marks the row that shows the current picture.
		$html .= '<div class="ink-profiel-redigeer__fotos" data-audit-id="profiel-edit-avatar-row">'
			. self::fotoVeld( 'foto', 'rond', __( 'Profielfoto', 'ink-core' ), __( 'JPG, PNG of WebP. Jy kan dit sny.', 'ink-core' ), $avatar, '' )
			. self::fotoVeld( 'omslag', 'breed', __( 'Omslagfoto', 'ink-core' ), __( 'Wys bo-aan jou openbare bladsy. Verhouding 3:1.', 'ink-core' ), '', $cover )
			. '</div>';

		$html .= '<form class="ink-profiel-redigeer__vorm" data-ink-profiel-redigeer-vorm data-audit-id="profiel-edit-form">'
			. '<p class="ink-profiel-redigeer__veld" data-audit-id="profiel-edit-field">'
				. '<label class="ink-label ink-label--caps" for="ink-profiel-redigeer-naam" data-audit-id="profiel-edit-label">' . esc_html__( 'Naam', 'ink-core' ) . '</label>'
				. '<input type="text" class="ink-field" id="ink-profiel-redigeer-naam" data-audit-id="profiel-edit-input" name="display_name" value="' . esc_attr( $name ) . '" /></p>'
			. '<p class="ink-profiel-redigeer__veld">'
				// Copy-debt: "tagline" is a brand-new field with no ratified
				// Afrikaans label yet — flagged per the standard
				// afrikaans-copy-debt-process (see docs/afrikaans-translation-sheet.md
				// PROFIEL-REDIGEER-LEUSE-LABEL / docs/afrikaans-copy-worklist.md).
				. '<label class="ink-label ink-label--caps" for="ink-profiel-redigeer-leuse">' . esc_html__( 'Leuse', 'ink-core' ) . '</label>'
				. '<input type="text" class="ink-field" id="ink-profiel-redigeer-leuse" name="tagline" maxlength="' . esc_attr( (string) Tagline::MAX_LENGTH ) . '" value="' . esc_attr( $tagline ) . '" /></p>'
			. '<p class="ink-profiel-redigeer__veld">'
				// "Oor my" — the already-ratified Oorsig-tab card heading for this
				// exact bio content, reused verbatim as the field label.
				. '<label class="ink-label ink-label--caps" for="ink-profiel-redigeer-bio">' . esc_html__( 'Oor my', 'ink-core' ) . '</label>'
				. '<textarea class="ink-field ink-field--textarea" id="ink-profiel-redigeer-bio" data-audit-id="profiel-edit-textarea" name="bio" rows="5">' . esc_textarea( $bio ) . '</textarea></p>'
			. '<div class="ink-profiel-redigeer__aksies" data-audit-id="profiel-edit-actions">'
				// Copy-debt: Save/Cancel have no ratified Afrikaans yet either —
				// flagged the same way (PROFIEL-REDIGEER-KANSELLEER / -STOOR).
				. '<button type="button" class="ink-btn ink-btn--subtle ink-profiel-redigeer__kanselleer" data-ink-profiel-redigeer-sluit data-audit-id="profiel-edit-cancel-btn">' . esc_html__( 'Kanselleer', 'ink-core' ) . '</button>'
				. '<button type="submit" class="ink-btn ink-btn--primary ink-profiel-redigeer__stoor" data-audit-id="profiel-edit-save-btn">' . esc_html__( 'Stoor', 'ink-core' ) . '</button>'
			. '</div>'
			. '<p class="ink-profiel-redigeer__status" role="status" data-ink-profiel-redigeer-status></p>'
			. '</form>';

		$html .= '</div></div>';

		return $html;
	}

	/**
	 * One `ink-foto-veld` row: preview, label + hint, "Verander" button (opens the shared ImageCrop dialog).
	 *
	 * @param string $slot   'foto' or 'omslag' (read by profiel-foto.js).
	 * @param string $kind   'rond' or 'breed' (the crop frame).
	 * @param string $label  Row label.
	 * @param string $hint   Row hint.
	 * @param string $avatar Avatar <img> html for the round row ('' = none).
	 * @param string $cover  Cover url for the wide row ('' = none).
	 */
	private static function fotoVeld( string $slot, string $kind, string $label, string $hint, string $avatar, string $cover ): string {
		$class = 'ink-foto-veld' . ( 'foto' === $slot && '' !== $avatar ? ' ink-profiel-redigeer__avatar' : '' );
		$style = '' !== $cover ? ' style="background-image:url(' . esc_url( $cover ) . ')"' : '';
		$inner = '' !== $avatar ? (string) preg_replace( '/<img/', '<img data-audit-id="profiel-edit-avatar"', $avatar, 1 ) : '';

		return '<div class="' . $class . '" data-ink-foto-veld="' . esc_attr( $slot ) . '">'
			. '<div class="ink-foto-veld__voorskou ink-foto-veld__voorskou--' . esc_attr( $kind ) . '" data-ink-foto-voorskou' . $style . '>' . $inner . '</div>'
			. '<div class="ink-foto-veld__tekst"><p class="ink-foto-veld__etiket">' . esc_html( $label ) . '</p><p class="ink-foto-veld__wenk">' . esc_html( $hint ) . '</p></div>'
			. '<div class="ink-foto-veld__aksies"><button type="button" class="ink-btn ink-btn--sm ink-btn--outline" data-ink-foto-verander>' . esc_html__( 'Verander', 'ink-core' ) . '</button>'
			. '<input type="file" class="screen-reader-text" accept="image/jpeg,image/png,image/gif,image/webp" data-ink-foto-invoer tabindex="-1" aria-hidden="true" /></div>'
			. '</div>';
	}
}
