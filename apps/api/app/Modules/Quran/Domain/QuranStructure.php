<?php

namespace App\Modules\Quran\Domain;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * Immutable Qur'an structure (surahs, ayah counts and juz/page/quarter-hizb
 * boundaries) loaded from the vendored metadata in resources/quran. Ayahs are
 * addressed either as (surah, ayah) or by their global position 1..6236 in
 * mushaf order. It holds no ayah text (docs/QURAN-METADATA-MANIFEST.md).
 */
final class QuranStructure
{
    public const TOTAL_AYAHS = 6236;

    /** @var list<array{number: int, name: string, ayahs: int, revelation: string}> */
    private array $surahs;

    /** @var list<int> global position of each surah's first ayah, index 0 = surah 1 */
    private array $surahOffsets = [];

    /** @var array<string, list<int>> unit => sorted global start positions */
    private array $boundaries;

    /**
     * @param  array{surahs: list<array{number: int, name: string, ayahs: int, revelation: string}>, juz_starts: list<array{int, int}>, page_starts: list<array{int, int}>, hizb_quarter_starts: list<array{int, int}>}  $data
     */
    public function __construct(array $data)
    {
        $this->surahs = $data['surahs'];
        $offset = 0;
        foreach ($this->surahs as $surah) {
            $this->surahOffsets[] = $offset;
            $offset += $surah['ayahs'];
        }
        if (count($this->surahs) !== 114 || $offset !== self::TOTAL_AYAHS
            || array_diff(array_column($this->surahs, 'revelation'), ['meccan', 'medinan']) !== []) {
            throw new RuntimeException('Qur\'an structure metadata is incomplete.');
        }

        $this->boundaries = [
            DivisionUnit::Juz->value => $this->positions($data['juz_starts'], 30),
            DivisionUnit::Page->value => $this->positions($data['page_starts'], 604),
            DivisionUnit::HizbQuarter->value => $this->positions($data['hizb_quarter_starts'], 240),
        ];
    }

    public static function fromFile(string $path): self
    {
        try {
            return new self(json_decode((string) file_get_contents($path), true, 16, JSON_THROW_ON_ERROR));
        } catch (JsonException $exception) {
            throw new RuntimeException('Qur\'an structure metadata is not valid JSON.', previous: $exception);
        }
    }

    /** @return list<array{number: int, name: string, ayahs: int, revelation: string}> */
    public function surahs(): array
    {
        return $this->surahs;
    }

    public function isValid(int $surah, int $ayah): bool
    {
        return $surah >= 1 && $surah <= 114 && $ayah >= 1 && $ayah <= $this->surahs[$surah - 1]['ayahs'];
    }

    public function globalPosition(int $surah, int $ayah): int
    {
        if (! $this->isValid($surah, $ayah)) {
            throw new InvalidArgumentException("There is no ayah {$surah}:{$ayah}.");
        }

        return $this->surahOffsets[$surah - 1] + $ayah;
    }

    /** @return array{surah: int, ayah: int} */
    public function locate(int $position): array
    {
        if ($position < 1 || $position > self::TOTAL_AYAHS) {
            throw new InvalidArgumentException("Ayah position {$position} is outside 1..".self::TOTAL_AYAHS.'.');
        }
        $surah = $this->floorIndex($this->surahOffsets, $position - 1);

        return ['surah' => $surah + 1, 'ayah' => $position - $this->surahOffsets[$surah]];
    }

    public function surahName(int $surah): string
    {
        return $this->surahs[$surah - 1]['name'];
    }

    /** 'meccan' or 'medinan', as recorded in the source metadata. */
    public function revelation(int $surah): string
    {
        return $this->surahs[$surah - 1]['revelation'];
    }

    /** The 1-based juz, page or quarter-hizb that contains [$position]. */
    public function divisionOf(DivisionUnit $unit, int $position): int
    {
        return $this->floorIndex($this->boundaries[$unit->value], $position) + 1;
    }

    /** @return list<int> global positions where each division of [$unit] starts */
    public function divisionStarts(DivisionUnit $unit): array
    {
        return $this->boundaries[$unit->value];
    }

    /**
     * @param  list<array{int, int}>  $references
     * @return list<int>
     */
    private function positions(array $references, int $expected): array
    {
        $positions = array_map(fn (array $reference): int => $this->globalPosition($reference[0], $reference[1]), $references);
        if (count($positions) !== $expected || $positions[0] !== 1) {
            throw new RuntimeException('Qur\'an division metadata is incomplete.');
        }

        return $positions;
    }

    /**
     * Index of the last element <= $value in an ascending list.
     *
     * @param  list<int>  $sorted
     */
    private function floorIndex(array $sorted, int $value): int
    {
        $low = 0;
        $high = count($sorted) - 1;
        while ($low < $high) {
            $mid = intdiv($low + $high + 1, 2);
            if ($sorted[$mid] <= $value) {
                $low = $mid;
            } else {
                $high = $mid - 1;
            }
        }

        return $low;
    }
}
