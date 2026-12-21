<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;

/**
 * Enables the system plugin on first install (Joomla installs plugins disabled).
 */
class Pkg_ElegantmenusInstallerScript
{
    public function postflight(string $type, InstallerAdapter $parent): bool
    {
        if ($type !== 'install') {
            return true;
        }

        $db    = Factory::getContainer()->get('DatabaseDriver');
        $query = (method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true))
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('elegantmenus'));
        $db->setQuery($query)->execute();

        return true;
    }
}
