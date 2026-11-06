<?php

namespace App\enum;

enum Permissions : string
{
    case MANAGE_AIRLINES_CREATE = 'manage.airlines.create';
    case MANAGE_AIRLINES_EDIT = 'manage.airlines.edit';
    case MANAGE_AIRLINES_DELETE = 'manage.airlines.delete';

    case MANAGE_AIRCRAFTS_BUY  = 'manage.aircrafts.buy';

    case MANAGE_AIRCRAFTS_SELL = 'manage.aircrafts.sell';

    case MANAGE_AIRCRAFTS_EDIT = 'manage.aircrafts.edit';

    case MANAGE_USERS_DEACTIVATE = 'manage.users.deactivate';

    case MANAGE_USERS_PERMISSIONS = 'manage.users.permissions';

    case MANAGE_ROUTES_CREATE = 'manage.routes.create';

    case MANAGE_ROUTES_EDIT = 'manage.routes.edit';
    case MANAGE_ROUTES_DELETE = 'manage.routes.delete';

    case EDIT_WEBPAGE_IMAGES = 'edit.webpage.images';

    case EDIT_WEBPAGE_RULES = 'edit.webpage.rules';
}
