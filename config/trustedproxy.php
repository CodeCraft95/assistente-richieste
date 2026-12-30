<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | IP addresses or CIDR ranges, separated by commas, of the proxies allowed
    | to declare the visitor's real address. When empty, no proxy is trusted
    | and the forwarded headers sent with a request are ignored.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
