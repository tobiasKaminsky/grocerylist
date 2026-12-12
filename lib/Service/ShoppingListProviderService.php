<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Service;

use OCA\GroceryList\Db\GroceryListMapper;
use OCA\GroceryList\Db\Item;
use OCA\GroceryList\Db\ItemMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;

/**
 * Grocery List's side of the shopping-list contract v1: which lists other apps
 * may offer to the user, and how their items are written.
 */
class ShoppingListProviderService {

	public const MAX_ITEMS = 200;
	private const MAX_LENGTH = 200;

	public function __construct(
		private IDBConnection $db,
		private GroceryListMapper $groceryListMapper,
		private ItemMapper $itemMapper,
	) {
	}

	/**
	 * Every list of the current user, own and shared: all of them accept items.
	 *
	 * @return list<array{id: string, name: string, household: string}>
	 */
	public function getLists(): array {
		return array_map(fn ($list) => [
			'id' => (string)$list->getId(),
			'name' => (string)$list->getTitle(),
			'household' => '',
		], $this->groceryListMapper->findAll());
	}

	/**
	 * Add items to a list, all or nothing. An item whose name is already on the
	 * list is merged into it: a checked item is unchecked and gets the new
	 * quantity, an unchecked one gets the new quantity added.
	 *
	 * @return list<array{id: string}> One entry per item, in request order
	 * @throws DoesNotExistException if the list is unknown or not accessible
	 * @throws InvalidItemsException if an item fails validation
	 */
	public function addItems(int $listId, mixed $items): array {
		$this->groceryListMapper->find($listId);
		$parsed = $this->parseItems($items);

		$this->db->beginTransaction();
		try {
			$byName = [];
			foreach ($this->itemMapper->findAll($listId) as $item) {
				$key = mb_strtolower($item->getName());
				// Prefer an item that is still open over a checked one
				if (!isset($byName[$key]) || ($byName[$key]->isChecked() && !$item->isChecked())) {
					$byName[$key] = $item;
				}
			}

			$created = [];
			foreach ($parsed as ['name' => $name, 'quantity' => $quantity]) {
				$key = mb_strtolower($name);
				$item = $byName[$key] ?? null;
				if ($item === null) {
					$item = new Item();
					$item->setName($name);
					$item->setQuantity($quantity);
					$item->setCategory(0);
					$item->setList($listId);
					$item->setChecked(false);
					$item->setHidden(0);
					$item = $this->itemMapper->insert($item);
				} else {
					if ($item->isChecked()) {
						$item->setChecked(false);
						$item->setHidden(0);
						$item->setQuantity($quantity);
					} else {
						$merged = Quantity::merge((string)$item->getQuantity(), $quantity);
						if (mb_strlen($merged) <= self::MAX_LENGTH) {
							$item->setQuantity($merged);
						}
					}
					$item = $this->itemMapper->update($item);
				}
				$byName[$key] = $item;
				$created[] = ['id' => (string)$item->getId()];
			}

			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $created;
	}

	/**
	 * @return list<array{name: string, quantity: string}>
	 * @throws InvalidItemsException
	 */
	private function parseItems(mixed $items): array {
		if (!is_array($items) || !array_is_list($items) || $items === []) {
			throw new InvalidItemsException('items must be a non-empty array');
		}
		if (count($items) > self::MAX_ITEMS) {
			throw new InvalidItemsException('items holds more than ' . self::MAX_ITEMS . ' entries');
		}

		$parsed = [];
		foreach ($items as $i => $item) {
			$field = 'items[' . $i . ']';
			if (!is_array($item)) {
				throw new InvalidItemsException($field . ' must be an object');
			}

			$raw = $item['raw'] ?? null;
			if (!is_string($raw) || trim($raw) === '') {
				throw new InvalidItemsException($field . '.raw is required');
			}
			foreach (['name', 'unit'] as $key) {
				if (isset($item[$key]) && !is_string($item[$key])) {
					throw new InvalidItemsException($field . '.' . $key . ' must be a string');
				}
			}
			$amount = $item['quantity'] ?? null;
			if ($amount !== null && ((!is_int($amount) && !is_float($amount)) || $amount < 0)) {
				throw new InvalidItemsException($field . '.quantity must be a number ≥ 0');
			}

			$name = trim($item['name'] ?? '');
			$parsed[] = [
				'name' => mb_substr($name !== '' ? $name : trim($raw), 0, self::MAX_LENGTH),
				'quantity' => mb_substr(Quantity::format($amount, $item['unit'] ?? null), 0, self::MAX_LENGTH),
			];
		}

		return $parsed;
	}
}
