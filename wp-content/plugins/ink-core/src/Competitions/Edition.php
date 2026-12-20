<?php
/**
 * One yearly edition of the annual competition — WP5 (`05-kompetisies` §3.2).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use DateTimeImmutable;
use Ink\Content\FieldSets;
use Ink\Content\Repeater;
use Ink\Kernel\CompetitionType;

defined( 'ABSPATH' ) || exit;

/**
 * Read model of a `kompetisie` post. Pure once built: a blank slot or line simply doesn't
 * come back, so the page renders whatever an editor has filled in.
 *
 * @package Ink\Core
 */
final class Edition {

	/**
	 * The value of the `standaard` field that marks the default announcement.
	 *
	 * @var string
	 */
	public const DEFAULT_YES = 'ja';

	/**
	 * Build an edition.
	 *
	 * @param int                   $postId The post.
	 * @param string                $title  The post title: the competition's name.
	 * @param array<string, string> $values Field values by key suffix, e.g. `gala_naam`.
	 */
	public function __construct(
		public readonly int $postId,
		public readonly string $title,
		private readonly array $values,
	) {
	}

	/**
	 * One field, trimmed; '' when blank.
	 *
	 * @param string $suffix The key suffix.
	 * @return string
	 */
	public function field( string $suffix ): string {
		return trim( $this->values[ $suffix ] ?? '' );
	}

	/**
	 * The edition's year; 0 when unset.
	 *
	 * @return int
	 */
	public function year(): int {
		return (int) $this->field( 'jaar' );
	}

	/**
	 * The competition type; an edition with none stored is annual.
	 *
	 * @return CompetitionType
	 */
	public function type(): CompetitionType {
		return CompetitionType::fromMeta( $this->field( 'tipe' ) );
	}

	/**
	 * The partner's name of a `vennoot` edition; '' for an annual edition or a blank name.
	 *
	 * @return string
	 */
	public function partnerName(): string {
		return CompetitionType::Vennoot === $this->type() ? $this->field( 'vennoot_naam' ) : '';
	}

	/**
	 * The hero title (board KompetisieHeldeStaat state 5): a partner edition reads "<naam>
	 * Skryfkompetisie <jaar>"; any other edition keeps its own title.
	 *
	 * @return string
	 */
	public function heroTitle(): string {
		$partner = $this->partnerName();

		if ( '' === $partner ) {
			return $this->title;
		}

		/* translators: %s: the partner's name. */
		$title = sprintf( __( '%s Skryfkompetisie', 'ink-core' ), $partner );

		return $this->year() > 0 ? $title . ' ' . $this->year() : $title;
	}

	/**
	 * Whether results are published for this edition: the editor set `uitslae_gepubliseer` to
	 * `ja` on the post (K4). The flag alone decides; an old year may publish just an intro.
	 *
	 * @return bool
	 */
	public function hasPublishedResults(): bool {
		return self::DEFAULT_YES === $this->field( 'uitslae_gepubliseer' );
	}

	/**
	 * The results intro: the celebration text above the winners, paragraphs split on blank lines.
	 *
	 * @return list<string>
	 */
	public function resultsIntro(): array {
		return $this->paragraphs( 'uitslae_inleiding' );
	}

	/**
	 * The sponsors thanked on the results page: one name per line, blanks dropped.
	 *
	 * @return list<string>
	 */
	public function sponsorNames(): array {
		$lines = preg_split( '/\R/u', $this->field( 'uitslae_borge' ) );

		return array_values( array_unique( array_filter( array_map( 'trim', false === $lines ? array() : $lines ), static fn ( string $n ): bool => '' !== $n ) ) );
	}

	/**
	 * A textarea field as paragraphs, split on blank lines.
	 *
	 * @param string $suffix The key suffix.
	 * @return list<string>
	 */
	public function paragraphs( string $suffix ): array {
		$parts = preg_split( '/\R\s*\R/u', $this->field( $suffix ) );

		return array_values( array_filter( array_map( 'trim', false === $parts ? array() : $parts ), static fn ( string $p ): bool => '' !== $p ) );
	}

