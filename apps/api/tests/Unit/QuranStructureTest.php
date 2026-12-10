<?php

namespace Tests\Unit;

use App\Modules\Quran\Domain\AyahCoverage;
use App\Modules\Quran\Domain\AyahDistribution;
use App\Modules\Quran\Domain\AyahRange;
use App\Modules\Quran\Domain\DivisionUnit;
use App\Modules\Quran\Domain\QuranStructure;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QuranStructureTest extends TestCase
{
    private const FILE = __DIR__.'/../../resources/quran/structure.json';

    private static QuranStructure $quran;

    public static function setUpBeforeClass(): void
    {
        self::$quran = QuranStructure::fromFile(self::FILE);
    }

    public function test_vendored_file_matches_the_recorded_checksum(): void
    {
        // Recorded in docs/QURAN-METADATA-MANIFEST.md; any change needs a fresh review.
        $this->assertSame('dd174065ab9ed03fd1fa29b5c767c0a6acef8fafc526a1306d3ffad6180a79fd', hash_file('sha256', self::FILE));
    }

    public function test_structure_has_the_expected_shape(): void
    {
        $surahs = self::$quran->surahs();
        $this->assertCount(114, $surahs);
        $this->assertSame(6236, array_sum(array_column($surahs, 'ayahs')));
        $this->assertSame(7, $surahs[0]['ayahs']);
        $this->assertSame(286, $surahs[1]['ayahs']);
        $this->assertSame(3, $surahs[107]['ayahs']);
        $this->assertCount(30, self::$quran->divisionStarts(DivisionUnit::Juz));
        $this->assertCount(604, self::$quran->divisionStarts(DivisionUnit::Page));
        $this->assertCount(240, self::$quran->divisionStarts(DivisionUnit::HizbQuarter));
    }

    public function test_known_boundaries(): void
    {
        $juz = fn (int $surah, int $ayah): int => self::$quran->divisionOf(DivisionUnit::Juz, self::$quran->globalPosition($surah, $ayah));
        $this->assertSame(1, $juz(2, 141));
        $this->assertSame(2, $juz(2, 142));
        $this->assertSame(3, $juz(2, 253));
        $this->assertSame(4, $juz(3, 93));
        $this->assertSame(29, $juz(77, 50));
        $this->assertSame(30, $juz(78, 1));
        $this->assertSame(30, $juz(114, 6));
        $this->assertSame(604, self::$quran->divisionOf(DivisionUnit::Page, self::$quran->globalPosition(112, 1)));
        $this->assertSame(2, self::$quran->divisionOf(DivisionUnit::Page, self::$quran->globalPosition(2, 1)));
    }

    public function test_positions_round_trip(): void
    {
        $this->assertSame(1, self::$quran->globalPosition(1, 1));
        $this->assertSame(8, self::$quran->globalPosition(2, 1));
        $this->assertSame(6236, self::$quran->globalPosition(114, 6));
        foreach ([1, 7, 8, 293, 294, 3000, 6230, 6236] as $position) {
            $location = self::$quran->locate($position);
            $this->assertSame($position, self::$quran->globalPosition($location['surah'], $location['ayah']));
        }
        $this->assertSame(['surah' => 2, 'ayah' => 286], self::$quran->locate(293));
        $this->assertFalse(self::$quran->isValid(2, 287));
        $this->assertFalse(self::$quran->isValid(115, 1));
        $this->expectException(InvalidArgumentException::class);
        self::$quran->locate(6237);
    }

    public function test_thirty_quarter_based_portions_are_exactly_the_juz(): void
    {
        $ranges = (new AyahDistribution(self::$quran))->split(30, DivisionUnit::HizbQuarter);
        $this->assertSame(self::$quran->divisionStarts(DivisionUnit::Juz), array_map(fn (AyahRange $r): int => $r->start, $ranges));
        $this->assertTrue(AyahCoverage::of($ranges)->isComplete());
    }

    public function test_page_portions_cover_everything_once_at_page_starts_and_are_balanced(): void
    {
        $pages = self::$quran->divisionStarts(DivisionUnit::Page);
        foreach ([1, 7, 27, 30, 60, 113] as $portions) {
            $ranges = (new AyahDistribution(self::$quran))->split($portions, DivisionUnit::Page);
            $this->assertCount($portions, $ranges);
            $coverage = AyahCoverage::of($ranges);
            $this->assertTrue($coverage->isComplete(), "{$portions} portions");
            $this->assertSame(6236, $coverage->covered);

            $lengths = [];
            foreach ($ranges as $range) {
                $this->assertContains($range->start, $pages);
                $lengths[] = self::$quran->divisionOf(DivisionUnit::Page, $range->end) - self::$quran->divisionOf(DivisionUnit::Page, $range->start) + 1;
            }
            // Portions differ by at most one page (plus a page shared at a boundary).
            $this->assertLessThanOrEqual(2, max($lengths) - min($lengths), "{$portions} portions");
        }
    }

    public function test_too_many_portions_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AyahDistribution(self::$quran))->split(241, DivisionUnit::HizbQuarter);
    }

    public function test_coverage_reports_gaps_and_overlaps(): void
    {
        $coverage = AyahCoverage::of([
            new AyahRange(1, 100),
            new AyahRange(90, 200),
            new AyahRange(301, 6236),
        ]);

        $this->assertFalse($coverage->isComplete());
        $this->assertSame(6236 - 100, $coverage->covered);
        $this->assertEquals([new AyahRange(201, 300)], $coverage->gaps);
        $this->assertEquals([new AyahRange(90, 100)], $coverage->overlaps);
        $this->assertEquals([new AyahRange(1, 6236)], AyahCoverage::of([])->gaps);
    }
}
