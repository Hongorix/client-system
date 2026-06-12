<?php

declare(strict_types=1);

namespace App\Router;

use Nette\Application\Routers\RouteList;

final class RouterFactory
{
    public static function createRouter(): RouteList
    {
        $router = new RouteList();
        $router->addRoute('customers', 'Customer:default');
        $router->addRoute('customers/add', 'Customer:addCustomer');
        $router->addRoute('customers/<id \d+>', 'Customer:detail');
        $router->addRoute('customers/<id \d+>/activities/add', 'Customer:addActivity');
        $router->addRoute('customers/<id \d+>/activities', 'Customer:activities');
        $router->addRoute('activities/<id \d+>/comments', 'Customer:addComment');
        $router->addRoute('api/customers', 'ApiCustomer:search');
        $router->addRoute('', 'Customer:default');

        return $router;
    }
}
