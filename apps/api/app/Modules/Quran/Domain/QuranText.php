<?php

namespace App\Modules\Quran\Domain;

use Closure;
use RuntimeException;
use SimpleXMLElement;

/**
 * Verbatim ayah text from the vendored Tanzil Uthmani XML edition
 * (docs/QURAN-METADATA-MANIFEST.md). The file is checked against its recorded
 * SHA-256 and against the ayah counts of [QuranStructure] before any ayah is
 * served; the text itself is never altered. The surah-opening basmala is kept
 * in the XML's separate bismillah attribute, so the text of ayah 1 is the ayah
 * alone. Parsing is lazy and the parsed list can be held in the cache.
 */
final class QuranText
{
    /** @var list<string>|null text by global position - 1 */
    private ?array $ayahs = null;

    /**
     * @param  (Closure(string, Closure(): list<string>): list<string>)|null  $remember  optional cache wrapper: (key, loader) => list
     */
    public function __construct(
        private readonly string $path,
        private readonly string $sha256,
        private readonly QuranStructure $structure,
        private readonly ?Closure $remember = null,
    ) {}

    /** Text of the ayah at global [$position] (1..6236). */
    public function ayah(int $position): string
    {
        $this->structure->locate($position);

        return $this->load()[$position - 1];
    }

    /** @return list<string> */
    private function load(): array
    {
        if ($this->ayahs !== null) {
            return $this->ayahs;
        }
        $loader = fn (): array => $this->parse();

        return $this->ayahs = $this->remember === null
            ? $loader()
            : ($this->remember)('quran-text:'.$this->sha256, $loader);
    }

    /** @return list<string> */
    private function parse(): array
    {
        if (! is_file($this->path) || hash_file('sha256', $this->path) !== $this->sha256) {
            throw new RuntimeException('The vendored Qur\'an text is missing or does not match its recorded checksum.');
        }
        $document = simplexml_load_file($this->path, SimpleXMLElement::class, LIBXML_NONET);
        if ($document === false) {
            throw new RuntimeException('The vendored Qur\'an text is not valid XML.');
        }

        $ayahs = [];
        $surahs = $this->structure->surahs();
        $expected = 0;
        foreach ($document->sura as $sura) {
            $number = (int) $sura['index'];
            $verses = $sura->aya;
            if ($number !== ++$expected || ! isset($surahs[$number - 1]) || count($verses) !== $surahs[$number - 1]['ayahs']) {
                throw new RuntimeException("The vendored Qur'an text does not match the structure at surah {$number}.");
            }
            foreach ($verses as $verse) {
                $ayahs[] = (string) $verse['text'];
            }
        }
        if (count($ayahs) !== QuranStructure::TOTAL_AYAHS || in_array('', $ayahs, true)) {
            throw new RuntimeException('The vendored Qur\'an text is incomplete.');
        }

        return $ayahs;
    }
}
