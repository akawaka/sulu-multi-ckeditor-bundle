# Changelog

All notable changes to the Editor Bundle will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.1] - 2025-07-28

### Added
- Initial release of Editor Bundle
- Multiple CKEditor configurations support for Sulu CMS
- `multi_text_editor` content type with configurable parameters
- Mini editor configuration for inline editing
- Full editor configuration with complete toolbar
- Paragraph tag stripping functionality
- React-based admin interface component
- Comprehensive unit test suite
- TypeScript definitions for React components
- Example templates and documentation

### Features
- **Multi-Configuration Support**: Different editor toolbars per field
- **Parameter-Based Configuration**: XML template parameter support
- **PHPCR Integration**: Seamless content storage and retrieval
- **Backward Compatibility**: Works with existing Sulu installations
- **Developer-Friendly**: Well-documented API and examples

### Supported Configurations
- `mini_editor`: Simplified toolbar for headlines and short content
- `full`: Complete editing capabilities with all formatting options
- `default`: Standard Sulu CKEditor configuration

### Technical Details
- Compatible with Sulu CMS 2.5+
- Supports Symfony 5.4, 6.x, and 7.x
- PHP 8.1+ requirement
- React 17+ for admin interface
- Comprehensive PHPStan level 8 compliance
- 100% test coverage

### Documentation
- Complete installation and usage guide
- API reference documentation
- Example templates and configurations
- Troubleshooting guide
- Community contribution guidelines

## [0.2.0] - 2025-08-01

### 🚨 **MAJOR ARCHITECTURE CHANGE** 🚨

This release introduces a **fundamental architecture change** from JavaScript-based configuration to YAML/PHP-based configuration system.

### ⚠️ **BREAKING CHANGES**
- **Configuration Method**: Complete migration from JavaScript to YAML configuration
- **Backend Integration**: New PHP backend configuration system replaces direct JS configuration
- **Content Type Name**: Changed from `multi_text_editor` to `configurable_text_editor`

### 🆕 **New Architecture Components**

#### Backend Configuration System
- **`MultiEditorAdmin.php`**: Exposes YAML configurations to JavaScript frontend
- **`Configuration.php`**: Defines YAML schema and validation rules  
- **`MultiEditorExtension.php`**: Processes and validates YAML configurations
- **Tags System**: Comprehensive HTML tag control and filtering

#### YAML Configuration System
- **Centralized Configuration**: All editor configs defined in `config/packages/akawaka_sulu_multi_text_editor.yaml`
- **Schema Validation**: Structured configuration with validation
- **Multiple Editor Support**: Unlimited custom editor configurations
- **Tag-Based Control**: Fine-grained HTML element filtering

#### Enhanced JavaScript Integration
- **Configuration Reception**: Automatic config loading via Sulu's `addUpdateConfigHook`
- **Dynamic Loading**: Configurations loaded from backend without JS rebuilds
- **Fallback Support**: Graceful degradation for missing configurations

### 🔧 **Technical Improvements**

#### Configuration Management
- **YAML-First Approach**: All configurations defined in YAML files
- **Backend Processing**: Server-side configuration validation and processing
- **Runtime Loading**: Dynamic configuration loading without asset rebuilds
- **Type Safety**: Structured configuration with schema validation

#### JavaScript Enhancements  
- **Error Handling**: Improved error handling for missing configurations
- **Fallback Mechanisms**: Graceful degradation for configuration loading failures
- **Console Logging**: Better debugging information and status messages
- **Import Resolution**: Enhanced module import resolution with fallbacks

#### Developer Experience
- **Comprehensive Documentation**: Complete installation and troubleshooting guides
- **Template Files**: Ready-to-use configuration templates
- **Validation Steps**: Built-in validation during installation process

### 🐛 **Fixes**
- **JavaScript Errors**: Resolved configuration loading issues
- **Asset Compilation**: Improved asset building process
- **Configuration Loading**: Better handling of missing or invalid configurations

### 📚 **Documentation**
- **Migration Guide**: Complete guide for upgrading from 0.1.1
- **Installation Guide**: Streamlined Composer-based installation
- **Configuration Examples**: Comprehensive YAML configuration examples
- **Troubleshooting**: Dedicated troubleshooting section with common issues

## [1.0.0] - 2026-03-11

### Added
- Support for Sulu 3.0 in the same package as Sulu 2.x (dual compatibility).
- Conditional service loading: `services_legacy.yaml` for Sulu 2.x content type registration.
- `tests/Application3/` — a Sulu 3.0 test application scaffolded from the official 3.0.4 skeleton.
- Makefile targets for Sulu 3.0: `install-v3`, `serve-v3`, `build-v3`, `watch-v3`, `db-reset-v3`.

