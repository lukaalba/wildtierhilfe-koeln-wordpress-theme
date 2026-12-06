<?php

namespace Wildtierhilfe\Tests\Unit;

use Brain\Monkey\Functions;
use Wildtierhilfe\Tests\TestCase;

/**
 * inc/06-startseite.php
 */
class StartseiteTest extends TestCase
{
	public function test_front_page_has_hero(): void
	{
		Functions\when('is_front_page')->justReturn(true);

		$this->assertSame(['home', 'has-hero'], wildtierhilfe_body_class(['home']));
	}

	public function test_animal_with_featured_image_has_hero(): void
	{
		Functions\when('is_front_page')->justReturn(false);
		Functions\expect('is_singular')->once()->with(['tierart', 'post', 'aktuelles'])->andReturn(true);
		Functions\when('has_post_thumbnail')->justReturn(true);

		$this->assertContains('has-hero', wildtierhilfe_body_class([]));
	}

	public function test_animal_without_featured_image_has_no_hero(): void
	{
		Functions\when('is_front_page')->justReturn(false);
		Functions\when('is_singular')->justReturn(true);
		Functions\when('has_post_thumbnail')->justReturn(false);

		$this->assertSame([], wildtierhilfe_body_class([]));
	}

	public function test_regular_page_has_no_hero(): void
	{
		Functions\when('is_front_page')->justReturn(false);
		Functions\when('is_singular')->justReturn(false);

		$this->assertSame(['page'], wildtierhilfe_body_class(['page']));
	}

	public function test_anchor_url_of_section(): void
	{
		Functions\when('home_url')->justReturn('https://example.org/');
		Functions\when('get_post_field')->justReturn('mission');

		$this->assertSame('https://example.org/#mission', wildtierhilfe_post_anchor_url(3));
	}
}
