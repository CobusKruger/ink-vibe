<?php
/**
 * Title: Meld aan
 * Slug: ink-foundation/auth-login
 * Categories: ink-foundation
 * Description: Enkelkolom-aanmeldskerm wat WordPress se eie aanmeldmeganisme gebruik (geen herbou van outentisering nie). Sluit ’n grasieus-degraderende sosiale-aanmeldnaat (R6, Storie 3.5) in wat slegs verskyn as ’n gekeurde sosiale-aanmeld-inprop aktief is.
 *
 * Presentation only (three-layer separation). The social-login section is a SEAM:
 * it renders the vetted plugin's buttons via the ink-core render action ONLY when
 * the plugin is available, and emits nothing otherwise — the e-mail auth path
 * always works. No OAuth / provider logic lives in this theme file. All copy is
 * Afrikaans, human-authored in ui-copy-translations.md (never AI-translated).
 *
 * The form POSTs to WordPress's OWN login endpoint (`wp-login.php`, no `action`
 * query arg — core's default `login` handler) — auth is USED, never
 * reimplemented, the same commitment as `auth-register.php` /
 * `auth-forgot-password.php`. Epic 19 auth-fidelity pass: this used to be the
 * core `wp:loginout` block (`displayLoginAsForm`), which renders WordPress's
 * own raw, unstyled `wp_login_form()` markup with no hook for the theme's own
 * classes — replaced with the same hand-authored `ink-auth-*` markup shape the
 * other two auth patterns already use, so all three are stylable/consistent
 * and the "Wagwoord vergeet?" link can sit inline with the password label
 * (the design's layout) instead of the block's own fixed-below-form
 * position.
 *
 * "Teken in" -> "Meld aan" (INK design worklist section 2, 2026-12: the visible
 * label is "Meld aan" everywhere; "Teken in" is retired from visitor-facing text).
 * Sourced from the {@see \Ink\I18n\Terms} registry (`teken_in`) via
 * `ink_foundation_term()` rather than inlined, since the same label now also
 * appears in the header, auth-register.php, auth-forgot-password.php, skryf.php
 * and lidmaatskap-hernu.php — single-source, so it cannot drift apart again. The
 * login lives at `/meld-aan`; the `meld_aan` notice query-arg ({@see
 * \Ink\Accounts\AuthRedirects}) keeps its name. The address stays `/meld-aan`.
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"className":"ink-card ink-card--lg ink-auth-card","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-24"}},"layout":{"type":"constrained"}} -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<!-- wp:heading {"level":1,"className":"ink-heading-h2-block"} -->
		<?php
		// Board MeldAanBevestigOngeldig: a dead confirmation link re-titles the card ("Skakel ongeldig") and
		// shows the request-a-new-link form instead of the sign-in form.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice key.
		$ink_meld_aan          = isset( $_GET['meld_aan'] ) && is_scalar( $_GET['meld_aan'] ) ? sanitize_key( wp_unslash( (string) $_GET['meld_aan'] ) ) : '';
		$ink_meld_aan_ongeldig = 'bevestig-ongeldig' === $ink_meld_aan;
		?>
		<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo $ink_meld_aan_ongeldig ? esc_html__( 'Skakel ongeldig', 'ink-foundation' ) : esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"fontSize":"sm","textColor":"muted-text"} -->
		<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo $ink_meld_aan_ongeldig ? esc_html__( 'Ons kon nie jou e-posadres bevestig nie.', 'ink-foundation' ) : esc_html__( 'Meld aan by jou profiel met jou e-pos en wagwoord.', 'ink-foundation' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:html -->
		<?php
		// Renders WordPress's OWN login handler in-theme (Afrikaans, single-column) — auth is used, not rebuilt.
		// A failed attempt is caught by Ink\Accounts\AuthRedirects::loginFailed() (fired
		// on WordPress core's own `wp_login_failed` action) and lands back HERE with a
		// `?meld_aan=fout` marker + the attempted username, rather than on WordPress
		// core's raw, unbranded `wp-login.php` error screen.
		$ink_meld_aan_gebruikersnaam = isset( $_GET['gebruikersnaam'] ) && is_scalar( $_GET['gebruikersnaam'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['gebruikersnaam'] ) ) : '';
		// `wag` / `afgekeur`: a login blocked by Ink\Accounts\Approval (manual approval on); same copy as Approval's WP_Error.
		$ink_meld_aan_boodskappe = array(
			'fout'              => __( 'Dit het ongelukkig nie gewerk nie. Maak asseblief seker dat die gebruikersnaam of e-posadres wat jy gebruik het wel korrek is. Onthou ook dat jou wagwoord presies dieselfde ingetik moet word, insluitend die gebruik van hoof- en kleinletters.', 'ink-foundation' ),
			'wag'               => __( 'Jou profiel wag vir goedkeuring. Ons kyk binnekort daarna.', 'ink-foundation' ),
			'afgekeur'          => __( 'Jou profiel is ongelukkig afgekeur.', 'ink-foundation' ),
			'uit'               => __( 'Jy is uitgeteken.', 'ink-foundation' ),
			'nuut'              => __( 'Jou wagwoord is verander. Meld nou aan.', 'ink-foundation' ),
			// E-mail verification (owner ruling D1, 2026-12-05; Ink\Accounts\EmailVerification):
			// the link worked / was dead, a correct login before verifying, and a resend.
			'bevestig'          => __( 'Jou e-posadres is bevestig. Jy kan nou aanmeld.', 'ink-foundation' ),
			'bevestig-ongeldig' => __( 'Hierdie skakel werk nie. Dit is ongeldig of het verval. Vra ’n nuwe een hieronder.', 'ink-foundation' ),
			'onbevestig'        => __( 'Jy het nog nie jou e-posadres bevestig nie. Klik die skakel in die e-pos wat ons jou gestuur het.', 'ink-foundation' ),
			'herstuur'          => __( 'Ons het ’n nuwe skakel gestuur. Dit is geldig vir 48 uur.', 'ink-foundation' ),
		);
		if ( isset( $ink_meld_aan_boodskappe[ $ink_meld_aan ] ) ) :
			$ink_meld_aan_ok  = in_array( $ink_meld_aan, array( 'uit', 'nuut', 'bevestig', 'herstuur' ), true );
			$ink_meld_aan_tag = $ink_meld_aan_ok ? 'ink-notice--ok' : ( 'onbevestig' === $ink_meld_aan ? 'ink-notice--waarskuwing' : 'ink-notice--fout' );
			?>
			<p data-audit-id="auth-notice" class="ink-notice <?php echo esc_attr( $ink_meld_aan_tag ); ?>" role="<?php echo $ink_meld_aan_ok ? 'status' : 'alert'; ?>"><?php echo esc_html( $ink_meld_aan_boodskappe[ $ink_meld_aan ] ); ?></p>
			<?php if ( 'onbevestig' === $ink_meld_aan ) : ?>
				<?php
				// Board MeldAanOnbevestig: a correct login got us here, so the username is known; the outline
				// "Stuur die e-pos weer" button sits above the form and posts the resend (admin-post.php).
				?>
				<form data-audit-id="auth-resend-form" class="ink-auth-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="ink_herstuur_bevestiging" />
					<input type="hidden" name="log" value="<?php echo esc_attr( $ink_meld_aan_gebruikersnaam ); ?>" />
					<button data-audit-id="auth-resend" type="submit" class="ink-btn ink-btn--outline ink-btn--block"><?php echo esc_html__( 'Stuur die e-pos weer', 'ink-foundation' ); ?></button>
				</form>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $ink_meld_aan_ongeldig ) : ?>
			<?php
			// The field is named `log`: the resend handler takes a username or an e-mail address there.
			?>
			<form data-audit-id="auth-resend-form" class="ink-auth-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="ink_herstuur_bevestiging" />
				<p class="ink-form-field">
					<label class="ink-label" for="ink_herstuur_log"><?php echo esc_html__( 'E-posadres', 'ink-foundation' ); ?></label>
					<input type="email" class="ink-field" name="log" id="ink_herstuur_log" aria-describedby="ink_herstuur_log-wenk" autocapitalize="off" autocorrect="off" autocomplete="email" required="required" />
					<span class="ink-hint" id="ink_herstuur_log-wenk"><?php echo esc_html__( 'Gebruik die e-posadres waarmee jy geregistreer het.', 'ink-foundation' ); ?></span>
				</p>
				<p data-audit-id="auth-submit-wrap" class="ink-auth-submit">
					<button data-audit-id="auth-resend" type="submit" class="ink-btn ink-btn--primary ink-btn--block"><?php echo esc_html__( 'Stuur nuwe skakel', 'ink-foundation' ); ?></button>
				</p>
			</form>
			<p data-audit-id="auth-switch" class="ink-auth-switch has-muted-text-color has-text-color has-sm-font-size"><?php echo esc_html__( 'Reeds bevestig?', 'ink-foundation' ); ?> <a data-audit-id="auth-switch-link" href="<?php echo esc_url( home_url( '/meld-aan/' ) ); ?>"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></a></p>
		<?php else : ?>
		<form data-audit-id="auth-form" name="loginform" class="ink-auth-form" action="<?php echo esc_url( site_url( 'wp-login.php', 'login_post' ) ); ?>" method="post">
			<p data-audit-id="auth-email-field" class="ink-form-field">
				<label data-audit-id="auth-email-label" class="ink-label" for="user_login"><?php echo esc_html__( 'Gebruikersnaam of e-posadres', 'ink-foundation' ); ?></label>
				<input data-audit-id="auth-email-input" type="text" class="ink-field" name="log" id="user_login" value="<?php echo esc_attr( $ink_meld_aan_gebruikersnaam ); ?>" autocapitalize="off" autocorrect="off" autocomplete="username" required="required" />
			</p>
			<p data-audit-id="auth-password-field" class="ink-form-field">
				<span data-audit-id="auth-password-row" class="ink-form-field__row">
					<label data-audit-id="auth-password-label" class="ink-label" for="user_pass"><?php echo esc_html__( 'Wagwoord', 'ink-foundation' ); ?></label>
					<a data-audit-id="auth-forgot-link" class="ink-link has-xs-font-size" href="<?php echo esc_url( home_url( '/herstel-wagwoord/' ) ); ?>"><?php echo esc_html__( 'Wagwoord vergeet?', 'ink-foundation' ); ?></a>
				</span>
				<input data-audit-id="auth-password-input" type="password" class="ink-field" name="pwd" id="user_pass" autocomplete="current-password" required="required" />
			</p>
			<p data-audit-id="auth-remember" class="ink-auth-remember">
				<label>
					<input data-audit-id="auth-remember-checkbox" class="ink-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" />
					<?php echo esc_html__( 'Onthou my', 'ink-foundation' ); ?>
				</label>
			</p>
			<?php
			// `terug` is the Afrikaans way-back address (D52); `redirect_to` is still read from old links.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a display value of a GET page; nothing is changed.
			$ink_terug_ruw = isset( $_GET['terug'] ) ? $_GET['terug'] : ( $_GET['redirect_to'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- sanitised by esc_url_raw() below.
			$ink_terug     = is_scalar( $ink_terug_ruw ) && '' !== (string) $ink_terug_ruw ? esc_url_raw( wp_unslash( (string) $ink_terug_ruw ) ) : home_url( '/' );
			?>
			<input type="hidden" name="redirect_to" value="<?php echo esc_url( $ink_terug ); ?>" />
			<p data-audit-id="auth-submit-wrap" class="ink-auth-submit">
				<button data-audit-id="auth-submit" type="submit" name="wp-submit" class="ink-btn ink-btn--primary ink-btn--block"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></button>
			</p>
		</form>
		<?php endif; ?>
		<!-- /wp:html -->
<?php if ( ! $ink_meld_aan_ongeldig && function_exists( 'ink_foundation_social_login_available' ) && ink_foundation_social_login_available() ) : ?>
		<!-- wp:html -->
		<div data-audit-id="auth-divider" class="ink-divider ink-divider--label"><span data-audit-id="auth-divider-text" class="ink-divider__label">
			<?php
			// Social divider line (human-authored Afrikaans).
			echo esc_html__( 'Of gebruik eerder', 'ink-foundation' );
			?>
		</span></div>
		<!-- /wp:html -->

		<!-- wp:html -->
		<div data-audit-id="auth-oauth" class="ink-social-login-buttons"><?php ink_foundation_social_login_buttons(); ?></div>
		<!-- /wp:html -->

		<!-- wp:paragraph {"fontSize":"sm","textColor":"muted-text"} -->
		<p data-audit-id="auth-oauth-consent" class="has-muted-text-color has-text-color has-sm-font-size">
			<?php
			// POPIA social-login consent note (human-authored Afrikaans).
			$ink_privacy_url = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
			if ( '' === $ink_privacy_url ) {
				$ink_privacy_url = home_url( '/privaatheidsbeleid' );
			}
			echo esc_html__( 'As jy ’n sosiale media-profiel gebruik, sien INK jou basiese besonderhede.', 'ink-foundation' );
			printf(
				' <a href="%1$s">%2$s</a>',
				esc_url( $ink_privacy_url ),
				esc_html__( 'Privaatheidsbeleid', 'ink-foundation' )
			);
			?>
		</p>
		<!-- /wp:paragraph -->
<?php endif; ?>

<?php if ( ! $ink_meld_aan_ongeldig ) : ?>
		<!-- wp:paragraph {"className":"ink-auth-switch","fontSize":"sm","textColor":"muted-text"} -->
		<p data-audit-id="auth-switch" class="ink-auth-switch has-muted-text-color has-text-color has-sm-font-size">Nog nie &#8217;n profiel nie? <a data-audit-id="auth-switch-link" href="/registreer">Registreer</a></p>
		<!-- /wp:paragraph -->
<?php endif; ?>
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