	/**
	 * The announcement's rules (`reels`), one per line, in order.
	 *
	 * @return list<string>
	 */
	public function rules(): array {
		return self::lines( $this->field( 'reels' ) );
	}

	/**
	 * The gala's number (owner, 2026-12-05): the 11 of "die 11de Gala-aand". 0 when unset.
	 *
	 * @return int
	 */
	public function galaNumber(): int {
		return max( 0, (int) $this->field( 'gala_nommer' ) );
	}

	/**
	 * An Afrikaans ordinal in digits: 1ste, 2de, 8ste, 11de, 20ste, 21ste, 102de. The suffix
	 * follows the last spoken part: eerste, agtste and every -tigste/honderdste take `ste`, the
	 * rest `de`. '' for 0 or less, so a caller can leave the number out. Pure.
	 *
	 * @param int $number The number.
	 * @return string
	 */
	public static function ordinal( int $number ): string {
		if ( $number <= 0 ) {
			return '';
		}

		$tail = $number % 100;
		$ste  = 0 === $tail || 1 === $tail || 8 === $tail || $tail >= 20;

		return $number . ( $ste ? 'ste' : 'de' );
	}

	/**
	 * The edition's entry fee, in cents (owner, 2026-12-05); 0 when unset. A category may set its
	 * own, see {@see self::feeFor()}.
	 *
	 * @return int
	 */
	public function entryFee(): int {
		return self::cents( $this->field( 'inskrywingsfooi' ) );
	}

	/**
	 * The fee of one entry in a category slot, in cents: the category's own fee, else the
	 * edition's. 0 when neither is set.
	 *
	 * @param int $slot The category slot (1-based).
	 * @return int
	 */
	public function feeFor( int $slot ): int {
		$own = self::cents( $this->field( "kat{$slot}_fooi" ) );

		return $own > 0 ? $own : $this->entryFee();
	}

	/**
	 * A stored rand amount ("40", "40.00", "R 1 000,50") as cents; 0 when it is not an amount. Pure.
	 *
	 * @param string $amount The amount.
	 * @return int
	 */
	public static function cents( string $amount ): int {
		$clean = str_replace( array( 'R', 'r', ' ', "\u{00A0}" ), '', trim( $amount ) );
		$clean = str_replace( ',', '.', $clean );

		if ( 1 !== preg_match( '/^\d+(\.\d{1,2})?$/', $clean ) ) {
			return 0;
		}

		return (int) round( (float) $clean * 100 );
	}

	/**
	 * Cents as whole rands for display ("R40", "R1 280"): prices never show cents (owner,
	 * 2026-12-05). Pure.
	 *
	 * @param int $cents The amount.
	 * @return string
	 */
	public static function rand( int $cents ): string {
		return 'R' . number_format( round( $cents / 100 ), 0, '', ' ' );
	}

	/**
	 * The announcement's own sections (owner, 2026-12-05): each a heading and a body the editor
	 * fills in per edition, shown as the board's cards (Inskrywingsfooi, Beoordeling, Pryse, ...).
	 * A section without a heading or body is dropped. `vorm` says how the body is shown:
	 * `paragrawe` (blank line between paragraphs), `genommer` or `kolpunte` (one item per line),
	 * or `tabel` (one row per line, `Wat | Waarde`). `binne` joins the section to the card before
	 * it, under a smaller heading.
	 *
	 * @return list<array{opskrif:string, vorm:string, inhoud:string, nota:string, binne:bool}>
	 */
	public function sections(): array {
		$out = array();

		foreach ( Repeater::decode( $this->field( 'afdelings' ) ) as $row ) {
			$heading = isset( $row['opskrif'] ) ? trim( (string) $row['opskrif'] ) : '';
			$body    = isset( $row['inhoud'] ) ? trim( (string) $row['inhoud'] ) : '';
			$vorm    = isset( $row['vorm'] ) ? (string) $row['vorm'] : '';

			if ( '' === $heading || '' === $body ) {
				continue;
			}

			$out[] = array(
				'opskrif' => $heading,
				'vorm'    => in_array( $vorm, FieldSets::AFDELING_VORMS, true ) ? $vorm : FieldSets::AFDELING_VORMS[0],
				'inhoud'  => $body,
				'nota'    => isset( $row['nota'] ) ? trim( (string) $row['nota'] ) : '',
				'binne'   => 'ja' === ( $row['binne'] ?? '' ) && array() !== $out,
			);
		}

		return $out;
	}

