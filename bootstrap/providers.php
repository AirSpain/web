<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\PermissionsServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    PermissionsServiceProvider::class,
];
