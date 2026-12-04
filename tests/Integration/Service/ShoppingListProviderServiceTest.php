<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Tests\Integration\Service;

use OCA\GroceryList\Db\GroceryList;
use OCA\GroceryList\Db\GroceryListMapper;
use OCA\GroceryList\Db\Item;
use OCA\GroceryList\Db\ItemMapper;
use OCA\GroceryList\Db\ShareeGroceryListMapper;
use OCA\GroceryList\Service\InvalidItemsException;
use OCA\GroceryList\Service\ShoppingListProviderService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IDBConnection;
use OCP\Server;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Test\TestCase;

#[Group('DB')]
class ShoppingListProviderServiceTest extends TestCase {
	private IDBConnection $db;
	private ShareeGroceryListMapper $shareeMapper;
	private ItemMapper $itemMapper;

	protected function setUp(): void {
		parent::setUp();

		$this->db = Server::get(IDBConnection::class);
		$this->shareeMapper = new ShareeGroceryListMapper($this->db, 'admin');
		$this->itemMapper = new ItemMapper($this->db);
		$this->cleanUp();
	}

	protected function tearDown(): void {
		$this->cleanUp();
		parent::tearDown();
	}

	private function cleanUp(): void {
		foreach (['grocerylist', 'grocerylist_items', 'grocerylist_categories', 'grocerylist_shares'] as $table) {
			$qb = $this->db->getQueryBuilder();
			$qb->delete($table)->executeStatement();
		}
	}

	private function service(string $userId): ShoppingListProviderService {
		$shareeMapper = new ShareeGroceryListMapper($this->db, $userId);
		$listMapper = new GroceryListMapper($this->db, $shareeMapper, $userId);

		return new ShoppingListProviderService($this->db, $listMapper, $this->itemMapper);
	}

	private function createList(string $userId, string $title): int {
		$list = new GroceryList();
		$list->setTitle($title);
		$list->setUserId($userId);
		$list->setShowOnlyUnchecked(false);

		return (new GroceryListMapper($this->db, $this->shareeMapper, $userId))->insert($list)->getId();
	}

	private function createItem(int $listId, string $name, string $quantity, bool $checked, int $category = 0): Item {
		$item = new Item();
		$item->setName($name);
		$item->setQuantity($quantity);
		$item->setList($listId);
		$item->setCategory($category);
		$item->setChecked($checked);
		$item->setHidden(0);

		return $this->itemMapper->insert($item);
	}

	/**
	 * @return array<string, Item>
	 */
	private function itemsByName(int $listId): array {
		$items = [];
		foreach ($this->itemMapper->findAll($listId) as $item) {
			$items[$item->getName()] = $item;
		}

		return $items;
	}

	public function testGetListsReturnsOwnAndSharedLists(): void {
		$own = $this->createList('alice', 'Groceries');
		$shared = $this->createList('bob', 'Party');
		$this->createList('bob', 'Private');
		$this->shareeMapper->share($shared, 'alice');

		$this->assertEqualsCanonicalizing([
			['id' => (string)$own, 'name' => 'Groceries', 'household' => ''],
			['id' => (string)$shared, 'name' => 'Party', 'household' => ''],
		], $this->service('alice')->getLists());
	}

	public function testAddItemsInsertsNewItems(): void {
		$listId = $this->createList('alice', 'Groceries');

		$created = $this->service('alice')->addItems($listId, [
			['raw' => '200 g flour', 'name' => 'Flour', 'quantity' => 200, 'unit' => 'g'],
			['raw' => '  Salt  ', 'name' => ' '],
		]);

		$items = $this->itemsByName($listId);
		$this->assertSame([['id' => (string)$items['Flour']->getId()], ['id' => (string)$items['Salt']->getId()]], $created);
		$this->assertSame('200 g', $items['Flour']->getQuantity());
		$this->assertSame('', $items['Salt']->getQuantity());
		$this->assertFalse($items['Salt']->isChecked());
		$this->assertSame(0, $items['Salt']->getCategory());
	}