	/**
	 * The gala page's sections, by first photo (1-based), each running until the next one starts.
	 * A section whose first photo is past the gallery is dropped; of two that start on the same
	 * photo the later record wins. Photos before the first section have none (heading '').
	 *
	 * @return list<array{naam:string, vanaf:int}>
	 */
	public function galaSections(): array {
		$count = count( $this->photoIds() );
		$by    = array();

		foreach ( Repeater::decode( $this->field( 'gala_afdelings' ) ) as $row ) {
			$naam  = isset( $row['naam'] ) ? trim( (string) $row['naam'] ) : '';
			$vanaf = isset( $row['vanaf'] ) ? (int) $row['vanaf'] : 0;

			if ( '' !== $naam && $vanaf >= 1 && $vanaf <= $count ) {
				$by[ $vanaf ] = $naam;
			}
		}

		ksort( $by );
		$out = array();

		foreach ( $by as $vanaf => $naam ) {
			$out[] = array(
				'naam'  => $naam,
				'vanaf' => (int) $vanaf,
			);
		}

		return $out;
	}

	/**
	 * The section heading of a photo by its 1-based position in the gallery; '' for none. Pure.
	 *
	 * @param list<array{naam:string, vanaf:int}> $sections From {@see self::galaSections()}.
	 * @param int                                 $position The photo's position.
	 * @return string
	 */
	public static function sectionAt( array $sections, int $position ): string {
		$naam = '';

		foreach ( $sections as $section ) {
			if ( $section['vanaf'] > $position ) {
				break;
			}

			$naam = $section['naam'];
		}

		return $naam;
	}

	/**
	 * The migrated old results post, as HTML (K6): reused as it is, shown after the intro. '' for a
	 * new edition. Unsanitised here; {@see UitslaePage::toHtml()} filters it on output.
	 *
	 * @return string
	 */
	public function resultsBody(): string {
		return trim( $this->field( 'uitslae_oud' ) );
	}

	/**
	 * The winner records in the editor's order. Valid records only (an award and a user or name);
	 * the records exist whether or not the results are published, so a caller shows them only when
	 * {@see self::hasPublishedResults()}. Competition wins are not challenge wins.
	 *
	 * @return list<Winner>
	 */
	public function winners(): array {
		$out = array();

		foreach ( Repeater::decode( $this->field( 'wenners' ) ) as $row ) {
			$winner = Winner::fromRow( $row );

			if ( null !== $winner ) {
				$out[] = $winner;
			}
		}

		return $out;
	}

	/**
	 * The winners grouped under their award, awards in the order each first appears, winners in
	 * record order within an award (two joint winners share one heading).
	 *
	 * @return list<array{award:string, winners:list<Winner>}>
	 */
	public function winnersByAward(): array {
		$groups = array();

		foreach ( $this->winners() as $winner ) {
			$groups[ $winner->award ]['award']     = $winner->award;
			$groups[ $winner->award ]['winners'][] = $winner;
		}

		return array_values( $groups );
	}

	/**
	 * The award groups under their section heading (the winner record's `afdeling`), sections in
	 * the order each first appears; an award sits in the section of its first winner. Awards with
	 * no section form a group with heading ''.
	 *
	 * @return list<array{section:string, awards:list<array{award:string, winners:list<Winner>}>}>
	 */
	public function winnersBySection(): array {
		$sections = array();

		foreach ( $this->winnersByAward() as $group ) {
			$section                          = $group['winners'][0]->section;
			$sections[ $section ]['section']  = $section;
			$sections[ $section ]['awards'][] = $group;
		}

		return array_values( $sections );
	}

