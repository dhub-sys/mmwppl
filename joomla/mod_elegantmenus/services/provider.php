<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

// See plg_system_elegantmenus: do not depend on autoload_psr4.php being up to date.
if (!class_exists('ElegantMenus\\Module\\ElegantMenus\\Site\\Dispatcher\\Dispatcher')) {
    \JLoader::registerNamespace('ElegantMenus\\Module\\ElegantMenus\\Site', \dirname(__DIR__) . '/src');
}

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\ElegantMenus\\Module\\ElegantMenus'));
        $container->registerServiceProvider(new HelperFactory('\\ElegantMenus\\Module\\ElegantMenus\\Site\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