### Fixed
- Fixed a JS import in `assets/admin/components/CKEditor5Configurable.js` where `getEditorConfig` was commented out, causing a blank admin page in Sulu 3.0.
- Loupe (SQLite) index permissions issue in `tests/Application3/var` on asset build; added `chmod` fix in Makefile for v3 build steps.

### Changed
- Updated `composer.json` constraints to support both Sulu 2.x and Sulu 3.0: `"sulu/sulu": "^2.5.20 || ^3.0"`.
- Admin assets: v3 imports load directly from bundle assets (no longer require local copies in all cases).

### BREAKING CHANGES
- `services.yaml` no longer contains the PHP content type registration for Sulu 2.x. The content type service was moved to `src/Resources/config/services_legacy.yaml` and is loaded conditionally by the bundle extension. This is a breaking change for consumers that relied on the content type being defined in the bundle's `services.yaml` by default.

## [2.0.0] - 2026-05-04

### Changed
- Upgraded to CKEditor 47 LTS, aligning the bundle with Sulu's CKEditor 47 LTS upgrade (sulu/sulu#8652).
- Migrated CKEditor plugin imports from default to named exports (e.g. `BoldPlugin` → `Bold`) as required by CKEditor 47.
- Added `licenseKey: 'GPL'` to the editor configuration.
- Bumped `sulu/sulu` requirement to `^2.6.23 || ^3.0.6`.
- Bumped `@ckeditor/ckeditor5-dev-utils` and `@ckeditor/ckeditor5-theme-lark` to `^47.0.0` in the test apps to avoid duplicate CKEditor module trees.
- Bumped Node.js to 20 in the test environment.

### Fixed
- Added the missing `sulu-multi-ckeditor-bundle` dependency in the Sulu 3 test app.

## [2.1.0] - 2026-05-27

### Changed
- Upgraded to CKEditor 48, aligning the bundle with Sulu 2.6.24 / 3.0.7 (sulu/sulu#8833). CKEditor 47.7 LTS broke the `GPL` license key (sulu/sulu#8811), so staying on 47.x was no longer an option for security reasons.
- Replaced the deprecated `@ckeditor/ckeditor5-*/src/X` subpath imports with package-root named imports (the CKEditor 48 export pattern).
- Imported the pre-compiled CSS bundles for the plugins not provided by `sulu-admin-bundle` (`block-quote`, `code-block`, `font`, `horizontal-line`).
- Dropped `@ckeditor/ckeditor5-dev-utils` and `@ckeditor/ckeditor5-theme-lark` from the test apps and declared the extra CKEditor packages explicitly at `^48.1.0`.
- Bumped `sulu/sulu` requirement to `^2.6.24 || ^3.0.7`.

## [2.1.1] - 2026-10-06

### Fixed
- Capped the `sulu/sulu` requirement to `^2.6.24 || ~3.0.7`. Sulu 3.1 replaces the `plugins` and `configs` properties of the CKEditor plugin and config registries with `getPlugins()` and `getConfigs()` (sulu/sulu#9091), and the configurable editor component reads both, so the bundle must not be installed on Sulu 3.1.

## [2.2.0] - 2026-12-17

### Changed
- Upgraded to CKEditor 49, aligning the bundle with Sulu 2.6.30 / 3.0.13 (sulu/sulu#9415). CKEditor 48 is not an LTS version and no longer receives security fixes.
- Declared the extra CKEditor packages at `^49.3.1` in the test apps. If your `assets/admin/package.json` declares additional `@ckeditor/ckeditor5-*` packages (e.g. `block-quote`, `code-block`, `font`, `horizontal-line`), raise them to `^49.3.1` as well: all CKEditor packages must have the same version.
- Bumped `sulu/sulu` requirement to `^2.6.30 || ~3.0.13`.

## [Unreleased]

### Added
- `akawaka:multi-text-editor:audit` command (Sulu 3.0 only): lists the markup stored in text editor fields (pages, snippets, articles, all locales, stages and versions, blocks included) and, with `--target`, checks it against a planned Sulu 3.1 `sulu_admin.text_editor` configuration before the upgrade.
- `UPGRADE-SULU-3.1.md`: how to replace the bundle with the Sulu 3.1 core text editor configs without losing content.
- PHPUnit configuration and the first unit tests of the bundle.

### Removed
- The `strip_p_tags` param from the documentation: the bundle never read it, so it had no effect.

### Planned Features
- Migration tools for 0.1.1 → 0.2.0 upgrades
- Visual configuration builder interface
- WordPress-style block editor integration
- Enhanced headless CMS API support
- Plugin system for custom editor extensions
