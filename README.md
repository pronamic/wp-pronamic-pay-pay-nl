# WordPress Pay Gateway: Pay.nl

**Pay.nl driver for the WordPress payment processing library.**

[![Build Status](https://travis-ci.org/wp-pay-gateways/pay-nl.svg?branch=develop)](https://travis-ci.org/wp-pay-gateways/pay-nl)
[![Coverage Status](https://coveralls.io/repos/wp-pay-gateways/pay-nl/badge.svg?branch=master&service=github)](https://coveralls.io/github/wp-pay-gateways/pay-nl?branch=master)
[![Latest Stable Version](https://poser.pugx.org/wp-pay-gateways/pay-nl/v/stable.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![Total Downloads](https://poser.pugx.org/wp-pay-gateways/pay-nl/downloads.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![Latest Unstable Version](https://poser.pugx.org/wp-pay-gateways/pay-nl/v/unstable.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![License](https://poser.pugx.org/wp-pay-gateways/pay-nl/license.svg)](https://packagist.org/packages/wp-pay-gateways/pay-nl)
[![Built with Grunt](https://cdn.gruntjs.com/builtwith.svg)](http://gruntjs.com/)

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
