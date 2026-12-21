<?php

namespace ElegantMenus\Module\ElegantMenus\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        $data['menuHtml'] = $this->getHelperFactory()
            ->getHelper('ElegantMenusHelper')
            ->render($data['params'], $data['module']);

        return $data;
    }
}
