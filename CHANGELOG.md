# Changelog

## [1.4.2](https://github.com/ymirapp/laravel-bridge/compare/v1.4.1...v1.4.2) (2026-12-04)


### Bug Fixes

* Fail the queue work command when a job cannot be released ([00e8604](https://github.com/ymirapp/laravel-bridge/commit/00e8604874c6522aeb15384cbacd0bea7e23cf10))
* Send the released job before deleting the original sqs message ([800ccbc](https://github.com/ymirapp/laravel-bridge/commit/800ccbcf0e71fddb5993942f567b9d0ca2115275))

## [1.4.1](https://github.com/ymirapp/laravel-bridge/compare/v1.4.0...v1.4.1) (2026-11-24)


### Bug Fixes

* Fail timed-out queue jobs with laravel's timeout exception ([b91af9e](https://github.com/ymirapp/laravel-bridge/commit/b91af9ed8224a2789eedf7747c012cc23ffd10b6))

## [1.4.0](https://github.com/ymirapp/laravel-bridge/compare/v1.3.1...v1.4.0) (2026-11-18)


### Features

* Report php-fpm crashes recorded by the runtime to the exception handler ([2064f86](https://github.com/ymirapp/laravel-bridge/commit/2064f863f8db61e6a8973a16d377cdeeb91ae137))
* Report php-fpm request timeouts recorded by the runtime to the exception handler ([2bb168f](https://github.com/ymirapp/laravel-bridge/commit/2bb168f953c4a5bff1f3a310389ed651991e1847))

## [1.3.1](https://github.com/ymirapp/laravel-bridge/compare/v1.3.0...v1.3.1) (2026-11-17)


### Bug Fixes

* Log the lambda request id instead of the request header ([dc3cae4](https://github.com/ymirapp/laravel-bridge/commit/dc3cae42b8b27c3989fdb8e86adcc1104be48f54))
* Send laravel emergency logs to stderr ([3eb9eb5](https://github.com/ymirapp/laravel-bridge/commit/3eb9eb50fe1a19f8ca00490bb7008022ae899e96))
* Stop trusting every proxy by default ([adb540e](https://github.com/ymirapp/laravel-bridge/commit/adb540e0abc03600cb814d3c1453490c9d03a308))
* Store failed queue jobs ([c3b9121](https://github.com/ymirapp/laravel-bridge/commit/c3b91214f0a6da86811ef8e6e49246d6dfa7a286))

## [1.3.0](https://github.com/ymirapp/laravel-bridge/compare/v1.2.0...v1.3.0) (2026-10-13)


### Features

* Add private Laravel health endpoint ([ccb58c0](https://github.com/ymirapp/laravel-bridge/commit/ccb58c0f04bb3900ff0c8c2dc24c6262846dd0dc))

## [1.2.0](https://github.com/ymirapp/laravel-bridge/compare/v1.1.0...v1.2.0) (2026-10-01)


### Features

* Support laravel 13 sqs payload overflow ([910793f](https://github.com/ymirapp/laravel-bridge/commit/910793f5f676ea9f3199280ad7f6cdd19fb0bbfe))


### Bug Fixes

* Handle non-string event source ARN in queue work command ([712f712](https://github.com/ymirapp/laravel-bridge/commit/712f7129ab436bc510f867adab0295132a17c926))

## [1.1.0](https://github.com/ymirapp/laravel-bridge/compare/v1.0.0...v1.1.0) (2026-03-17)


### Features

* Add Laravel 13 support ([1970728](https://github.com/ymirapp/laravel-bridge/commit/19707280c229f757f3f210643899a251d9cd94e7))

## [1.0.0](https://github.com/ymirapp/laravel-bridge/compare/v0.2.0...v1.0.0) (2026-03-04)


### Features

* Add option to log the request id ([4753229](https://github.com/ymirapp/laravel-bridge/commit/4753229cc6ba7f63622498a726df9ddbe82cd7da))
* Add session token to s3 filesystem disks ([4a59f30](https://github.com/ymirapp/laravel-bridge/commit/4a59f3022e15dad6dfe7ad9970e6459ba36aac94))
* Add support for laravel 12 ([89d6af3](https://github.com/ymirapp/laravel-bridge/commit/89d6af3eb5fa4d86f0b2086d0624a5b301c49f61))
* Add support for queues ([c967ecb](https://github.com/ymirapp/laravel-bridge/commit/c967ecb16913f2b96def9fc783b13eb7c1e8f411))
* Initial commit ([04758f6](https://github.com/ymirapp/laravel-bridge/commit/04758f6b98beca76ee159dab6d0c596ae5b48e9a))
* Use `CloudWatchFormatter` as default stderr formatter ([4d27962](https://github.com/ymirapp/laravel-bridge/commit/4d27962cf2a8d3e423699004bd865887f587efb3))


### Bug Fixes

* Cast `ymir:queue:work` options to native types ([177d15e](https://github.com/ymirapp/laravel-bridge/commit/177d15e6dba44fddede78ff8138858848984668a))

## [0.2.0](https://github.com/ymirapp/laravel-bridge/compare/v0.1.0...v0.2.0) (2025-05-04)


### Features

* Add support for laravel 12 ([89d6af3](https://github.com/ymirapp/laravel-bridge/commit/89d6af3eb5fa4d86f0b2086d0624a5b301c49f61))

## [0.1.0](https://github.com/ymirapp/laravel-bridge/compare/04758f6b98beca76ee159dab6d0c596ae5b48e9a...v0.1.0) (2025-02-17)


### Features

* Initial commit ([04758f6](https://github.com/ymirapp/laravel-bridge/commit/04758f6b98beca76ee159dab6d0c596ae5b48e9a))
