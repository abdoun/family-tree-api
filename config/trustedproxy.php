<?php

use Illuminate\Http\Request;

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated proxy IPs/CIDRs that terminate TLS in front of the app
    | (e.g. a home-server reverse proxy or Tailscale). Leave empty when the
    | app is reached directly. "*" trusts every proxy.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

    'headers' => Request::HEADER_X_FORWARDED_FOR
        | Request::HEADER_X_FORWARDED_HOST
        | Request::HEADER_X_FORWARDED_PORT
        | Request::HEADER_X_FORWARDED_PROTO,

];
