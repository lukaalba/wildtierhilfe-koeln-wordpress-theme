<?php

namespace Wildtierhilfe\Tests\Unit;

use Brain\Monkey\Functions;
use Wildtierhilfe\Tests\TestCase;

/**
 * inc/04-svg-upload.php
 */
class SvgUploadTest extends TestCase
{
	public function test_admin_can_upload_svg(): void
	{
		Functions\expect('current_user_can')->once()->with('unfiltered_html')->andReturn(true);

		$mimes = wildtierhilfe_svg_upload_mimes(['jpg' => 'image/jpeg']);

		$this->assertSame(['jpg' => 'image/jpeg', 'svg' => 'image/svg+xml'], $mimes);
	}

	public function test_no_svg_upload_without_unfiltered_html(): void
	{
		Functions\when('current_user_can')->justReturn(false);

		$mimes = wildtierhilfe_svg_upload_mimes(['jpg' => 'image/jpeg']);

		$this->assertSame(['jpg' => 'image/jpeg'], $mimes);
	}

	public function test_file_type_is_set_for_svg(): void
	{
		Functions\expect('current_user_can')->once()->with('unfiltered_html')->andReturn(true);

		$data = wildtierhilfe_svg_check_filetype(['ext' => false, 'type' => false], '/tmp/php123', 'Igel.SVG');

		$this->assertSame('svg', $data['ext']);
		$this->assertSame('image/svg+xml', $data['type']);
	}

	public function test_other_file_types_are_unchanged(): void
	{
		Functions\when('current_user_can')->justReturn(true);
		$data = ['ext' => 'png', 'type' => 'image/png'];

		$this->assertSame($data, wildtierhilfe_svg_check_filetype($data, '/tmp/php123', 'igel.png'));
	}

	public function test_svg_is_not_recognized_without_unfiltered_html(): void
	{
		Functions\when('current_user_can')->justReturn(false);
		$data = ['ext' => false, 'type' => false];

		$this->assertSame($data, wildtierhilfe_svg_check_filetype($data, '/tmp/php123', 'igel.svg'));
	}
}
