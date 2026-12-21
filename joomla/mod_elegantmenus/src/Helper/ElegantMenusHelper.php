<?php

namespace ElegantMenus\Module\ElegantMenus\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\Registry\Registry;

class ElegantMenusHelper
{
    public function render(Registry $params, object $module): string
    {
        require_once JPATH_SITE . '/modules/mod_elegantmenus/lib/bootstrap.php';

        $settings = \YEM_Joomla::settings($params);
        $items    = \YEM_Joomla::menu_items($settings['menu']);

        if (!$items) {
            return '<!-- Elegant Menus: the chosen menu has no published items. -->';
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