	/**
	 * The derived state (`05-kompetisies` §14.2). Pure; never stored.
	 *
	 * Order: the default announcement is generic info and always `closed`; a newer edition
	 * makes this one `archive`; published results make it `results`; then the dates, compared
	 * as site-local `Y-m-d` days, both ends inclusive. A blank `oopdatum` counts as already
	 * open; a blank or invalid `sluitingsdatum` means no window, so `closed`.
	 *
	 * @param DateTimeImmutable $now         Now, in the site's timezone.
	 * @param bool              $newerExists Whether a later real edition exists; see {@see Data::hasNewer()}.
	 * @return EditionState
	 */
	public function state( DateTimeImmutable $now, bool $newerExists = false ): EditionState {
		if ( $this->isDefault() ) {
			return EditionState::Closed;
		}

		if ( $newerExists ) {
			return EditionState::Archive;
		}

		if ( $this->hasPublishedResults() ) {
			return EditionState::Results;
		}

		$today = $now->format( 'Y-m-d' );
		$open  = $this->day( 'oopdatum' );
		$close = $this->day( 'sluitingsdatum' );

		if ( '' !== $open && $today < $open ) {
			return EditionState::Announced;
		}

		return '' !== $close && $today <= $close ? EditionState::Open : EditionState::Closed;
	}

	/**
	 * A date field as `Y-m-d`; '' when blank or not a date.
	 *
	 * @param string $suffix The key suffix.
	 * @return string
	 */
	private function day( string $suffix ): string {
		$value = $this->field( $suffix );

		return 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}

	/**
	 * Whether this post is the default announcement (owner, 2026-11-08): the text the hero and
	 * the categories show while no competition is open. It is edited on the site like any
	 * edition, and a real edition replaces it on the page.
	 *
	 * @return bool
	 */
	public function isDefault(): bool {
		return self::DEFAULT_YES === $this->field( 'standaard' );
	}

	/**
	 * Whether entries can be made: a real edition, not the announcement. The default has no
	 * rules, dates or way to enter yet.
	 *
	 * @return bool
	 */
	public function acceptsEntries(): bool {
		return ! $this->isDefault();
	}

	/**
	 * Whether this post is a current edition. Imported old competitions have no
	 * description, so one never becomes current (`05-kompetisies` §3.5), and the default
	 * announcement never is one.
	 *
	 * @return bool
	 */
	public function isCurrentEdition(): bool {
		return '' !== $this->field( 'beskrywing' ) && ! $this->isDefault();
	}

	/**
	 * The announcement built into the code, for when no default post exists (an editor
	 * deleted it). {@see Module::ensureDefault()} creates the post from the same values, so
	 * the page and the admin screen start identical.
	 *
	 * @return self
	 */
	public static function builtIn(): self {
		return new self(
			0,
			__( 'Ons jaarlikse kompetisie', 'ink-core' ),
			array(
				'standaard'  => self::DEFAULT_YES,
				'uitgawe'    => __( 'Binnekort', 'ink-core' ),
				'beskrywing' => __( 'Elke jaar hou INK ’n groot skryfkompetisie. Hou hierdie bladsy dop: sodra die volgende kompetisie bekend gemaak word, verskyn die reëls, kategorieë en sluitingsdatum hier.', 'ink-core' ),
			)
		);
	}

	/**
	 * Every field value, for writing the built-in announcement as a post.
	 *
	 * @return array<string, string>
	 */
	public function values(): array {
		return $this->values;
	}

	/**
	 * The five gala photos an editor picked for the page, in slot order, with their own
	 * captions. With none picked, the first five of the gallery stand in (their captions come
	 * from the media library). A slot with no photo is skipped; slot 1 is the wide one.
	 *
	 * @return list<array{id:int, caption:string}>
	 */
	public function featuredPhotos(): array {
		$out = array();

		for ( $n = 1; $n <= FieldSets::GALA_FOTO_SLOTS; $n++ ) {
			$id = (int) $this->field( "gala_foto{$n}" );

			if ( $id > 0 ) {
				$out[] = array(
					'id'      => $id,
					'caption' => $this->field( "gala_foto{$n}_onderskrif" ),
				);
			}
		}

		if ( array() !== $out ) {
			return $out;
		}

		foreach ( array_slice( $this->photoIds(), 0, FieldSets::GALA_FOTO_SLOTS ) as $id ) {
			$out[] = array(
				'id'      => $id,
				'caption' => '',
			);
		}

		return $out;
	}

