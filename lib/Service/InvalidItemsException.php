<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\GroceryList\Service;

/**
 * Items sent through the shopping-list contract failed validation. The message
 * names the offending field, such as "items[3].raw is required".
 */
class InvalidItemsException extends \InvalidArgumentException {
}
