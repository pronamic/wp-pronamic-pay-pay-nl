# WordPress Pay Gateway: Pay.nl

**Pay.nl driver for the WordPress payment processing library.**

[![CI](https://github.com/pronamic/wp-pronamic-pay-pay-nl/actions/workflows/ci.yaml/badge.svg)](https://github.com/pronamic/wp-pronamic-pay-pay-nl/actions/workflows/ci.yaml)
[![Latest Stable Version](https://img.shields.io/packagist/v/wp-pay-gateways/pay-nl.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![PHP from Packagist](https://img.shields.io/packagist/php-v/wp-pay-gateways/pay-nl.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![Total Downloads](https://img.shields.io/packagist/dt/wp-pay-gateways/pay-nl.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![License](https://img.shields.io/packagist/l/wp-pay-gateways/pay-nl.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)

## Documentation

*	[Pay.nl](https://www.pay.nl/)
*	[Paynl - Handleiding transactie API V1](http://pronamic.nl/wp-content/uploads/2014/09/Paynl-Handleiding-transactie-API-V1.pdf)

## Development

This library can run in [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) with the [Pronamic Pay](https://wordpress.org/plugins/pronamic-ideal/) plugin. The `JETPACK_AUTOLOAD_DEV` constant makes the Jetpack autoloader prefer the `./src/` files of this repository over the version bundled in the plugin.

```
composer install
npm install
npm start
```

The autoloader only prefers `dev-*` versions. On a numeric branch (`4.x`) or a checked out tag, use `COMPOSER_ROOT_VERSION=dev-main composer install`.

The `.wp-env.json` maps the plugin twice; only the `-dev` version is activated on start:

| Mount path | Source | Purpose |
|---|---|---|
| `wp-content/plugins/pronamic-pay-pay-nl-dev` | `./` | Live development |
| `wp-content/plugins/pronamic-pay-pay-nl` | `./build/pronamic-pay-pay-nl/` | Built distribution version |

### Build

```
composer run build
```

### Checks

```
composer run ci
```

`composer run rector` modifies files, use `vendor/bin/rector --dry-run` to preview.
