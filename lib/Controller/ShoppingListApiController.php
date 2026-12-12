<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Controller;

use OCA\GroceryList\Service\InvalidItemsException;
use OCA\GroceryList\Service\ShoppingListProviderService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCS\OCSBadRequestException;
use OCP\AppFramework\OCS\OCSNotFoundException;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

/**
 * Endpoints of the shopping-list contract v1, used by other apps such as
 * Cookbook. Kept apart from the app's own API so either can change on its own.
 */
class ShoppingListApiController extends OCSController {

	public function __construct(
		string $appName,
		IRequest $request,
		private ShoppingListProviderService $service,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Lists the current user can add items to.
	 *
	 * @return DataResponse<Http::STATUS_OK, list<array{id: string, name: string, household: string}>, array{}>
	 */
	#[NoAdminRequired]
	public function lists(): DataResponse {
		return new DataResponse($this->service->getLists());
	}

	/**
	 * Add items to a list, all or nothing.
	 *
	 * @return DataResponse<Http::STATUS_CREATED, array{created: list<array{id: string}>, count: int}, array{}>
	 * @throws OCSBadRequestException
	 * @throws OCSNotFoundException
	 */
	#[NoAdminRequired]
	public function addItems(int $listId): DataResponse {
		try {
			$created = $this->service->addItems($listId, $this->request->getParam('items'));
		} catch (DoesNotExistException) {
			throw new OCSNotFoundException('Unknown list');
		} catch (InvalidItemsException $e) {
			throw new OCSBadRequestException($e->getMessage());
		}

		return new DataResponse(['created' => $created, 'count' => count($created)], Http::STATUS_CREATED);
	}
}
