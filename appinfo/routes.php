<?php

/**
 * SPDX-FileCopyrightText: 2020 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

return [
	'routes' => [
		['name' => 'GroceryList#showGroceryList', 'url' => '/list/{id}', 'verb' => 'GET'],
		['name' => 'GroceryList#showGroceryListSettings', 'url' => '/settings/{id}', 'verb' => 'GET'],

		['name' => 'GroceryList#index', 'url' => '/', 'verb' => 'GET'],

		['name' => 'GroceryList#lists', 'url' => '/api/lists', 'verb' => 'GET'],
		['name' => 'GroceryList#saveList', 'url' => '/api/lists', 'verb' => 'POST'],
		['name' => 'GroceryList#deleteList', 'url' => '/api/lists/{id}', 'verb' => 'DELETE'],
		['name' => 'GroceryList#updateList', 'url' => '/api/lists/{id}', 'verb' => 'POST'],
		['name' => 'GroceryList#updateListVisibility', 'url' => '/api/lists/{id}/visibility', 'verb' => 'POST'],
		['name' => 'GroceryList#renameList', 'url' => '/api/list/{id}', 'verb' => 'POST'],
		['name' => 'GroceryList#showList', 'url' => '/api/list/{id}', 'verb' => 'GET'],

		['name' => 'GroceryList#listItems', 'url' => '/api/items/{id}', 'verb' => 'GET'],
		['name' => 'GroceryList#addItem', 'url' => '/api/item/add', 'verb' => 'POST'],
		['name' => 'GroceryList#checkItem', 'url' => '/api/item/check', 'verb' => 'POST'],
		['name' => 'GroceryList#updateItem', 'url' => '/api/item/update', 'verb' => 'POST'],
		['name' => 'GroceryList#hideItem', 'url' => '/api/item/hide', 'verb' => 'POST'],
		['name' => 'GroceryList#unhideItem', 'url' => '/api/item/unhide', 'verb' => 'POST'],
		['name' => 'GroceryList#deleteItem', 'url' => '/api/item/{id}', 'verb' => 'DELETE'],

		['name' => 'GroceryList#listCategories', 'url' => '/api/categories/{id}', 'verb' => 'GET'],
		['name' => 'GroceryList#listAllCategories', 'url' => '/api/all_categories/{id}', 'verb' => 'GET'],
		['name' => 'GroceryList#addCategory', 'url' => '/api/category/{id}/add', 'verb' => 'POST'],
		['name' => 'GroceryList#updateCategory', 'url' => '/api/category/update', 'verb' => 'POST'],
		['name' => 'GroceryList#updateCategoryColor', 'url' => '/api/category/color', 'verb' => 'POST'],
		['name' => 'GroceryList#deleteCategory', 'url' => '/api/category/{id}', 'verb' => 'DELETE'],
		['name' => 'GroceryList#reorderCategories', 'url' => '/api/categories/{id}/reorder', 'verb' => 'POST'],

		['name' => 'GroceryList#sharees', 'url' => '/api/sharees/{id}', 'verb' => 'GET'],
		['name' => 'GroceryList#shareList', 'url' => '/api/sharees/{id}', 'verb' => 'POST'],
		['name' => 'GroceryList#searchSharees', 'url' => '/api/sharees/{id}/search', 'verb' => 'GET'],
		['name' => 'GroceryList#unshareList', 'url' => '/api/sharees/{id}/{userId}', 'verb' => 'DELETE'],
	],
	'ocs' => [
		// Shopping-list contract v1, see ShoppingListCapability
		['name' => 'ShoppingListApi#lists', 'url' => '/api/shoppinglist/v1/lists', 'verb' => 'GET'],
		['name' => 'ShoppingListApi#addItems', 'url' => '/api/shoppinglist/v1/lists/{listId}/items', 'verb' => 'POST'],
	],
];
