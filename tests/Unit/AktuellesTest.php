<?php

namespace Wildtierhilfe\Tests\Unit;

use Brain\Monkey\Functions;
use Wildtierhilfe\Tests\TestCase;

/**
 * inc/11-aktuelles.php
 */
class AktuellesTest extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();
		Functions\when('get_post')->alias(function ($post) {
			return is_object($post) ? $post : (object) ['ID' => $post];
		});
		Functions\when('wp_timezone')->justReturn(new \DateTimeZone('Europe/Berlin'));
		Functions\when('wp_date')->alias(function ($format, $timestamp) {
			return (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format($format);
		});
		Functions\when('get_the_date')->justReturn('Veröffentlicht');
	}

	/**
	 * Mocks the fields "Art", "Datum (von)", "Uhrzeit (von)", "Datum (bis)" and "Uhrzeit (bis)".
	 */
	private function felder(string $art, string $datum = '', string $von_zeit = '', string $bis_datum = '', string $bis_zeit = ''): void
	{
		Functions\when('get_post_meta')->alias(function ($id, $key) use ($art, $datum, $von_zeit, $bis_datum, $bis_zeit) {
			return [
				'art'                 => $art,
				'veranstaltungsdatum' => $datum,
				'uhrzeit_von'         => $von_zeit,
				'datum_bis'           => $bis_datum,
				'uhrzeit_bis'         => $bis_zeit,
			][$key];
		});
	}

	public function test_type_from_field(): void
	{
		$this->felder('veranstaltung');

		$this->assertSame('veranstaltung', wildtierhilfe_aktuelles_art(5));
	}

	public function test_empty_or_unknown_type_counts_as_announcement(): void
	{
		$this->felder('');
		$this->assertSame('ankuendigung', wildtierhilfe_aktuelles_art(5));

		$this->felder('quatsch');
		$this->assertSame('ankuendigung', wildtierhilfe_aktuelles_art(5));
	}

	public function test_event_shows_event_date(): void
	{
		$this->felder('veranstaltung', '20260904');

		$this->assertSame('4. September 2026', wildtierhilfe_aktuelles_datum(5));
	}

	public function test_event_shows_period_with_times(): void
	{
		$this->felder('veranstaltung', '20260904', '18:00:00', '', '20:30:00');

		$this->assertSame('4. September 2026, 18:00–20:30 Uhr', wildtierhilfe_aktuelles_datum(5));
	}

	/**
	 * @return array<string, array{0: list<string>, 1: string}>
	 */
	public static function zeitraeume(): array
	{
		return [
			'start time only'          => [['20260904', '18:00:00'], '4. September 2026, 18:00 Uhr'],
			'end time only'            => [['20260904', '', '', '20:00:00'], '4. September 2026, bis 20:00 Uhr'],
			'end date same day'        => [['20260904', '', '20260904'], '4. September 2026'],
			'end date before start'    => [['20260904', '', '20260901'], '4. September 2026'],
			'days in same month'       => [['20260904', '', '20260906'], '4.–6. September 2026'],
			'days across months'       => [['20260828', '', '20260902'], '28. August – 2. September 2026'],
			'days across years'        => [['20261230', '', '20270102'], '30. December 2026 – 2. January 2027'],
			'days with times'          => [['20260904', '18:00:00', '20260906', '12:00:00'], '4. September 2026, 18:00 Uhr – 6. September 2026, 12:00 Uhr'],
			'days with start time'     => [['20260904', '18:00:00', '20260906'], '4. September 2026, 18:00 Uhr – 6. September 2026'],
			'invalid end date ignored' => [['20260904', '', '2026-09-06'], '4. September 2026'],
			'invalid time ignored'     => [['20260904', '25:00:00'], '4. September 2026'],
		];
	}

	/**
	 * @param list<string> $felder
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider('zeitraeume')]
	public function test_period_format(array $felder, string $erwartet): void
	{
		$this->assertSame($erwartet, wildtierhilfe_aktuelles_zeitraum(...$felder));
	}

	public function test_period_without_start_date_is_null(): void
	{
		$this->assertNull(wildtierhilfe_aktuelles_zeitraum('', '18:00:00', '20260906'));
	}

	public function test_valid_period_has_no_error(): void
	{
		$this->assertNull(wildtierhilfe_aktuelles_zeitraum_fehler('20260904', '18:00:00', '20260906', '12:00:00'));
		$this->assertNull(wildtierhilfe_aktuelles_zeitraum_fehler('20260904', '18:00:00', '', '20:00:00'));
	}

	public function test_end_date_before_start_is_error(): void
	{
		Functions\stubTranslationFunctions();

		$this->assertSame(
			'Das Bis-Datum liegt vor dem Von-Datum.',
			wildtierhilfe_aktuelles_zeitraum_fehler('20260904', '', '20260901', '')
		);
	}

	public function test_end_time_before_start_on_same_day_is_error(): void
	{
		Functions\stubTranslationFunctions();

		$this->assertSame(
			'Die Bis-Uhrzeit liegt vor der Von-Uhrzeit.',
			wildtierhilfe_aktuelles_zeitraum_fehler('20260904', '18:00:00', '20260904', '10:00:00')
		);
	}

	public function test_validation_only_for_events(): void
	{
		$_POST['acf'] = [
			'field_wildtierhilfe_aktuelles_art'       => 'ankuendigung',
			'field_wildtierhilfe_veranstaltungsdatum' => '20260904',
			'field_wildtierhilfe_datum_bis'           => '20260901',
		];

		try {
			$this->assertTrue(wildtierhilfe_validate_zeitraum(true));
		} finally {
			unset($_POST['acf']);
		}
	}

	public function test_validation_rejects_event_ending_before_start(): void
	{
		Functions\stubTranslationFunctions();
		$_POST['acf'] = [
			'field_wildtierhilfe_aktuelles_art'       => 'veranstaltung',
			'field_wildtierhilfe_veranstaltungsdatum' => '20260904',
			'field_wildtierhilfe_datum_bis'           => '20260901',
		];

		try {
			$this->assertSame('Das Bis-Datum liegt vor dem Von-Datum.', wildtierhilfe_validate_zeitraum(true));
		} finally {
			unset($_POST['acf']);
		}
	}

	public function test_event_without_date_shows_publish_date(): void
	{
		$this->felder('veranstaltung');

		$this->assertSame('Veröffentlicht', wildtierhilfe_aktuelles_datum(5));
	}

	public function test_invalid_event_date_shows_publish_date(): void
	{
		$this->felder('veranstaltung', '20261341');

		$this->assertSame('Veröffentlicht', wildtierhilfe_aktuelles_datum(5));
	}

	public function test_announcement_ignores_event_date(): void
	{
		$this->felder('ankuendigung', '20260904');

		$this->assertSame('Veröffentlicht', wildtierhilfe_aktuelles_datum(5));
	}

	public function test_badge_shows_type(): void
	{
		$this->felder('veranstaltung');
		Functions\stubEscapeFunctions();
		Functions\stubTranslationFunctions();

		$badge = wildtierhilfe_aktuelles_badge(5);

		$this->assertStringContainsString('aktuelles-badge--veranstaltung', $badge);
		$this->assertStringContainsString('Veranstaltung</span>', $badge);
	}

	public function test_without_entries_renders_nothing(): void
	{
		Functions\expect('get_posts')->once()->andReturn([]);

		$this->assertSame('', wildtierhilfe_render_aktuelles(['anzahl' => 3]));
	}

	/**
	 * @return array<string, array{int, string}>
	 */
	public static function entriesCount(): array
	{
		return [
			'one entry'    => [1, 'aktuelles-uebersicht--1'],
			'two entries'  => [2, 'aktuelles-uebersicht--2'],
			'four entries' => [4, 'aktuelles-uebersicht--3'],
		];
	}

	#[\PHPUnit\Framework\Attributes\DataProvider('entriesCount')]
	public function test_overview_class_reflects_number_of_entries(int $anzahl, string $klasse): void
	{
		$this->felder('ankuendigung');
		Functions\stubEscapeFunctions();
		Functions\stubTranslationFunctions();
		Functions\when('get_posts')->justReturn(array_fill(0, $anzahl, (object) ['ID' => 5]));
		Functions\when('get_the_title')->justReturn('Titel');
		Functions\when('get_permalink')->justReturn('https://example.org/aktuelles/titel/');
		Functions\when('wildtierhilfe_kurztext')->justReturn('Text');

		$this->assertStringContainsString('class="aktuelles-uebersicht ' . $klasse . '"', wildtierhilfe_render_aktuelles(['anzahl' => 4]));
	}

	public function test_section_with_news_block_is_news_section(): void
	{
		Functions\when('get_post_type')->justReturn('abschnitt');
		Functions\expect('has_block')->once()->with('wildtierhilfe/aktuelles', 7)->andReturn(true);

		$this->assertTrue(wildtierhilfe_ist_aktuelles_abschnitt(7));
	}

	public function test_empty_news_section_is_hidden(): void
	{
		Functions\when('wildtierhilfe_ist_ratgeber_abschnitt')->justReturn(false);
		Functions\when('wildtierhilfe_ist_aktuelles_abschnitt')->justReturn(true);
		Functions\when('wildtierhilfe_hat_aktuelles')->justReturn(false);

		$this->assertTrue(wildtierhilfe_abschnitt_ausgeblendet(7));
	}

	public function test_news_section_with_entries_is_shown(): void
	{
		Functions\when('wildtierhilfe_ist_ratgeber_abschnitt')->justReturn(false);
		Functions\when('wildtierhilfe_ist_aktuelles_abschnitt')->justReturn(true);
		Functions\when('wildtierhilfe_hat_aktuelles')->justReturn(true);

		$this->assertFalse(wildtierhilfe_abschnitt_ausgeblendet(7));
	}
}
