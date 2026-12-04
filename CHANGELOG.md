<!--
  - SPDX-FileCopyrightText: 2026 Tobias Kaminsky <tobias@kaminsky.me>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.2] - 2026-12-04

### Added
- Translations for 20 languages from Transifex

### Fixed
- Translations are now included in the release; 0.1.1 shipped without them
- Updated dependencies, including security fixes for minimatch and DOMPurify

## [0.1.1] - 2026-11-17

### Added
- German translation; translations are now synced from Transifex

### Changed
- Checked items are greyed out instead of struck through
- The quantity of a new item is empty instead of 1

## [0.1.0] - 2026-11-14

First release in the Nextcloud app store.

### Added
- Grocery lists with items and quantities
- Categories with colors, in an order you set by drag and drop
- Drag items between categories
- Check off items, or snooze an item for 15 minutes
- Show only unchecked items, or an A–Z list with a letter index
- Share lists with other users
- Unchecked item counter per list in the navigation
- Support for Nextcloud 33 to 35

[0.1.2]: https://github.com/tobiasKaminsky/grocerylist/releases/tag/v0.1.2
[0.1.1]: https://github.com/tobiasKaminsky/grocerylist/releases/tag/v0.1.1
[0.1.0]: https://github.com/tobiasKaminsky/grocerylist/releases/tag/v0.1.0
