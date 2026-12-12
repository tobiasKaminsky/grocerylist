<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Tests\Unit\Capabilities;

use OCA\GroceryList\Capabilities\ShoppingListCapability;
use Test\TestCase;

class ShoppingListCapabilityTest extends TestCase {

	public function testCapabilities(): void {
		$this->assertSame([
			'shoppinglist' => [
				'providers' => [
					'grocerylist' => [
						'version' => 1,
						'name' => 'Grocery List',
						'endpoints' => [
							'lists' => '/ocs/v2.php/apps/grocerylist/api/shoppinglist/v1/lists',
							'addItems' => '/ocs/v2.php/apps/grocerylist/api/shoppinglist/v1/lists/{listId}/items',
						],
					],
				],
			],
		], (new ShoppingListCapability())->getCapabilities());
	}

	/**
	 * Core merges all capabilities with array_replace_recursive(), which would
	 * merge lists by index and mix up providers of different apps.
	 */
	public function testNoListsAlongTheMergedPath(): void {
		$capabilities = (new ShoppingListCapability())->getCapabilities();

		$this->assertFalse(array_is_list($capabilities['shoppinglist']));
		$this->assertFalse(array_is_list($capabilities['shoppinglist']['providers']));
	}
}
