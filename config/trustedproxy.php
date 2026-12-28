<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Biarkan null bila server diakses langsung tanpa reverse proxy.
    | Jika berada di belakang reverse proxy terpercaya (Nginx, Cloudflare, PaaS),
    | isi TRUSTED_PROXIES di .env dengan IP/CIDR proxy (atau "*" khusus PaaS).
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
