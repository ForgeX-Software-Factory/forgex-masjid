<?php

namespace Tests\Unit;

use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Quran\Domain\QuranText;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class QuranTextTest extends TestCase
{
    private const FILE = __DIR__.'/../../resources/quran/tanzil/quran-uthmani.xml';

    /** Recorded in config/quran.php and docs/QURAN-METADATA-MANIFEST.md; any change needs a fresh review. */
    private const SHA256 = 'c5052534d63d3856ce25413ff464d0b609f90169a202a1615aa8707efec81244';

    private static QuranStructure $structure;

    public static function setUpBeforeClass(): void
    {
        self::$structure = QuranStructure::fromFile(__DIR__.'/../../resources/quran/structure.json');
    }

    public function test_vendored_text_matches_the_recorded_checksum(): void
    {
        $this->assertSame(self::SHA256, hash_file('sha256', self::FILE));
    }

    public function test_every_ayah_is_served_verbatim_in_mushaf_order(): void
    {
        $text = new QuranText(self::FILE, self::SHA256, self::$structure);
        $source = simplexml_load_file(self::FILE);

        $position = 0;
        foreach ($source->sura as $sura) {
            foreach ($sura->aya as $aya) {
                $this->assertSame((string) $aya['text'], $text->ayah(++$position));
            }
        }
        $this->assertSame(QuranStructure::TOTAL_AYAHS, $position);
    }

    public function test_a_changed_file_is_refused(): void
    {
        $text = new QuranText(self::FILE, str_repeat('0', 64), self::$structure);

        $this->expectException(RuntimeException::class);
        $text->ayah(1);
    }

    public function test_positions_outside_the_quran_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new QuranText(self::FILE, self::SHA256, self::$structure))->ayah(6237);
    }

    public function test_the_loaded_list_is_cached(): void
    {
        $calls = 0;
        $cache = [];
        $remember = function (string $key, \Closure $loader) use (&$calls, &$cache): array {
            $calls++;

            return $cache[$key] ??= $loader();
        };

        $text = new QuranText(self::FILE, self::SHA256, self::$structure, $remember);
        $text->ayah(1);
        $text->ayah(6236);
        $this->assertSame(1, $calls);
        $this->assertArrayHasKey('quran-text:'.self::SHA256, $cache);
    }
}
