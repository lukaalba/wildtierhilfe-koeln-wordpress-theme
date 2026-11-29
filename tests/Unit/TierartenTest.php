<?php

namespace Wildtierhilfe\Tests\Unit;

use Brain\Monkey\Functions;
use Wildtierhilfe\Tests\TestCase;

/**
 * inc/03-tierarten.php
 */
class TierartenTest extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();
		Functions\when('get_post')->alias(function ($post) {
			return (object) ['ID' => $post];
		});
	}

	public function test_tab_label_from_field(): void
	{
		Functions\expect('get_post_meta')->once()->with(5, 'tab_beschriftung', true)->andReturn(' Bilche ');
		Functions\expect('get_the_title')->never();

		$this->assertSame('Bilche', wildtierhilfe_tierart_label(5));
	}

	public function test_without_tab_label_title_is_used(): void
	{
		Functions\when('get_post_meta')->justReturn('');
		Functions\when('get_the_title')->justReturn('Bilche (Garten- und Siebenschläfer)');

		$this->assertSame('Bilche (Garten- und Siebenschläfer)', wildtierhilfe_tierart_label(5));
	}

	public function test_tab_icon_from_media_library(): void
	{
		Functions\expect('get_post_meta')->once()->with(5, 'tab_icon', true)->andReturn('12');
		Functions\expect('wp_get_attachment_url')->once()->with(12)->andReturn('https://example.org/igel.svg');

		$this->assertSame('https://example.org/igel.svg', wildtierhilfe_tierart_icon(5));
	}

	public function test_without_tab_icon_returns_null(): void
	{
		Functions\when('get_post_meta')->justReturn('');
		Functions\expect('wp_get_attachment_url')->never();

		$this->assertNull(wildtierhilfe_tierart_icon(5));
	}

	public function test_deleted_tab_icon_returns_null(): void
	{
		Functions\when('get_post_meta')->justReturn('12');
		Functions\when('wp_get_attachment_url')->justReturn(false);

		$this->assertNull(wildtierhilfe_tierart_icon(5));
	}

	public function test_up_to_three_related_posts_allowed(): void
	{
		$this->assertTrue(wildtierhilfe_validate_weitere_beitraege(true, [1, 2, 3]));
		$this->assertTrue(wildtierhilfe_validate_weitere_beitraege(true, ''));
	}

	public function test_more_than_three_related_posts_rejected(): void
	{
		Functions\stubTranslationFunctions();

		$this->assertSame(
			'Bitte höchstens 3 Beiträge auswählen.',
			wildtierhilfe_validate_weitere_beitraege(true, [1, 2, 3, 4])
		);
	}

	public function test_existing_error_message_is_kept(): void
	{
		$this->assertSame('Pflichtfeld', wildtierhilfe_validate_weitere_beitraege('Pflichtfeld', [1, 2, 3, 4]));
	}
}
