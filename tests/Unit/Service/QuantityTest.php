<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Tests\Unit\Service;

use OCA\GroceryList\Service\Quantity;
use PHPUnit\Framework\Attributes\DataProvider;
use Test\TestCase;

class QuantityTest extends TestCase {

	public static function formatProvider(): array {
		return [
			'amount and unit' => [200, 'g', '200 g'],
			'decimal amount' => [0.25, 'l', '0.25 l'],
			'whole float' => [2.0, null, '2'],
			'zero' => [0, 'g', '0 g'],
			'unit only' => [null, ' pinch ', 'pinch'],
			'nothing' => [null, null, ''],
		];
	}

	#[DataProvider('formatProvider')]
	public function testFormat(int|float|null $amount, ?string $unit, string $expected): void {
		$this->assertSame($expected, Quantity::format($amount, $unit));
	}

	public static function mergeProvider(): array {
		return [
			'same unit' => ['200 g', '300 g', '500 g'],
			'unit case' => ['200 g', '300 G', '500 g'],
			'no unit' => ['2', '3', '5'],
			'no space' => ['200g', '300 g', '500 g'],
			'decimal' => ['0.5 l', '0.25 l', '0.75 l'],
			'decimal comma' => ['0,5 l', '0.25 l', '0,75 l'],
			'different units' => ['200 g', '0.5 kg', '200 g, 0.5 kg'],
			'count and unit' => ['2', '200 g', '2, 200 g'],
			'text' => ['1 Packung', 'some', '1 Packung, some'],
			'existing empty' => ['', '200 g', '200 g'],
			'added empty' => ['200 g', ' ', '200 g'],
		];
	}

	#[DataProvider('mergeProvider')]
	public function testMerge(string $existing, string $added, string $expected): void {
		$this->assertSame($expected, Quantity::merge($existing, $added));
	}
}
