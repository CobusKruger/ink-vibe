<?php
/**
 * Title: Registreer
 * Slug: ink-foundation/auth-register
 * Categories: ink-foundation
 * Description: Enkelkolom-registrasieskerm wat WordPress se eie registrasiemeganisme gebruik (geen herbou van outentisering nie). Sluit 'n grasieus-degraderende sosiale-aanmeldnaat (R6, Storie 3.5) in wat slegs verskyn as 'n gekeurde sosiale-aanmeld-inprop aktief is.
 *
 * Presentation only (three-layer separation). The form POSTs to WordPress's own
 * registration endpoint (`wp-login.php?action=register` → `register_new_user`) —
 * auth is USED, never reimplemented; the `register_form` action is fired so WP
 * core and plugins inject their own fields. The social-login section is a SEAM:
 * it renders the vetted plugin's buttons via the ink-core render action ONLY when
 * the plugin is available, and emits nothing otherwise. A socially- OR e-mail-
 * registered account lands at Brons / gratis lid through the SAME user_register
 * path (Story 3.1) — no OAuth / defaults logic lives in this theme file.
 * All copy is Afrikaans, curated in docs/ui-copy-translations.md (labels + the
 * username/e-pos field hints).
 *
 * Owner ruling D1 (2026-12-05): the person chooses a password here (board Registreer) and
 * must confirm the e-mail before signing in ({@see \Ink\Accounts\EmailVerification});
 * `voltooi` shows the board RegistreerVoltooi copy.
 *
 * Epic 19 auth-fidelity pass: both the FAILURE and SUCCESS outcomes of a POST
 * to `wp-login.php?action=register` are caught by
 * {@see \Ink\Accounts\AuthRedirects::registerSubmission()} (fired at priority 1
 * on `login_form_register`, pre-empting BuddyPress's own registration screen
 * handler, live whenever the `members` component is scoped on) and redirected
 * back HERE with a `?registreer=fout`/`voltooi` marker, rather than landing on
 * BuddyPress's separate, un-translated signup screen or WordPress core's raw
 * `wp-login.php?checkemail=registered`.
 *
 * Both "sign in" links read `teken_in` from the {@see \Ink\I18n\Terms} registry
 * (single-sourced; the visible label is "Meld aan" since design worklist
 * section 2, 2026-12).
 *
 * Layout: two blocks side by side — the form card and the "Jou gratis profiel"
 * aside, each 28rem (see auth.css `.ink-reg`). Stacks below ~900px.
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"className":"ink-reg","lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->
	<div class="wp-block-group ink-reg">
	<!-- wp:group {"className":"ink-card ink-card--lg ink-auth-card","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-24"}},"layout":{"type":"constrained"}} -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status key.
		$ink_registreer_status = isset( $_GET['registreer'] ) && is_scalar( $_GET['registreer'] ) ? sanitize_key( wp_unslash( (string) $_GET['registreer'] ) ) : '';
		?>
		<!-- wp:heading {"level":1,"className":"ink-heading-h2-block"} -->
		<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo 'voltooi' === $ink_registreer_status ? esc_html__( 'Kyk in jou e-pos', 'ink-foundation' ) : 'Skep jou profiel'; ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"fontSize":"sm","textColor":"muted-text"} -->
		<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo 'voltooi' === $ink_registreer_status ? esc_html__( 'Ons het ’n skakel gestuur na jou e-posadres.', 'ink-foundation' ) : 'Registreer om gratis te lees, te reageer en skrywers te volg.'; ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:html -->
		<?php
		if ( 'voltooi' === $ink_registreer_status ) :
			?>
			<p data-audit-id="auth-notice" class="ink-notice ink-notice--ok" role="status"><?php echo esc_html__( 'Klik die skakel binne 48 uur om jou profiel te bevestig. Daarna kan jy aanmeld.', 'ink-foundation' ); ?></p>
			<p data-audit-id="auth-hint" class="ink-hint" style="margin:0"><?php echo esc_html__( 'Nie ontvang nie? Kyk in jou gemorspos. Jy kan op die aanmeldbladsy ook ’n nuwe skakel vra.', 'ink-foundation' ); ?></p>
			<a data-audit-id="auth-secondary-btn" class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( home_url( '/teken-in' ) ); ?>"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></a>
		<?php else : ?>
			<?php // Renders WordPress's OWN registration handler in-theme (Afrikaans, single-column) — auth is used, not rebuilt. ?>
			<?php
			// Per-field errors (board RegistreerFout): codes come from AuthRedirects::registrationFieldErrors()
			// on submit (the no-JS path), and the same messages are shown as the visitor types by
			// assets/js/registreer-beskikbaar.js (read from the hint's data-* attributes below).
			// An e-mail already in use is flagged too (owner's choice, 2026-12). Error copy: owner
			// ruling D5 (2026-12-05); the password hint and "te swak" error: board Registreer/RegistreerFout.
			// The password is never put back in the field, and the e-mail is not kept (ruling D7:
			// it would have to travel in the URL). Password copy is ink-core PasswordPolicy's
			// (rulings D22 / D27: the same everywhere); the as-you-type password check is
			// assets/js/wagwoord-reel.js (ruling D28), reading the hint's data-* attributes.
			$ink_reg_pass_msgs = ink_foundation_password_messages();
			$ink_reg_messages  = array(
				'gebruiker-gebruik'  => __( 'Hierdie gebruikersnaam is reeds in gebruik.', 'ink-foundation' ),
				'gebruiker-ongeldig' => __( 'Die gebruikersnaam is ongeldig.', 'ink-foundation' ),
				'gebruiker-leeg'     => __( 'Spesifiseer asseblief ’n gebruikersnaam.', 'ink-foundation' ),
				'epos-gebruik'       => __( 'Hierdie e-posadres is reeds in gebruik.', 'ink-foundation' ),
				'epos-ongeldig'      => __( 'Die e-posadres is ongeldig.', 'ink-foundation' ),
				'epos-leeg'          => __( 'Vul asseblief jou e-posadres in. Ons stuur ’n skakel daarheen om jou profiel te bevestig.', 'ink-foundation' ),
				'wagwoord-swak'      => $ink_reg_pass_msgs['swak'],
				'wagwoord-leeg'      => $ink_reg_pass_msgs['leeg'],
			);
			$ink_reg_user_hint = __( 'Elke gebruikersnaam kan net een keer gebruik word, en ander lede sal dit sien.', 'ink-foundation' );
			$ink_reg_mail_hint = __( 'Ons gebruik hierdie adres om jou profiel te bevestig. ’n E-pos kan net aan een profiel gekoppel word.', 'ink-foundation' );
			$ink_reg_pass_hint = __( 'Minstens 10 karakters, met ’n mengsel van letters en syfers. Kies iets wat jy nie elders gebruik nie.', 'ink-foundation' );
			$ink_reg_raw      = isset( $_GET['velde'] ) && is_scalar( $_GET['velde'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['velde'] ) ) : '';
			$ink_reg_codes    = 'fout' === $ink_registreer_status ? array_values( array_intersect( array_keys( $ink_reg_messages ), explode( ',', $ink_reg_raw ) ) ) : array();
			$ink_reg_user_err = '';
			$ink_reg_mail_err = '';
			$ink_reg_pass_err = '';
			foreach ( $ink_reg_codes as $ink_reg_code ) {
				if ( 0 === strpos( $ink_reg_code, 'gebruiker-' ) && '' === $ink_reg_user_err ) {
					$ink_reg_user_err = $ink_reg_messages[ $ink_reg_code ];
				} elseif ( 0 === strpos( $ink_reg_code, 'epos-' ) && '' === $ink_reg_mail_err ) {
					$ink_reg_mail_err = $ink_reg_messages[ $ink_reg_code ];
				} elseif ( 0 === strpos( $ink_reg_code, 'wagwoord-' ) && '' === $ink_reg_pass_err ) {
					$ink_reg_pass_err = $ink_reg_messages[ $ink_reg_code ];
				}
			}
			$ink_reg_user_val = isset( $_GET['gebruiker'] ) && is_scalar( $_GET['gebruiker'] ) ? sanitize_user( wp_unslash( (string) $_GET['gebruiker'] ) ) : '';
			?>
			<?php if ( 'fout' === $ink_registreer_status && array() === $ink_reg_codes ) : ?>
				<p data-audit-id="auth-notice" class="ink-notice ink-notice--fout" role="alert"><?php echo esc_html__( 'Registrasie het misluk. Gaan jou besonderhede na en probeer weer.', 'ink-foundation' ); ?></p>
			<?php endif; ?>
			<form data-audit-id="auth-form" name="registerform" class="ink-auth-form" action="<?php echo esc_url( site_url( 'wp-login.php?action=register', 'login_post' ) ); ?>" method="post" novalidate="novalidate">
				<p data-audit-id="auth-username-field" class="ink-form-field">
					<label data-audit-id="auth-username-label" class="ink-label" for="user_login"><?php echo esc_html__( 'Gebruikersnaam', 'ink-foundation' ); ?></label>
					<input data-audit-id="auth-username-input" type="text" class="ink-field" name="user_login" id="user_login" autocapitalize="off" autocorrect="off" autocomplete="username" aria-describedby="user_login-wenk" required="required"<?php echo '' !== $ink_reg_user_err ? ' aria-invalid="true"' : ''; ?> value="<?php echo esc_attr( $ink_reg_user_val ); ?>" />
					<span data-audit-id="auth-field-hint" class="ink-hint<?php echo '' !== $ink_reg_user_err ? ' ink-hint--fout' : ''; ?>" id="user_login-wenk" aria-live="polite" data-wenk="<?php echo esc_attr( $ink_reg_user_hint ); ?>" data-fout-gebruik="<?php echo esc_attr( $ink_reg_messages['gebruiker-gebruik'] ); ?>" data-fout-ongeldig="<?php echo esc_attr( $ink_reg_messages['gebruiker-ongeldig'] ); ?>"><?php echo esc_html( '' !== $ink_reg_user_err ? $ink_reg_user_err : $ink_reg_user_hint ); ?></span>
				</p>
				<p data-audit-id="auth-email-field" class="ink-form-field">
					<label data-audit-id="auth-email-label" class="ink-label" for="user_email"><?php echo esc_html__( 'E-pos', 'ink-foundation' ); ?></label>
					<input data-audit-id="auth-email-input" type="email" class="ink-field" name="user_email" id="user_email" autocomplete="email" aria-describedby="user_email-wenk" required="required"<?php echo '' !== $ink_reg_mail_err ? ' aria-invalid="true"' : ''; ?> />
					<span class="ink-hint<?php echo '' !== $ink_reg_mail_err ? ' ink-hint--fout' : ''; ?>" id="user_email-wenk" aria-live="polite" data-wenk="<?php echo esc_attr( $ink_reg_mail_hint ); ?>" data-fout-gebruik="<?php echo esc_attr( $ink_reg_messages['epos-gebruik'] ); ?>" data-fout-ongeldig="<?php echo esc_attr( $ink_reg_messages['epos-ongeldig'] ); ?>"><?php echo esc_html( '' !== $ink_reg_mail_err ? $ink_reg_mail_err : $ink_reg_mail_hint ); ?></span>
				</p>
				<p data-audit-id="auth-password-field" class="ink-form-field">
					<label data-audit-id="auth-password-label" class="ink-label" for="user_pass"><?php echo esc_html__( 'Wagwoord', 'ink-foundation' ); ?></label>
					<input data-audit-id="auth-password-input" type="password" class="ink-field" name="user_pass" id="user_pass" autocomplete="new-password" aria-describedby="user_pass-wenk" required="required" data-ink-wagwoord-reel="1"<?php echo '' !== $ink_reg_pass_err ? ' aria-invalid="true"' : ''; ?> />
					<span class="ink-hint<?php echo '' !== $ink_reg_pass_err ? ' ink-hint--fout' : ''; ?>" id="user_pass-wenk" aria-live="polite" data-wenk="<?php echo esc_attr( $ink_reg_pass_hint ); ?>" data-fout-swak="<?php echo esc_attr( $ink_reg_messages['wagwoord-swak'] ); ?>"><?php echo esc_html( '' !== $ink_reg_pass_err ? $ink_reg_pass_err : $ink_reg_pass_hint ); ?></span>
				</p>
				<?php do_action( 'register_form' ); ?>
				<p data-audit-id="auth-submit-wrap" class="ink-auth-submit">
					<button data-audit-id="auth-submit" type="submit" name="wp-submit" class="ink-btn ink-btn--primary ink-btn--block"><?php echo esc_html__( 'Registreer', 'ink-foundation' ); ?></button>
				</p>
			</form>
		<?php endif; ?>
		<!-- /wp:html -->
<?php if ( 'voltooi' !== $ink_registreer_status && function_exists( 'ink_foundation_social_login_available' ) && ink_foundation_social_login_available() ) : ?>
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

<?php if ( 'voltooi' !== $ink_registreer_status ) : ?>
		<!-- wp:paragraph {"className":"ink-auth-switch","fontSize":"sm","textColor":"muted-text"} -->
		<p data-audit-id="auth-switch" class="ink-auth-switch has-muted-text-color has-text-color has-sm-font-size">Reeds &#8217;n profiel?<a data-audit-id="auth-switch-link" href="/teken-in"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></a></p>
		<!-- /wp:paragraph -->
<?php endif; ?>
	</div>
	<!-- /wp:group -->

	<!-- wp:html -->
<?php if ( 'voltooi' !== $ink_registreer_status ) : ?>
	<aside data-audit-id="reg-voordele" class="ink-card ink-reg__voordele">
		<h2 class="ink-heading-h3">Jou gratis profiel</h2>
		<p class="has-muted-text-color has-sm-font-size">Dit kos niks om aan te sluit. Jy kry:</p>
		<ul class="ink-lys-vink">
			<li><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg><span>&#8217;n Persoonlike leeslys</span></li>
			<li><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg><span>Toegang tot al die skryfwerk, die biblioteek en die opleidingsmateriaal</span></li>
			<li><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg><span>Ondersteuning van Afrikaanse letterkunde</span></li>
		</ul>
		<p class="has-muted-text-color has-sm-font-size">Wil jy ook jou eie werk plaas? Jy kan enige tyd later lid word.</p>
	</aside>
<?php endif; ?>
	<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
