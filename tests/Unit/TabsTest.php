<?php

namespace Wildtierhilfe\Tests\Unit;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use Wildtierhilfe\Tests\TestCase;

/**
 * inc/08-tabs.php
 */
class TabsTest extends TestCase
{
	#[DataProvider('tabBlocks')]
	public function test_detects_tab_blocks(array $block, bool $expected): void
	{
		$this->assertSame($expected, wildtierhilfe_is_tab($block));
	}

	public static function tabBlocks(): array
	{
		return [
			'animal (media & text)'          => [['blockName' => 'core/media-text', 'attrs' => ['className' => 'is-style-tierart']], true],
			'group with style "tab"'         => [['blockName' => 'core/group', 'attrs' => ['className' => 'foo is-style-tab']], true],
			'group with another style'       => [['blockName' => 'core/group', 'attrs' => ['className' => 'is-style-karte']], false],
			'media & text with style "tab"'  => [['blockName' => 'core/media-text', 'attrs' => ['className' => 'is-style-tab']], false],
			'paragraph with style "tab"'     => [['blockName' => 'core/paragraph', 'attrs' => ['className' => 'is-style-tab']], false],
			'group without class'            => [['blockName' => 'core/group', 'attrs' => []], false],
			'free text between blocks'       => [['blockName' => null, 'attrs' => []], false],
		];
	}

	public function test_tab_label_and_anchor_from_editor(): void
	{
		Functions\expect('sanitize_title')->never();

		$tab = wildtierhilfe_tab([
			'attrs'       => ['tabLabel' => ' Igel ', 'anchor' => 'igel-hilfe'],
			'innerBlocks' => [],
		]);

		$this->assertSame(['label' => 'Igel', 'anchor' => 'igel-hilfe'], $tab);
	}

	public function test_without_tab_label_first_heading_is_used(): void
	{
		Functions\when('wp_strip_all_tags')->alias('strip_tags');
		Functions\expect('sanitize_title')->once()->with('Eichhörnchen')->andReturn('eichhoernchen');

		$tab = wildtierhilfe_tab([
			'attrs'       => [],
			'innerBlocks' => [
				['blockName' => 'core/paragraph', 'innerHTML' => '<p>Text</p>'],
				['blockName' => 'core/heading', 'innerHTML' => '<h3 class="wp-block-heading">Eichhörnchen</h3>'],
				['blockName' => 'core/heading', 'innerHTML' => '<h3>Zweite Überschrift</h3>'],
			],
		]);

		$this->assertSame(['label' => 'Eichhörnchen', 'anchor' => 'eichhoernchen'], $tab);
	}

	public function test_other_blocks_are_unchanged(): void
	{
		$html = '<p class="is-style-karte">Text</p>';

		$this->assertSame($html, wildtierhilfe_tab_attributes($html, ['blockName' => 'core/group', 'attrs' => ['className' => 'is-style-karte']]));
	}
}
