<?php

declare(strict_types=1);

/*
 * The application's settings. Each config file returns one typed config
 * object; the worker requires this one once, at boot.
 *
 * The Tessera pin: the release and the SHA-256 of each file the build copies
 * into build/assets/, from the release's SHA256SUMS. Upgrading is a new
 * version and new sums here, then `composer run build`.
 *
 * The theme: the folder under themes/ whose components, layouts and assets the
 * build compiles and publishes. The body cap: a larger request body answers 413
 * before the session.
 */

use AIC\Config\Domain\AppConfig;
use AIC\Tessera\Domain\TesseraRelease;

return new AppConfig(
    name: 'AIC app',
    tessera: new TesseraRelease('0.4.6', [
        'tessera.csp.iife.js' => 'f7b238d7538f5a5952df25d319f119b3c40f89aa4d6ef37abf8814b575932cca',
        'tessera.csp.iife.js.map' => '92e2d0ae35296c6697eadc7fd5184c0ce739e6d6bcb130eac487e438f8e10999',
    ]),
    theme: 'app',
);
