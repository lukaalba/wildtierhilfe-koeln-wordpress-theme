<?php

namespace Wildtierhilfe\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use Wildtierhilfe\Tests\TestCase;

/**
 * inc/07-navigation.php
 */
class NavigationTest extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();
		Functions\when('home_url')->justReturn('https://example.org/');
	}

	public function test_anchor_link_points_to_front_page(): void
	{
		$atts = wildtierhilfe_menu_anker_links(['href' => '#mission']);

		$this->assertSame('https://example.org/#mission', $atts['href']);
	}

	#[DataProvider('unchangedLinks')]
	public function test_other_links_are_unchanged(array $atts): void
	{
		$this->assertSame($atts, wildtierhilfe_menu_anker_links($atts));
	}

	public static function unchangedLinks(): array
	{
		return [
			'placeholder "#"' => [['href' => '#']],
			'full URL'        => [['href' => 'https://example.org/ratgeber/']],
			'empty link'      => [['href' => '']],
			'no href'         => [['title' => 'Mission']],
		];
	}

	public function test_menu_item_for_section_jumps_to_front_page(): void
	{
		Functions\expect('get_post_field')->once()->with('post_name', 42)->andReturn('kontakt');
		$item = (object) ['type' => 'post_type', 'object' => 'abschnitt', 'object_id' => 42];

		$atts = wildtierhilfe_menu_abschnitt_links(['href' => 'https://example.org/abschnitt/kontakt/'], $item);

		$this->assertSame('https://example.org/#kontakt', $atts['href']);
	}

	public function test_menu_item_for_page_is_unchanged(): void
	{
		$item = (object) ['type' => 'post_type', 'object' => 'page', 'object_id' => 7];
		$atts = ['href' => 'https://example.org/impressum/'];

		$this->assertSame($atts, wildtierhilfe_menu_abschnitt_links($atts, $item));
	}
}
