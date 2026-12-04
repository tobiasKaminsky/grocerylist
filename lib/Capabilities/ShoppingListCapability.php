<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Capabilities;

use OCA\GroceryList\AppInfo\Application;
use OCP\Capabilities\ICapability;

/**
 * Advertises Grocery List as a provider of the shopping-list contract v1, so
 * apps such as Cookbook can push items into its lists.
 *
 * @see https://github.com/chenasraf/nextcloud-pantry/issues/17
 */
class ShoppingListCapability implements ICapability {

	public const VERSION = 1;

	/**
	 * @return array{shoppinglist: array{providers: array<string, array{version: int, name: string, endpoints: array{lists: string, addItems: string}}>}}
	 */
	#[\Override]
	public function getCapabilities(): array {
		$base = '/ocs/v2.php/apps/' . Application::APP_ID . '/api/shoppinglist/v' . self::VERSION;

		return [
			'shoppinglist' => [
				'providers' => [
					Application::APP_ID => [
						'version' => self::VERSION,
						'name' => 'Grocery List',
						'endpoints' => [
							'lists' => $base . '/lists',
							'addItems' => $base . '/lists/{listId}/items',
						],
					],
				],
			],
		];
	}
}
