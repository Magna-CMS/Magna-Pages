<?php

declare(strict_types=1);

namespace Magna\Pages\Render;

use Magna\Admin\PanelPath;
use Magna\Pages\PagesSettings;

/**
 * Instant navigation feel for the public site, injected into every rendered
 * guest document: a thin progress bar fixed to the top of the viewport that
 * animates from the moment a same-origin link is clicked (or the page is
 * being left) until the next page paints, and prefetching that masks origin
 * latency — a Speculation Rules block (prefetch, moderate eagerness) for
 * Chromium, with a hover/touchstart `<link rel="prefetch">` fallback for
 * everything else.
 *
 * Dependency-free and inline by design: the snippet rides inside the
 * rendered HTML, so cached copies carry it, no extra request loads it, and
 * no theme has to know it exists. The visual language (2px bar, violet
 * gradient sweep, 900ms ease-in-out) is Magna Docs' SPA loading bar, so the
 * whole product family signals "working on it" the same way.
 *
 * The admin panel never sees this — it is injected only into documents the
 * pages renderer draws, which is exactly the set of public guest responses.
 * Both the panel path (dynamic — PanelPath) and file/asset links are
 * excluded from prefetching, and prefetch never navigates, so nothing here
 * can double-fire a navigation. The `navigation_feedback` site setting
 * (on by default) turns bar and prefetch off together; saving settings
 * flushes the page cache, so a change reaches cached copies too.
 */
final class NavigationFeedback
{
    /**
     * File-ish link targets prefetching must leave alone: downloading a PDF
     * on hover helps nobody, and the progress bar should not run for a
     * download that never unloads the page.
     */
    private const ASSET_EXTENSIONS = [
        'pdf', 'zip', 'gz', 'tar', 'dmg', 'exe', 'csv', 'xlsx', 'docx',
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'ico',
        'mp3', 'mp4', 'webm', 'ogg', 'wav',
        'css', 'js', 'json', 'xml', 'txt', 'woff', 'woff2',
    ];

    /**
     * The document with the feedback snippet in place, right before
     * `</body>` — or untouched when the site opted out.
     */
    public function inject(string $html): string
    {
        if (! PagesSettings::get()->navigation_feedback) {
            return $html;
        }

        $snippet = $this->snippet();
        $pos = strripos($html, '</body>');

        return $pos === false
            ? $html.$snippet
            : substr_replace($html, $snippet, $pos, 0);
    }

    private function snippet(): string
    {
        return $this->barMarkup().$this->speculationRules().$this->script();
    }

    private function barMarkup(): string
    {
        return '<style>'
            .'.magna-loadbar{position:fixed;top:0;left:0;right:0;height:2px;z-index:2147483646;opacity:0;transition:opacity .2s;pointer-events:none;overflow:hidden}'
            .'.magna-loadbar::after{content:\'\';position:absolute;top:0;left:0;height:100%;width:35%;background:linear-gradient(90deg,transparent,#8b5cf6,#a78bfa,transparent)}'
            // Appears with no fade and a sweep that starts already on screen:
            // the bar answers "did my click register?" in the click's own
            // frame, not after the response begins. Only leaving fades.
            .'html.magna-loading .magna-loadbar{opacity:1;transition:none}'
            .'html.magna-loading .magna-loadbar::after{animation:magna-loadbar 900ms ease-in-out infinite}'
            .'@keyframes magna-loadbar{from{transform:translateX(-40%)}to{transform:translateX(400%)}}'
            .'</style>'
            .'<div class="magna-loadbar" aria-hidden="true"></div>';
    }

    /**
     * Native prefetch for Chromium. `where` keeps it to same-origin page
     * URLs: everything under "/", minus the admin panel (when it has a
     * prefix of its own — at the root it is not reachable through the page
     * router anyway), minus file/asset paths, minus explicit downloads.
     */
    private function speculationRules(): string
    {
        $exclusions = [
            ['not' => ['href_matches' => array_map(
                static fn (string $extension): string => '/*.'.$extension,
                self::ASSET_EXTENSIONS,
            )]],
            ['not' => ['selector_matches' => 'a[download]']],
        ];

        $panel = PanelPath::current();
        if ($panel !== '') {
            array_unshift($exclusions, ['not' => ['href_matches' => ['/'.$panel, '/'.$panel.'/*']]]);
        }

        $rules = ['prefetch' => [[
            'source' => 'document',
            'eagerness' => 'moderate',
            'where' => ['and' => [['href_matches' => '/*'], ...$exclusions]],
        ]]];

        $json = json_encode($rules, JSON_UNESCAPED_SLASHES);

        return $json === false
            ? ''
            : '<script type="speculationrules">'.$json.'</script>';
    }

    /**
     * The behaviour script: start the bar on a plain left-click of a
     * same-origin page link and on `pagehide` (a navigation the click
     * listener did not see — a form submit, `location` assignment), stop it
     * on `pageshow` so a back/forward-cache restore never lands on a page
     * stuck "loading". For browsers without Speculation Rules the same
     * link test feeds a hover/touchstart `<link rel="prefetch">` fallback,
     * deduplicated per URL.
     */
    private function script(): string
    {
        $panel = PanelPath::current();
        $panelJs = json_encode($panel === '' ? '' : '/'.$panel, JSON_UNESCAPED_SLASHES);
        $extensionsPattern = '\\.(?:'.implode('|', self::ASSET_EXTENSIONS).')$';

        return '<script>(function(){'
            .'var root=document.documentElement,panel='.$panelJs.',assets=new RegExp('.json_encode($extensionsPattern).',"i"),timer;'
            .'function navigable(a){'
                .'if(!a||a.origin!==location.origin||a.hasAttribute("download")||(a.target&&a.target!=="_self"))return false;'
                .'if(assets.test(a.pathname))return false;'
                .'if(panel&&(a.pathname===panel||a.pathname.indexOf(panel+"/")===0))return false;'
                .'if(a.pathname===location.pathname&&a.search===location.search&&a.hash)return false;'
                .'return true;'
            .'}'
            .'function start(){root.classList.add("magna-loading");clearTimeout(timer);timer=setTimeout(stop,10000);}'
            .'function stop(){root.classList.remove("magna-loading");clearTimeout(timer);}'
            .'document.addEventListener("click",function(e){'
                .'if(e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;'
                .'var a=e.target&&e.target.closest?e.target.closest("a[href]"):null;'
                .'if(navigable(a))start();'
            .'});'
            .'window.addEventListener("pagehide",function(){root.classList.add("magna-loading");});'
            .'window.addEventListener("pageshow",stop);'
            .'if(!(window.HTMLScriptElement&&HTMLScriptElement.supports&&HTMLScriptElement.supports("speculationrules"))){'
                .'var seen={};'
                .'var warm=function(e){'
                    .'var a=e.target&&e.target.closest?e.target.closest("a[href]"):null;'
                    .'if(!navigable(a))return;'
                    .'var href=a.href.split("#")[0];'
                    .'if(seen[href])return;'
                    .'seen[href]=1;'
                    .'var l=document.createElement("link");l.rel="prefetch";l.href=href;l.as="document";'
                    .'document.head.appendChild(l);'
                .'};'
                .'document.addEventListener("mouseover",warm,{passive:true});'
                .'document.addEventListener("touchstart",warm,{passive:true});'
            .'}'
            .'})();</script>';
    }
}
