<?php

namespace Wildtierhilfe\Tests;

use Brain\Monkey;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;

/**
 * Base class for all tests: sets up Brain Monkey before each test and resets it
 * afterwards, so mocked WordPress functions don't leak into the next test.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
	use MockeryPHPUnitIntegration;

	protected function setUp(): void
	{
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void
	{
		Monkey\tearDown();
		parent::tearDown();
	}
}
