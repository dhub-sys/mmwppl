<?php

namespace ElegantMenus\Module\ElegantMenus\Site\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;

/**
 * "Ready-made look": picks one of the style presets and fills the colour,
 * typography and animation fields of the form with it (nothing is saved until
 * the module is saved, so it can be tried and changed freely).
 */
class LookField extends FormField
{
    protected $type = 'Look';

    protected function getInput()
    {
        require_once JPATH_SITE . '/modules/mod_elegantmenus/lib/bootstrap.php';

        $defaults = \YEM_Settings::defaults();
        $looks    = [];
        $options  = '<option value="">' . htmlspecialchars('– Choose a look –') . '</option>';

        // The Joomla edition is architectural: no aviation looks.
        $groupLabels = [
            'architecture' => 'Architecture & engineering',
            'general'      => 'General',
        ];
        $grouped = [];
        foreach (\YEM_Settings::style_presets() as $key => $preset) {
            $grouped[$preset['group'] ?? 'general'][$key] = $preset;
        }
        $optgroups = [];

        foreach (array_keys($groupLabels) as $group) {
          foreach ($grouped[$group] ?? [] as $key => $preset) {
            $values = [];
            foreach (\YEM_Settings::style_keys() as $k) {
                if (array_key_exists($k, $defaults)) {
                    $v = array_key_exists($k, $preset['values']) ? $preset['values'][$k] : (\YEM_Joomla::DEFAULTS[$k] ?? $defaults[$k]);
                    $values[\YEM_Joomla::param($k)] = \YEM_Joomla::value($k, $v);
                }
            }
            $looks[$key] = $values;
            $label       = $preset['label'] . (!empty($preset['note']) ? ' – ' . $preset['note'] : '');
            $optgroups[$group] = ($optgroups[$group] ?? '') . '<option value="' . htmlspecialchars($key) . '">' . htmlspecialchars($label) . '</option>';
          }
        }
        foreach ($optgroups as $group => $html) {
            $options .= '<optgroup label="' . htmlspecialchars($groupLabels[$group]) . '">' . $html . '</optgroup>';
        }

        $id   = $this->id;
        $json = json_encode($looks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $script = <<<JS
(function () {
  var looks = $json;
  var sel = document.getElementById('{$id}'), btn = document.getElementById('{$id}_apply'), msg = document.getElementById('{$id}_msg');
  if (!sel || !btn) return;
  function set(key, value) {
    var name = 'jform[params][' + key + ']';
    var els = document.getElementsByName(name);
    if (!els.length) return;
    value = String(value);
    if (els[0].type === 'radio') {
      for (var i = 0; i < els.length; i++) {
        els[i].checked = els[i].value === value;
        if (els[i].checked) els[i].dispatchEvent(new Event('change', { bubbles: true }));
      }
      return;
    }
    var el = els[0];
    el.value = value;
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.minicolors && el.classList.contains('minicolors')) {
      window.jQuery(el).minicolors('value', value);
    }
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }
  btn.addEventListener('click', function () {
    var look = looks[sel.value];
    if (!look) return;
    Object.keys(look).forEach(function (k) { set(k, look[k]); });
    msg.textContent = 'Applied. Save the module to keep it.';
  });
})();
JS;

        return '<div class="d-flex gap-2 align-items-center flex-wrap">'
            . '<select id="' . $id . '" class="form-select" style="max-width:32rem">' . $options . '</select>'
            . '<button type="button" class="btn btn-secondary" id="' . $id . '_apply">Apply look</button>'
            . '<span class="text-muted small" id="' . $id . '_msg"></span>'
            . '</div><script>' . $script . '</script>';
    }
}
