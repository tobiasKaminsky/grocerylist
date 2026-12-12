<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Service;

/**
 * Helpers for the free-text quantity of an item, such as "200 g" or "2".
 */
class Quantity {

	private const PATTERN = '/^(\d+(?:[.,]\d+)?)\s*(.*)$/u';

	/**
	 * Quantity text for a parsed amount and unit, e.g. 200 and "g" → "200 g".
	 */
	public static function format(int|float|null $amount, ?string $unit): string {
		$unit = trim($unit ?? '');
		if ($amount === null) {
			return $unit;
		}

		return trim(self::formatNumber((float)$amount) . ' ' . $unit);
	}

	/**
	 * Add a quantity to an existing one. Amounts with the same unit are summed
	 * ("200 g" + "300 g" → "500 g"); anything else is joined ("2, 200 g").
	 */
	public static function merge(string $existing, string $added): string {
		$existing = trim($existing);
		$added = trim($added);
		if ($existing === '') {
			return $added;
		}
		if ($added === '') {
			return $existing;
		}

		if (preg_match(self::PATTERN, $existing, $a) === 1
			&& preg_match(self::PATTERN, $added, $b) === 1
			&& mb_strtolower(trim($a[2])) === mb_strtolower(trim($b[2]))) {
			$sum = self::formatNumber(self::parseNumber($a[1]) + self::parseNumber($b[1]));
			if (str_contains($a[1], ',')) {
				$sum = str_replace('.', ',', $sum);
			}

			return trim($sum . ' ' . trim($a[2]));
		}

		return $existing . ', ' . $added;
	}

	private static function parseNumber(string $number): float {
		return (float)str_replace(',', '.', $number);
	}

	private static function formatNumber(float $number): string {
		return rtrim(rtrim(sprintf('%.3F', $number), '0'), '.');
	}
}
