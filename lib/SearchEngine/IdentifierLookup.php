<?php
/**
 * @license GPL-3.0
 * @desc Exact lookup of ISBN/ISSN numbers and copy barcodes for the public catalog.
 *
 * The fuzzy word index stores an ISBN as separate pieces (it splits at the
 * dashes and drops pieces shorter than three characters) and holds no copy
 * barcodes, so a search for "978-979-3062-79-2" or "B00012" never matches.
 * When the search text looks like one of these identifiers and the database
 * has a match, the catalog shows that exact record instead.
 */

namespace SLiMS\SearchEngine;

use SLiMS\DB;

final class IdentifierLookup
{
    /**
     * Find the stored value(s) that match an ISBN/ISSN or a copy barcode.
     *
     * @param string $input  what the user typed
     * @param array  $kinds  which identifiers to try: 'isbn' and/or 'itemcode'
     * @return array|null    ['field' => 'isbn'|'itemcode', 'values' => [stored values]] or null
     */
    public static function find(string $input, array $kinds = ['isbn', 'itemcode']): ?array
    {
        $input = trim($input);
        if ($input === '' || mb_strlen($input) > 40) return null;

        try {
            if (in_array('isbn', $kinds, true) && ($candidates = self::isbnCandidates($input))) {
                $marks = implode(',', array_fill(0, count($candidates), '?'));
                $query = DB::getInstance()->prepare(
                    "SELECT DISTINCT isbn_issn FROM biblio
                     WHERE opac_hide = 0 AND REPLACE(REPLACE(UPPER(isbn_issn), '-', ''), ' ', '') IN ($marks)"
                );
                $query->execute($candidates);
                $values = $query->fetchAll(\PDO::FETCH_COLUMN);
                if ($values) return ['field' => 'isbn', 'values' => $values];
            }

            // a barcode is a single word of letters, digits and a few separators
            if (in_array('itemcode', $kinds, true) && preg_match('/^[A-Za-z0-9._\/-]{2,20}$/', $input)) {
                $query = DB::getInstance()->prepare('SELECT item_code FROM item WHERE item_code = ? LIMIT 1');
                $query->execute([$input]);
                $code = $query->fetchColumn();
                if ($code !== false) return ['field' => 'itemcode', 'values' => [$code]];
            }
        } catch (\Throwable $e) {
            // never break the catalog search because of the lookup
            return null;
        }

        return null;
    }

    /**
     * The normalised forms an ISBN/ISSN may be stored in (without dashes or spaces),
     * including the ISBN-10 / ISBN-13 counterpart. Empty when the text is not an ISBN/ISSN.
     */
    public static function isbnCandidates(string $input): array
    {
        $plain = strtoupper(preg_replace('/[\s-]+/', '', $input));
        if (!preg_match('/^(\d{7}[\dX]|\d{9}[\dX]|\d{13})$/', $plain)) return [];

        $candidates = [$plain];
        if (strlen($plain) === 10) {
            $candidates[] = self::isbn10to13($plain);
        } elseif (strlen($plain) === 13 && strncmp($plain, '978', 3) === 0) {
            $candidates[] = self::isbn13to10($plain);
        }
        return array_values(array_unique($candidates));
    }

    private static function isbn10to13(string $isbn10): string
    {
        $core = '978' . substr($isbn10, 0, 9);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) $sum += (int)$core[$i] * ($i % 2 === 0 ? 1 : 3);
        return $core . ((10 - $sum % 10) % 10);
    }

    private static function isbn13to10(string $isbn13): string
    {
        $core = substr($isbn13, 3, 9);
        $sum = 0;
        for ($i = 0; $i < 9; $i++) $sum += (int)$core[$i] * (10 - $i);
        $check = (11 - $sum % 11) % 11;
        return $core . ($check === 10 ? 'X' : (string)$check);
    }
}
