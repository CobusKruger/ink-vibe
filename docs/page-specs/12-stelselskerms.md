# 12 Stelselskerms: error and system screens

Screens a visitor meets when something is missing, refused or expired, and the redirects that keep WordPress, WooCommerce and BuddyPress stock screens out of sight. Written from the Claude Design canvas and the code as built (D46).

**Rule (D30, owner 2026-12-05):** no stock WordPress, WooCommerce or BuddyPress screen is ever shown to a visitor. Their addresses go to the INK page that does the job; a screen without a board asks the owner for one. wp-admin is exempt.

## 1. Screens, addresses, boards

Canvas page "Errors and system screens": `404` (Fout404), `Fout · geen toegang` (FoutGeenToegang), `Fout · skakel het verval` (FoutSkakelVerval), `Privaatheidsversoek · bevestig` (PrivaatheidBevestig), `Beskermde werk · wagwoordvorm` (BeskermdeWerk), `Net vir lede` (SlegsLede). Date archives and attachment pages have no board (the handoff recommends the behaviour below).

| Screen | Address and status | Template and pattern |
|---|---|---|
| 404 | any unmatched address, 404 | `404.html`, `vier-nul-vier.php` |
| Geen toegang | `/geen-toegang/`, answers 403 | `page-geen-toegang.html`, `fout-geen-toegang.php` |
| Skakel het verval | `/skakel-verval/`, answers 410 | `page-skakel-verval.html`, `fout-skakel-verval.php` |
| Privaatheidsversoek | `/privaatheid-bevestig/` (`?status=ongeldig`) | `page-privaatheid-bevestig.html`, `privaatheid-bevestig.php` |
| Net vir lede | in place of restricted content | `inc/stelsel-skerms.php` (`ink_foundation_slegs_lede_html()`) |
| Date archive | `/2026/11/`, `/2026/`, a day | `date.html`, `argief-datum.php` |
| Attachment page | any attachment URL | redirect (no page) |

Geen toegang and Skakel het verval, Privaatheid bevestig, Meld aan and the other account pages are system Pages made by code (`Kernel\SystemPages::PAGES`, titles "Jy het nie toegang nie", "Skakel het verval", "Versoek bevestig"); they are re-created if missing, cannot be trashed and keep their slug.

## 2. 404

Heading "Hierdie bladsy het êrens tussen die reëls verdwaal", lede "Gelukkig is daar nog baie om te lees. Soek vir ’n nuwe gunsteling, of begin by een van hierdie plekke.", a search field ("Vind stories, gedigte of skrywers...", name `soek`, goes to Ontdek) and the buttons `Tuisblad`, `Ontdek`, `Biblioteek`. Board and pattern match.

## 3. Geen toegang (403) and Skakel het verval (410)

Both are auth-style cards (`ink-auth`, `ink-card--lg`) built from existing primitives, with the status line set by `ErrorScreens::statusHeader()` and `nocache_headers()`.

- **Jy het nie toegang nie**: "Hierdie bladsy is nie vir jou beskikbaar nie."; red notice "Jy het nie toestemming om dit te sien nie, of dit bestaan nie meer nie."; `Gaan na Tuis`, `Kontak ons` (`/kontak/`). The same text covers "not allowed" and "gone", so it never confirms that something exists.
- **Skakel het verval**: "Hierdie skakel kan nie meer gebruik word nie."; red notice "Die skakel is ongeldig, reeds gebruik, of het verval. Vra asseblief ’n nuwe een."; `Meld aan`.

When they appear (`Kernel\ErrorScreens`, only for a form a visitor posted to `admin-post.php`, not for AJAX, REST, CLI or a post from wp-admin):
- a failed nonce (`check_admin_referer`: Mandjie, a membership renewal action, a notification setting) redirects to Skakel het verval;
- a `wp_die` with status 401 or 403 redirects to Geen toegang; any other `wp_die` keeps WordPress's handler.

Geen toegang is also where the 2026-12-06 handoff placed "not yours / gone"; the Skryf edit screen has its own variant (see 08).

## 4. Net vir lede

Replaces WooCommerce Memberships' "This content is only available to members" message (`wc_memberships_restricted_message_html`, only the "content restricted" codes; a restricted category, product or delayed item keeps the plugin's wording because none is a page on this site). Card: heading "Hierdie inhoud is net vir lede", "Word ’n INK-lid om dit te lees.", `Kyk na lidmaatskap` (`/lidmaatskap/`) and, for a visitor who is not signed in only, `Meld aan` (returns to the content through `?terug=`). Memberships still decides who may read what.

## 5. Privaatheidsversoek bevestig

A privacy-request e-mail link (`wp-login.php?action=confirmaction`) is confirmed in `AuthRedirects::forwardConfirmAction()` with core's own key check and `user_request_action_confirmed` (which notifies the site admin), then lands here. Done: "Versoek bevestig", "Jou versoek oor jou persoonlike inligting is bevestig.", green "Ons laat jou per e-pos weet sodra dit afgehandel is.", `Gaan na Tuis`. Dead link (`?status=ongeldig`): "Skakel ongeldig", "Hierdie skakel werk nie. Dit is ongeldig of het verval.". A link without a request id or key goes home.

