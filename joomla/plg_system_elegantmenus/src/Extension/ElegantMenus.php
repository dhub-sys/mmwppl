<?php

namespace ElegantMenus\Plugin\System\ElegantMenus\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

/**
 * Site-wide part of Elegant Menus:
 * - loads the stylesheet / script on every page (for the .yem-flight-link button
 *   decoration and so a menu never flashes unstyled);
 * - the "Flight" hover on YOOtheme's own desktop navbar (.uk-navbar-nav), as its nav line.
 */
final class ElegantMenus extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeCompileHead' => 'onBeforeCompileHead',
            'onAfterRender'       => 'onAfterRender',
        ];
    }

    private function isSiteHtml(): bool
    {
        $app = $this->getApplication();

        return $app->isClient('site') && $app->getDocument() && $app->getDocument()->getType() === 'html';
    }

    private function navflight(): bool
    {
        return (bool) $this->params->get('navflight', 0);
    }

    public function onBeforeCompileHead(): void
    {
        if (!$this->isSiteHtml()) {
            return;
        }

        $wa = $this->getApplication()->getDocument()->getWebAssetManager();

        if ($this->params->get('load_assets', 1) || $this->navflight()) {
            $version = '@VERSION@';
            if (!$wa->assetExists('style', 'mod_elegantmenus')) {
                $wa->registerStyle('mod_elegantmenus', 'mod_elegantmenus/elegant-menus.css', ['version' => $version]);
            }
            $wa->useStyle('mod_elegantmenus');
            if ($this->params->get('load_assets', 1)) {
                if (!$wa->assetExists('script', 'mod_elegantmenus')) {
                    $wa->registerScript('mod_elegantmenus', 'mod_elegantmenus/elegant-menus.js', ['version' => $version], ['defer' => true]);
                }
                $wa->useScript('mod_elegantmenus');
            }
        }

        if (!$this->navflight()) {
            return;
        }

        $vars  = '--yem-navflight-gap:' . max(0, min(30, (int) $this->params->get('navflight_gap', 6))) . 'px;';
        $color = trim((string) $this->params->get('navflight_color', ''));
        if (preg_match('/^#([A-Fa-f0-9]{3}){1,2}$/', $color)) {
            $vars .= '--yem-navflight-color:' . $color . ';';
        }
        $wa->addInlineStyle('.yem-navflight,.yem-navdim{' . $vars . '}', ['name' => 'yem-navflight-vars']);
        $wa->addInlineScript($this->measureScript(), ['name' => 'yem-navflight'], [], []);
    }

    /** Adds the switch classes to <body>, which the stylesheet keys on. */
    public function onAfterRender(): void
    {
        if (!$this->navflight() || !$this->isSiteHtml()) {
            return;
        }

        $app     = $this->getApplication();
        $body    = $app->getBody();
        $base    = $this->params->get('navflight_style', 'plane') === 'dimension' ? 'yem-navdim' : 'yem-navflight';
        $classes = $base . ($this->params->get('navflight_active', 1) ? ' ' . $base . '--active' : '');

        $new = preg_replace_callback(
            '/<body\b([^>]*)>/i',
            static function ($m) use ($classes) {
                if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $m[1], $c)) {
                    $attrs = str_replace($c[0], 'class=' . $c[1] . trim($c[2] . ' ' . $classes) . $c[1], $m[1]);

                    return '<body' . $attrs . '>';
                }

                return '<body' . $m[1] . ' class="' . $classes . '">';
            },
            $body,
            1
        );

        if (\is_string($new)) {
            $app->setBody($new);
        }
    }

    /**
     * Measures where the text sits inside each navbar link (the link is as tall as
     * the navbar and has side padding), so the line is drawn right under the words.
     */
    private function measureScript(): string
    {
        return <<<'JS'
document.addEventListener('DOMContentLoaded', function () {
	var SEL = ':is(.yem-navflight, .yem-navdim) .tm-header .uk-navbar-nav > li > a';
	function measure(a) {
		var r = document.createRange();
		r.selectNodeContents(a);
		var t = r.getBoundingClientRect(), b = a.getBoundingClientRect();
		if (!t.width || !b.width) return;
		a.style.setProperty('--x0', (t.left - b.left).toFixed(1) + 'px');
		a.style.setProperty('--x1', (b.right - t.right).toFixed(1) + 'px');
		a.style.setProperty('--fb', (b.bottom - t.bottom).toFixed(1) + 'px');
	}
	function all() { Array.prototype.forEach.call(document.querySelectorAll(SEL), measure); }
	var timer;
	function later() { clearTimeout(timer); timer = setTimeout(all, 120); }
	document.addEventListener('mouseover', function (e) {
		var a = e.target.closest && e.target.closest(SEL);
		if (a && !a.contains(e.relatedTarget)) measure(a);
	});
	document.addEventListener('focusin', function (e) {
		var a = e.target.closest && e.target.closest(SEL);
		if (a) measure(a);
	});
	window.addEventListener('resize', later);
	window.addEventListener('load', all);
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(all);
	if (window.ResizeObserver) {
		var ro = new ResizeObserver(later);
		Array.prototype.forEach.call(document.querySelectorAll('.tm-header .uk-navbar'), function (n) { ro.observe(n); });
	}
	all();
});
JS;
    }
}
