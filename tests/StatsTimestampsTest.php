<?php

namespace phpGPX\Tests;

use phpGPX\Models\Point;
use phpGPX\Models\Route;
use phpGPX\Models\Segment;
use phpGPX\Models\Track;
use phpGPX\phpGPX;
use PHPUnit\Framework\TestCase;

class StatsTimestampsTest extends TestCase
{

	/**
	 * @dataProvider timestampCases
	 */
	public function testAvailableTimestamps($class, array $times, $start, $finish)
	{
		$points = [];
		foreach ($times as $index => $time) {
			$point = new Point($class === Route::class ? Point::ROUTEPOINT : Point::TRACKPOINT);
			$point->latitude = 48 + $index / 1000;
			$point->longitude = 17;
			$point->time = $time === null ? null : new \DateTime($time);
			$points[] = $point;
		}

		$collection = new $class();
		if ($collection instanceof Track) {
			$segment = new Segment();
			$segment->points = $points;
			$collection->segments[] = $segment;
		} else {
			$collection->points = $points;
		}
		$collection->recalculateStats();

		$this->assertSame($start === null ? null : $points[$start]->time, $collection->stats->startedAt);
		$this->assertSame($finish === null ? null : $points[$finish]->time, $collection->stats->finishedAt);
		$this->assertSame($points, $collection->getPoints());
		$this->assertSame([
			"lat" => $points[0]->latitude,
			"lng" => $points[0]->longitude,
		], $collection->stats->startedAtCoords);
		$this->assertSame([
			"lat" => end($points)->latitude,
			"lng" => end($points)->longitude,
		], $collection->stats->finishedAtCoords);

		// A partial time range does not measure the duration of the whole path.
		if ($times[0] === null || end($times) === null) {
			$this->assertNull($collection->stats->duration);
			$this->assertNull($collection->stats->averageSpeed);
			$this->assertNull($collection->stats->averagePace);
		}

		foreach ($points as $point) {
			$point->time = null;
		}
		$collection->recalculateStats();
		$this->assertNull($collection->stats->startedAt);
		$this->assertNull($collection->stats->finishedAt);
	}

	public function timestampCases()
	{
		$first = '2020-01-02T10:00:00Z';
		$last = '2020-01-02T10:05:00Z';
		$cases = [
			'untimed start' => [[null, null, $first, $last], 2, 3],
			'untimed finish' => [[$first, $last, null, null], 0, 1],
			'untimed boundaries and gap' => [[null, $first, null, $last, null], 1, 3],
			'one timed point' => [[null, $first, null], 1, 1],
			'no timestamps' => [[null, null], null, null],
			'fully timed' => [[$first, $last], 0, 1],
			'recorded order' => [[null, $last, $first, null], 1, 2],
		];

		foreach ([Route::class, Segment::class, Track::class] as $class) {
			foreach ($cases as $name => $case) {
				yield $class . ': ' . $name => [$class, $case[0], $case[1], $case[2]];
			}
		}
	}

	public function testLoadedTrackSkipsUntimedSegments()
	{
		$file = phpGPX::parse('<gpx version="1.1" creator="timestamp-test">
			<trk>
				<trkseg><trkpt lat="48" lon="17"/></trkseg>
				<trkseg>
					<trkpt lat="48.001" lon="17"><time>2020-01-02T10:00:00Z</time></trkpt>
					<trkpt lat="48.002" lon="17"/>
				</trkseg>
				<trkseg>
					<trkpt lat="48.003" lon="17"/>
					<trkpt lat="48.004" lon="17"><time>2020-01-02T10:05:00Z</time></trkpt>
				</trkseg>
				<trkseg><trkpt lat="48.005" lon="17"/></trkseg>
			</trk>
		</gpx>');
		$track = $file->tracks[0];
		$this->assertEquals(new \DateTime('2020-01-02T10:00:00Z'), $track->stats->startedAt);
		$this->assertEquals(new \DateTime('2020-01-02T10:05:00Z'), $track->stats->finishedAt);
		$this->assertCount(4, $track->segments);
		$this->assertCount(6, $track->getPoints());
		$this->assertSame($track->segments[1]->stats->startedAt, $track->stats->startedAt);
		$this->assertSame($track->segments[2]->stats->finishedAt, $track->stats->finishedAt);

		$roundTrip = phpGPX::parse($file->toXML()->saveXML());
		$this->assertEquals($track->stats->startedAt, $roundTrip->tracks[0]->stats->startedAt);
		$this->assertEquals($track->stats->finishedAt, $roundTrip->tracks[0]->stats->finishedAt);
	}
}