	public function testAddItemsAddsToUncheckedItem(): void {
		$listId = $this->createList('alice', 'Groceries');
		$flour = $this->createItem($listId, 'Flour', '200 g', false, 7);
		$this->createItem($listId, 'Eggs', '2', false);

		$created = $this->service('alice')->addItems($listId, [
			['raw' => 'x', 'name' => 'flour', 'quantity' => 300, 'unit' => 'g'],
			['raw' => 'x', 'name' => 'Eggs', 'quantity' => 200, 'unit' => 'g'],
		]);

		$items = $this->itemsByName($listId);
		$this->assertCount(2, $items);
		$this->assertSame(['id' => (string)$flour->getId()], $created[0]);
		$this->assertSame('500 g', $items['Flour']->getQuantity());
		$this->assertSame(7, $items['Flour']->getCategory());
		$this->assertSame('2, 200 g', $items['Eggs']->getQuantity());
	}

	public function testAddItemsUnchecksCheckedItemAndOverwritesQuantity(): void {
		$listId = $this->createList('alice', 'Groceries');
		$milk = $this->createItem($listId, 'Milk', '2 l', true, 3);

		$this->service('alice')->addItems($listId, [['raw' => 'milk', 'quantity' => 1, 'unit' => 'l']]);

		$item = $this->itemMapper->find($milk->getId());
		$this->assertFalse($item->isChecked());
		$this->assertSame('1 l', $item->getQuantity());
		$this->assertSame(3, $item->getCategory());
	}

	public function testAddItemsMergesDuplicatesWithinOneRequest(): void {
		$listId = $this->createList('alice', 'Groceries');

		$created = $this->service('alice')->addItems($listId, [
			['raw' => 'Butter', 'quantity' => 100, 'unit' => 'g'],
			['raw' => 'butter', 'quantity' => 50, 'unit' => 'g'],
		]);

		$items = $this->itemsByName($listId);
		$this->assertCount(1, $items);
		$this->assertSame('150 g', $items['Butter']->getQuantity());
		$this->assertSame($created[0], $created[1]);
	}

	public function testAddItemsToSharedList(): void {
		$listId = $this->createList('bob', 'Party');
		$this->shareeMapper->share($listId, 'alice');

		$this->service('alice')->addItems($listId, [['raw' => 'Chips']]);

		$this->assertArrayHasKey('Chips', $this->itemsByName($listId));
	}

	public function testAddItemsToForeignListFails(): void {
		$listId = $this->createList('bob', 'Private');

		$this->expectException(DoesNotExistException::class);
		$this->service('alice')->addItems($listId, [['raw' => 'Chips']]);
	}

	public static function invalidItemsProvider(): array {
		return [
			'not a list' => [['raw' => 'x'], 'items must be a non-empty array'],
			'empty' => [[], 'items must be a non-empty array'],
			'too many' => [array_fill(0, 201, ['raw' => 'x']), 'items holds more than 200 entries'],
			'missing raw' => [[['raw' => 'ok'], ['name' => 'x']], 'items[1].raw is required'],
			'blank raw' => [[['raw' => ' ']], 'items[0].raw is required'],
			'string quantity' => [[['raw' => 'x', 'quantity' => '2']], 'items[0].quantity must be a number ≥ 0'],
			'negative quantity' => [[['raw' => 'x', 'quantity' => -1]], 'items[0].quantity must be a number ≥ 0'],
			'numeric unit' => [[['raw' => 'x', 'unit' => 5]], 'items[0].unit must be a string'],
		];
	}

	#[DataProvider('invalidItemsProvider')]
	public function testAddItemsRejectsInvalidItemsAndWritesNothing(mixed $items, string $message): void {
		$listId = $this->createList('alice', 'Groceries');

		try {
			$this->service('alice')->addItems($listId, $items);
			$this->fail('Expected InvalidItemsException');
		} catch (InvalidItemsException $e) {
			$this->assertSame($message, $e->getMessage());
		}
		$this->assertSame([], $this->itemMapper->findAll($listId));
	}
}
