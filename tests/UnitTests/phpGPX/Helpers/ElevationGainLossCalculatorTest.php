<?php

namespace UnitTests\phpGPX\Helpers;

use phpGPX\Helpers\ElevationGainLossCalculator;
use phpGPX\Models\Point;
use phpGPX\phpGPX;
use PHPUnit\Framework\TestCase;

class ElevationGainLossCalculatorTest extends TestCase
{
	private $settings;

	protected function setUp(): void
	{
		$this->settings = [
			phpGPX::$IGNORE_ELEVATION_0,
			phpGPX::$APPLY_ELEVATION_SMOOTHING,
			phpGPX::$ELEVATION_SMOOTHING_THRESHOLD,
			phpGPX::$ELEVATION_SMOOTHING_SPIKES_THRESHOLD,
		];
	}

	protected function tearDown(): void
	{
		list(
			phpGPX::$IGNORE_ELEVATION_0,
			phpGPX::$APPLY_ELEVATION_SMOOTHING,
			phpGPX::$ELEVATION_SMOOTHING_THRESHOLD,
			phpGPX::$ELEVATION_SMOOTHING_SPIKES_THRESHOLD
		) = $this->settings;
	}

	private function calculate(array $elevations)
	{
		return ElevationGainLossCalculator::calculate(array_map(function ($elevation) {
			$point = new Point(Point::TRACKPOINT);
			$point->elevation = $elevation;

			return $point;
		}, $elevations));
	}

	public function testAllPointsWithElevation()
	{
		$this->assertEquals([10, 5], $this->calculate([1500, 1510, 1505]));
	}

	public function testFirstPointAtZeroElevation()
	{
		phpGPX::$IGNORE_ELEVATION_0 = false;

		$this->assertEquals([10, 0], $this->calculate([0, 10]));
	}

	public function testFirstPointsWithoutElevation()
	{
		$this->assertEquals([10, 5], $this->calculate([null, null, 1500, 1510, 1505]));
		$this->assertEquals([0, 0], $this->calculate([null, null]));
	}

	public function testFirstPointWithIgnoredZeroElevation()
	{
		phpGPX::$IGNORE_ELEVATION_0 = true;

		$this->assertEquals([10, 5], $this->calculate([0, 1500, 1510, 1505]));
	}

	public function testFirstPointWithoutElevationWithSmoothing()
	{
		phpGPX::$APPLY_ELEVATION_SMOOTHING = true;
		phpGPX::$ELEVATION_SMOOTHING_THRESHOLD = 2;
		phpGPX::$ELEVATION_SMOOTHING_SPIKES_THRESHOLD = 50;

		$this->assertEquals([10, 5], $this->calculate([null, 1500, 1510, 1505]));
	}
}
