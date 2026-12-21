<?php

namespace ElegantMenus\Module\ElegantMenus\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;

class ElegantMenusHelper
{
    public function render(Registry $params, object $module): string
    {
        require_once JPATH_SITE . '/modules/mod_elegantmenus/lib/bootstrap.php';

        $app      = Factory::getApplication();
        $settings = \YEM_Joomla::settings($params);

        // No menu chosen: the site's main menu (the one holding the Home page).
        if ((string) $settings['menu'] === '') {
            $home             = $app->getMenu()->getDefault($app->getLanguage()->getTag()) ?: $app->getMenu()->getDefault();
            $settings['menu'] = $home ? (string) $home->menutype : '';
        }

        $items = \YEM_Joomla::menu_items($settings['menu']);

        if (!$items) {
            $note = $settings['menu'] === ''
                ? 'no menu is selected (General → Joomla menu)'
                : 'the menu "' . htmlspecialchars($settings['menu']) . '" has no published items visible to this visitor';

            // Visible only to people who can edit modules, so they know why nothing shows.
            if ($app->getIdentity() && $app->getIdentity()->authorise('core.edit', 'com_modules')) {
                return '<div class="yem-notice" style="padding:8px 12px;border:1px dashed #c00;color:#c00;font:13px/1.4 sans-serif">Elegant Menus «'
                    . htmlspecialchars($module->title) . '»: ' . $note . '.</div>';
            }

            return '<!-- Elegant Menus: ' . $note . '. -->';
        }

        return \YEM_Renderer::render(
            $settings,
            [
                'items'  => $items,
                'preset' => (int) $module->id,
                'class'  => trim('yem--joomla ' . preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) $params->get('moduleclass_sfx', ''))),
                'label'  => (string) $module->title,
            ]
        );
    }
}
