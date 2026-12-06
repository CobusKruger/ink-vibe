<?php
/**
 * Title: Herstel wagwoord
 * Slug: ink-foundation/auth-forgot-password
 * Categories: ink-foundation
 * Description: Enkelkolom-skerm vir wagwoord-herstel wat WordPress se eie verlore-wagwoord-meganisme gebruik (geen herbou van outentisering nie).
 *
 * Presentation only (three-layer separation). The form POSTs to WordPress's own
 * lost-password endpoint (`wp-login.php?action=lostpassword` → `retrieve_password`)
 * — auth is USED, never reimplemented; the `lostpassword_form` action is fired so
 * core/plugins inject their own fields. The reset e-mail itself is Afrikaansed in
 * ink-core (Story 3.1 `retrieve_password_title` / `_message` filters). All copy is
 * Afrikaans, curated in docs/ui-copy-translations.md (label + the field hint).
 *
 * Epic 19 auth-fidelity pass: a successful submission is kept on this page via
 * the hidden `redirect_to` field (WordPress core's own `case 'lostpassword'`
 * handling in `wp-login.php` honours it directly, no hook needed) instead of
 * falling through to core's raw `wp-login.php?checkemail=confirm` screen. A
 * FAILED submission (unknown e-pos/gebruikersnaam) IS caught by a hook —
 * {@see \Ink\Accounts\AuthRedirects::lostPasswordFailed()}, fired on core's own
 * `lost_password` action — since core has no redirect to honour on that path,
 * only a raw in-place re-render.
 *
 * The "back to sign-in" link reads `teken_in` from the {@see \Ink\I18n\Terms}
 * registry (Epic 19 fourth-pass fidelity fix, 2026-09-05) — "Meld aan" retired
 * sitewide per direct product-owner instruction.
 *
 * Worklist section 6 (2026-12): the page is "Herstel wagwoord" at /herstel-wagwoord/ and
 * carries every state of the flow on the same centred card: the form, "gestuur",
 * "onbekend" (no profile has that username/e-mail: owner ruling D6, 2026-12-05, to match
 * Registreer), "ongeldig" (a dead reset
 * link) and `?stap=nuut` (set a new password, posted to {@see \Ink\Accounts\AuthRedirects}).
 * The result button is primary and reads "Meld aan".
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"className":"ink-card ink-card--lg ink-auth-card","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-24"}},"layout":{"type":"constrained"}} -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<!-- wp:heading {"level":1,"className":"ink-heading-h2-block"} -->
		<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo ( isset( $_GET['stap'] ) && 'nuut' === $_GET['stap'] ) ? esc_html__( 'Kies ’n nuwe wagwoord', 'ink-foundation' ) : esc_html__( 'Herstel wagwoord', 'ink-foundation' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"fontSize":"sm","textColor":"muted-text"} -->
		<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo ( isset( $_GET['stap'] ) && 'nuut' === $_GET['stap'] ) ? esc_html__( 'Kies ’n nuwe wagwoord vir jou INK-profiel.', 'ink-foundation' ) : esc_html__( 'Voer jou e-pos in en ons stuur ’n skakel om jou wagwoord te herstel.', 'ink-foundation' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:html -->
		<?php
		$ink_wagwoord_status = isset( $_GET['wagwoord'] ) && is_scalar( $_GET['wagwoord'] ) ? sanitize_key( wp_unslash( (string) $_GET['wagwoord'] ) ) : '';
		$ink_wagwoord_stap   = isset( $_GET['stap'] ) && is_scalar( $_GET['stap'] ) ? sanitize_key( wp_unslash( (string) $_GET['stap'] ) ) : '';
		$ink_wagwoord_fout   = isset( $_GET['fout'] ) && is_scalar( $_GET['fout'] ) ? sanitize_key( wp_unslash( (string) $_GET['fout'] ) ) : '';
		// New-password step (board WagwoordNuut). Errors go in the field's own hint, as on
		// Registreer: empty / too weak under the new password (ink-core PasswordPolicy copy,
		// rulings D22 / D27), a mismatch under the confirmation. The as-you-type check is
		// assets/js/wagwoord-reel.js (ruling D28).
		$ink_wagwoord_pw     = ink_foundation_password_messages();
		$ink_wagwoord_fouten = array(
			'leeg'    => $ink_wagwoord_pw['leeg'],
			'verskil' => __( 'Die twee wagwoorde stem nie ooreen nie.', 'ink-foundation' ),
			'swak'    => $ink_wagwoord_pw['swak'],
		);
		$ink_wagwoord_hint1  = __( 'Minstens 10 karakters, met ’n mengsel van letters en syfers.', 'ink-foundation' );
		$ink_wagwoord_hint2  = __( 'Tik dieselfde wagwoord weer in.', 'ink-foundation' );
		$ink_wagwoord_err1   = 'nuut' === $ink_wagwoord_stap && in_array( $ink_wagwoord_fout, array( 'leeg', 'swak' ), true ) ? $ink_wagwoord_fouten[ $ink_wagwoord_fout ] : '';
		$ink_wagwoord_err2   = 'nuut' === $ink_wagwoord_stap && 'verskil' === $ink_wagwoord_fout ? $ink_wagwoord_fouten['verskil'] : '';

		if ( 'gestuur' === $ink_wagwoord_status ) :
			?>
			<p data-audit-id="auth-notice" class="ink-notice ink-notice--ok" role="status"><?php echo esc_html__( 'As daar ’n profiel met daardie besonderhede bestaan, is ’n herstelskakel op pad per e-pos.', 'ink-foundation' ); ?></p>
			<a data-audit-id="auth-secondary-btn" class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( home_url( '/teken-in' ) ); ?>"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></a>
		<?php elseif ( 'nuut' === $ink_wagwoord_stap ) : ?>
			<form data-audit-id="auth-form" name="resetpassform" class="ink-auth-form" action="<?php echo esc_url( site_url( 'wp-login.php?action=resetpass', 'login_post' ) ); ?>" method="post" novalidate="novalidate">
				<p data-audit-id="auth-email-field" class="ink-form-field">
					<label data-audit-id="auth-email-label" class="ink-label" for="pass1"><?php echo esc_html__( 'Nuwe wagwoord', 'ink-foundation' ); ?></label>
					<input data-audit-id="auth-email-input" type="password" class="ink-field" name="pass1" id="pass1" autocomplete="new-password" aria-describedby="pass1-wenk" required="required" data-ink-wagwoord-reel="1"<?php echo '' !== $ink_wagwoord_err1 ? ' aria-invalid="true"' : ''; ?> />
					<span class="ink-hint<?php echo '' !== $ink_wagwoord_err1 ? ' ink-hint--fout' : ''; ?>" id="pass1-wenk" aria-live="polite" data-wenk="<?php echo esc_attr( $ink_wagwoord_hint1 ); ?>" data-fout-swak="<?php echo esc_attr( $ink_wagwoord_fouten['swak'] ); ?>"><?php echo esc_html( '' !== $ink_wagwoord_err1 ? $ink_wagwoord_err1 : $ink_wagwoord_hint1 ); ?></span>
				</p>
				<p data-audit-id="auth-password-field" class="ink-form-field">
					<label data-audit-id="auth-password-label" class="ink-label" for="pass2"><?php echo esc_html__( 'Bevestig wagwoord', 'ink-foundation' ); ?></label>
					<input data-audit-id="auth-password-input" type="password" class="ink-field" name="pass2" id="pass2" autocomplete="new-password" aria-describedby="pass2-wenk" required="required"<?php echo '' !== $ink_wagwoord_err2 ? ' aria-invalid="true"' : ''; ?> />
					<span class="ink-hint<?php echo '' !== $ink_wagwoord_err2 ? ' ink-hint--fout' : ''; ?>" id="pass2-wenk"><?php echo esc_html( '' !== $ink_wagwoord_err2 ? $ink_wagwoord_err2 : $ink_wagwoord_hint2 ); ?></span>
				</p>
				<p data-audit-id="auth-submit-wrap" class="ink-auth-submit">
					<button data-audit-id="auth-submit" type="submit" name="wp-submit" class="ink-btn ink-btn--primary ink-btn--block"><?php echo esc_html__( 'Stoor wagwoord', 'ink-foundation' ); ?></button>
				</p>
			</form>
		<?php else : ?>
			<?php // Renders WordPress's OWN lost-password handler in-theme (Afrikaans, single-column) — auth is used, not rebuilt. ?>
			<?php if ( 'fout' === $ink_wagwoord_status ) : ?>
				<p data-audit-id="auth-notice" class="ink-notice ink-notice--fout" role="alert"><?php echo esc_html__( 'Ons kon nie jou versoek verwerk nie. Gaan jou e-pos of gebruikersnaam na.', 'ink-foundation' ); ?></p>
			<?php elseif ( 'onbekend' === $ink_wagwoord_status ) : ?>
				<?php // Owner ruling D6 (2026-12-05): say so when no profile matches (board WagwoordHerstelFout). ?>
				<p data-audit-id="auth-notice" class="ink-notice ink-notice--fout" role="alert"><?php echo esc_html__( 'Ons kon nie ’n profiel met daardie besonderhede vind nie. Gaan jou e-pos of gebruikersnaam na.', 'ink-foundation' ); ?></p>
			<?php elseif ( 'ongeldig' === $ink_wagwoord_status ) : ?>
				<p data-audit-id="auth-notice" class="ink-notice ink-notice--fout" role="alert"><?php echo esc_html__( 'Hierdie herstelskakel is ongeldig of het verval. Vra gerus ’n nuwe een.', 'ink-foundation' ); ?></p>
			<?php endif; ?>
			<form data-audit-id="auth-form" name="lostpasswordform" class="ink-auth-form" action="<?php echo esc_url( site_url( 'wp-login.php?action=lostpassword', 'login_post' ) ); ?>" method="post">
				<p data-audit-id="auth-email-field" class="ink-form-field">
					<label data-audit-id="auth-email-label" class="ink-label" for="user_login"><?php echo esc_html__( 'Gebruikersnaam of e-posadres', 'ink-foundation' ); ?></label>
					<input data-audit-id="auth-email-input" type="text" class="ink-field" name="user_login" id="user_login" autocapitalize="off" autocorrect="off" autocomplete="username" aria-describedby="user_login-wenk" required="required" />
					<span data-audit-id="auth-field-hint" class="ink-hint" id="user_login-wenk"><?php echo esc_html__( 'Vul die e-pos of gebruikersnaam in wat aan jou profiel gekoppel is.', 'ink-foundation' ); ?></span>
				</p>
				<?php do_action( 'lostpassword_form' ); ?>
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( home_url( '/herstel-wagwoord/?wagwoord=gestuur' ) ); ?>" />
				<p data-audit-id="auth-submit-wrap" class="ink-auth-submit">
					<button data-audit-id="auth-submit" type="submit" name="wp-submit" class="ink-btn ink-btn--primary ink-btn--block"><?php echo esc_html__( 'Herstel wagwoord', 'ink-foundation' ); ?></button>
				</p>
			</form>
			<p data-audit-id="auth-switch" class="ink-auth-switch has-muted-text-color has-text-color has-sm-font-size">Onthou jy jou wagwoord? <a data-audit-id="auth-switch-link" href="/teken-in"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></a></p>
		<?php endif; ?>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