## 6. Beskermde werk (password form): no screen

The board exists but **INK has no password-protected posts** (D60, 2026-12-06): `ink_foundation_geen_post_wagwoord()` empties `post_password` on every save (WooCommerce's `wc_*` and `shop_*` records excepted, because Memberships keeps an internal key there), and the stray `wp-login.php?action=postpass` GET goes home. The board is not built.

## 7. Date archives

`/2026/`, `/2026/11/` and a day show the Ontdek list for that period: intro band with the heading "Argief: <maand jaar>" ("Argief: November 2026"; a year alone for a year archive; "j F Y" for a day) and the `ink/ontdek-werke` block, which reads the period from the URL. No tabs, search band or writer panel. Handoff F recommended this; built 2026-12-06.

## 8. Redirects that replace automatic screens (301)

`Kernel\ArchiveRedirects` (priority 0 on `template_redirect`; pure `target()`):

| Request | Goes to |
|---|---|
| `/gedig/`, `/storie/`, `/artikel/` | `/ontdek/?werke_tipe=<type>` |
| a search `/?s=<terms>` | `/ontdek/?soek=<terms>` (empty search: `/ontdek/`) |
| `/genre/` and a genre term | `/ontdek/` |
| `/uitdagingsrondte/` and a term | `/uitdaging/` |
| `/vaardigheid/` and a term | `/opleiding/` |
| an attachment page | the work the file belongs to when public, else home |

`Checkout\StockScreens::target()` (filter `request`, priority 0; GET and HEAD only; not in wp-admin; the query string is kept):

| Stock address | Goes to |
|---|---|
| `/lost-password/`, `/my-account/lost-password…` | `/herstel-wagwoord/` |
| `/cart/…`, `/checkout/…` (with `order-pay` or `order-received` renamed) | `/betaal/…` |
| `/order-pay/<id>/`, `/order-received/<id>/`, or under `/betaal/` | `/betaal/bestelling-betaal/<id>/`, `/betaal/bestelling-ontvang/<id>/` |
| `/orders`, `/view-order`, `/edit-account`, `/edit-address`, `/downloads`, `/payment-methods`, `/add-payment-method`, `/set-default-payment-method`, `/delete-payment-method`, `/customer-logout`, `/members-area`, `/my-account` | `/my-profiel/` |
| `/register/`, `/activate/` | `/registreer/` |
| `/members/` | `/ontdek/` |
| `/activity/`, `/groups/`, `/messages/`, `/friends/`, `/notifications/` (no sub-path) | `/gemeenskap/` |

Generated links follow: WooCommerce's My-account URL is `/my-profiel/`, "view order" in e-mails opens the thank-you page (paid) or the pay page (unpaid), the lost-password URL is `/herstel-wagwoord/`, the cart URL is `/betaal/`. The shop, product and cart pages are redirected home by `Entitlement\StorefrontSuppression` (the checkout, its endpoints and an add-to-cart for a membership product are exempt). `Accounts\AuthRedirects` forwards `wp-login.php` (see 11). Old addresses `/teken-in/` and `/wagwoord-herstel/` redirect 301 (see 11).

## 9. Rulings

D30 (no stock screens), D51 (logout token), D52 (Afrikaans addresses; `/page/N/` becomes `/bladsy/N/`), D60 (no password-protected posts), handoff "Other stock screens" (2026-12-06: date archives reuse Ontdek, attachment pages redirect). "e-posadres" one word applies to every screen.

## 10. Deviations and gaps

- The board "Beskermde werk · wagwoordvorm" has no counterpart by decision (D60).
- The 404 copy on the board spells the quotes as straight apostrophes; the code uses typographic ones (`’n`).
- Date archives and attachments have no board (accepted: they reuse an existing layout and a redirect).
- Whether every stock address is really intercepted can only be checked on the site; WooCommerce's cancel-link rewrite is untested against a real Payfast cancel (open-decisions "To verify").

## 11. Where the code lives and tests

- Plugin: `Kernel/ErrorScreens.php`, `Kernel/ArchiveRedirects.php`, `Kernel/SystemPages.php`, `Checkout/StockScreens.php` (and `Checkout/Module.php` for the endpoint slugs), `Accounts/AuthRedirects.php`, `Entitlement/StorefrontSuppression.php`.
- Theme: `patterns/vier-nul-vier.php`, `fout-geen-toegang.php`, `fout-skakel-verval.php`, `privaatheid-bevestig.php`, `argief-datum.php`, `inc/stelsel-skerms.php`, `assets/css/auth.css`, templates above.
- Tests: `tests/Unit/Kernel/ErrorScreensTest.php`, `ArchiveRedirectsTest.php`, `SystemPagesTest.php` (every theme template must be routed); `tests/Unit/Checkout/CheckoutPagesTest.php` (stock address table); `tests/Unit/Entitlement/StorefrontSuppressionTest.php`; `tests/Unit/Accounts/AuthRedirectsTest.php`. The date archive and the Net vir lede card have no unit test.
