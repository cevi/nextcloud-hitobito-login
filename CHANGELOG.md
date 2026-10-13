# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- Migrated user values to the new user config API

### Removed

- Support for Nextcloud 31

## [1.3.0] - 2026-12-30

### Added

- The style of the login button can now be customised with presets (CeviDB, MiData) or custom colors, padding and an icon

### Changed

- Updated dependencies
- Move to pnpm and mise

## [1.2.3] - 2026-11-05

### Changed

- Updated dependencies

## [1.2.2] - 2026-09-24

### Fixed

- Import missing dialog styles

## [1.2.1] - 2026-09-22

### Changed

- README: Added hint for instances without Pretty URLs
- Updated dependencies
- Support for Nextcloud v35

## [1.2.0] - 2026-07-30

### Added

- Nextcloud groups can now also be assigned based on hitobito event participations of the user

### Changed

- Updated dependencies
- Support for Nextcloud v34

## [1.1.3] - 2026-03-17

### Changed

- Updated dependencies

## [1.1.2] - 2026-02-19

### Changed

- Updated dependencies
- Support for Nextcloud v33

## [1.1.1] - 2025-12-18

### Fixed

- Shares not added to/removed from user (https://github.com/cevi/nextcloud-hitobito-login/issues/23)

### Changed

- Updated dependencies

## [1.1.0] - 2025-10-09

### Changed

- Build system from Webpack to Vite
- Migrate to Vue 3 (@nextcloud/vue@v9)

### Added

- Prettier code formatting

### Deprecated

- Support for Nextcloud 29 and 30

## [1.0.3] - 2025-10-03

### Changed

- Updated dependencies

### Fixed

- optional-before-required parameter ordering issue (thanks @about2crash)
- stylelint config issue

## [1.0.2] - 2025-07-22

### Added

- Settings service
- Option to set Hitobito as default login
- Documentation of redirect-url
- Documentation clarifying the non-affiliation with Puzzle ITC

## [1.0.1] - 2025-06-05

### Added

- Release pipeline

### Fixed

- Use base_url config value for login button
- Group wildcard parsing error

## [1.0.0] - 2025-05-10

### Added

- First release
