<?php

\defined('_JEXEC') or die;

use ElegantMenus\Plugin\System\ElegantMenus\Extension\ElegantMenus;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

// Register our namespace ourselves: on some hosts administrator/cache/autoload_psr4.php
// is not rewritten (or not re-read) right after install, which would leave the class unknown.
if (!class_exists(ElegantMenus::class)) {
    \JLoader::registerNamespace('ElegantMenus\\Plugin\\System\\ElegantMenus', \dirname(__DIR__) . '/src');
}

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new ElegantMenus(
                    (array) PluginHelper::getPlugin('system', 'elegantmenus')
                );
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