	/**
	 * Whether this post has a gala to show under "Evenings past".
	 *
	 * @return bool
	 */
	public function hasPastGala(): bool {
		return '' !== $this->field( 'gala_hoogtepunt' ) || array() !== $this->featuredPhotos();
	}

	/**
	 * Whether the post has a gala of its own to describe (a name filled in).
	 *
	 * @return bool
	 */
	public function hasGala(): bool {
		return '' !== $this->field( 'gala_naam' );
	}

	/**
	 * The categories with a name, in slot order. A guideline is one line.
	 *
	 * `slot` is the category's slot number (an entry records it), `tipe` the bydrae type it takes
	 * ('' = any) and `fooi` its entry fee in cents ({@see self::feeFor()}).
	 *
	 * @return list<array{slot:int, naam:string, ikoon:string, tema:string, beskrywing:string, woordlimiet:string, riglyne:list<string>, tipe:string, fooi:int}>
	 */
	public function categories(): array {
		$out = array();

		for ( $n = 1; $n <= FieldSets::KOMPETISIE_SLOTS; $n++ ) {
			$naam = $this->field( "kat{$n}_naam" );

			if ( '' === $naam ) {
				continue;
			}

			$out[] = array(
				'slot'        => $n,
				'tipe'        => FieldSets::sanitizeCategoryType( $this->field( "kat{$n}_tipe" ) ),
				'fooi'        => $this->feeFor( $n ),
				'naam'        => $naam,
				'ikoon'       => FieldSets::sanitizeIcon( $this->field( "kat{$n}_ikoon" ) ),
				'tema'        => $this->field( "kat{$n}_tema" ),
				'beskrywing'  => $this->field( "kat{$n}_beskrywing" ),
				'woordlimiet' => $this->field( "kat{$n}_woordlimiet" ),
				'riglyne'     => self::lines( $this->field( "kat{$n}_riglyne" ) ),
			);
		}

		return $out;
	}

	/**
	 * One category by its slot, or null when that slot has no name.
	 *
	 * @param int $slot The slot (1-based).
	 * @return array{slot:int, naam:string, ikoon:string, tema:string, beskrywing:string, woordlimiet:string, riglyne:list<string>, tipe:string, fooi:int}|null
	 */
	public function category( int $slot ): ?array {
		foreach ( $this->categories() as $category ) {
			if ( $slot === $category['slot'] ) {
				return $category;
			}
		}

		return null;
	}

	/**
	 * The gala programme: line order is the order.
	 *
	 * @return list<string>
	 */
	public function programme(): array {
		return self::lines( $this->field( 'gala_program' ) );
	}

	/**
	 * The tickets with a label, in slot order. Prices are fictional (D4).
	 *
	 * @return list<array{label:string, price:string}>
	 */
	public function tickets(): array {
		$out = array();

		for ( $n = 1; $n <= FieldSets::KOMPETISIE_SLOTS; $n++ ) {
			$label = $this->field( "kaartjie{$n}_etiket" );

			if ( '' !== $label ) {
				$out[] = array(
					'label' => $label,
					'price' => $this->field( "kaartjie{$n}_prys" ),
				);
			}
		}

		return $out;
	}

	/**
	 * The gala photos' attachment ids, in gallery order.
	 *
	 * @return list<int>
	 */
	public function photoIds(): array {
		$ids = explode( ',', FieldSets::sanitizeIdList( $this->field( 'gala_fotos' ) ) );

		return array_values( array_filter( array_map( 'intval', $ids ) ) );
	}

	/**
	 * The non-blank lines of a textarea.
	 *
	 * @param string $text The stored text.
	 * @return list<string>
	 */
	private static function lines( string $text ): array {
		$lines = preg_split( '/\R/u', $text );

		return array_values( array_filter( array_map( 'trim', false === $lines ? array() : $lines ), static fn ( string $l ): bool => '' !== $l ) );
	}
}
