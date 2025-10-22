<?php

namespace Omidrezasalari\ArvanStorage;

use Imanghafoori\SmartFacades\Facade;

class ArvanStorageFacade extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor()
    {
        return 'arvan-storage';
    }
}
