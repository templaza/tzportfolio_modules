<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * @var \stdClass                  $module
 * @var \Joomla\Registry\Registry  $params
 * @var object[]                   $places      title, link, address, categories
 * @var object[]                   $categories  id, title, count
 * @var array                      $config      Data of the script
 */

$wa   = Factory::getApplication()->getDocument()->getWebAssetManager();
$base = 'media/mod_tz_portfolio_map/';
$wa->registerAndUseStyle('mod_tz_portfolio_map.leaflet', $base . 'vendor/leaflet/leaflet.css', ['version' => '1.9.4'])
    ->registerAndUseStyle('mod_tz_portfolio_map', $base . 'css/map.css', ['version' => 'auto'], [], ['mod_tz_portfolio_map.leaflet'])
    ->registerAndUseScript('mod_tz_portfolio_map.leaflet', $base . 'vendor/leaflet/leaflet.js', ['version' => '1.9.4'], ['defer' => true]);
$needs = ['mod_tz_portfolio_map.leaflet'];

if ($config['cluster']) {
    $wa->registerAndUseScript('mod_tz_portfolio_map.cluster', $base . 'vendor/leaflet.markercluster/leaflet.markercluster.js',
        ['version' => '1.5.3'], ['defer' => true], ['mod_tz_portfolio_map.leaflet']);
    $needs[] = 'mod_tz_portfolio_map.cluster';
}

$wa->registerAndUseScript('mod_tz_portfolio_map', $base . 'js/map.js', ['version' => 'auto'], ['defer' => true], $needs);

$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$id     = 'tz-map-' . (int) $module->id;
$tone   = in_array($params->get('tone'), ['gray', 'dark'], true) ? $params->get('tone') : 'normal';
$height = max(200, min(1200, (int) $params->get('height', 480)));
$total  = count(array_unique(array_column($places, 'id')));
?>
<div class="tz-map" data-tz-map="<?php echo $escape(json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>"
     style="--tz-map-height: <?php echo $height; ?>px;">
    <?php if ((int) $params->get('show_filter', 1) && count($categories) > 1) { ?>
    <div class="tz-map__filter" role="group" aria-label="<?php echo $escape(Text::_('MOD_TZ_PORTFOLIO_MAP_FILTER')); ?>" hidden>
        <button type="button" class="tz-map__chip" data-cat="0" aria-pressed="true" aria-controls="<?php echo $id; ?>"><?php
            echo $escape(Text::_('JALL')); ?> <span class="tz-map__count"><?php echo $total; ?></span></button>
        <?php foreach ($categories as $category) { ?>
        <button type="button" class="tz-map__chip" data-cat="<?php echo $category->id; ?>" aria-pressed="false" aria-controls="<?php echo $id; ?>"><?php
            echo $escape($category->title); ?> <span class="tz-map__count"><?php echo $category->count; ?></span></button>
        <?php } ?>
    </div>
    <?php } ?>
    <div class="tz-map__frame tz-map__frame--<?php echo $tone; ?>">
        <div class="tz-map__canvas" id="<?php echo $id; ?>" role="region" aria-label="<?php echo $escape($module->title); ?>"></div>
        <?php if ((int) $params->get('ask', 0)) { ?>
        <div class="tz-map__ask" hidden>
            <p><?php echo $escape(Text::sprintf('MOD_TZ_PORTFOLIO_MAP_ASK_TEXT', (string) parse_url($config['url'], PHP_URL_HOST))); ?></p>
            <button type="button" class="tz-map__load"><?php echo $escape(Text::_('MOD_TZ_PORTFOLIO_MAP_ASK_BUTTON')); ?></button>
        </div>
        <?php } ?>
    </div>
    <?php if ((int) $params->get('show_list', 1)) { ?>
    <details class="tz-map__list">
        <summary><?php echo $escape(Text::_('MOD_TZ_PORTFOLIO_MAP_LIST')); ?></summary>
        <ul>
            <?php foreach ($places as $place) { ?>
            <li data-cats="<?php echo implode(' ', array_keys($place->categories)); ?>">
                <a href="<?php echo $escape($place->link); ?>"><?php echo $escape($place->title); ?></a>
                <?php if ((int) $params->get('show_address', 1) && $place->address !== '') { ?>
                <span><?php echo $escape($place->address); ?></span>
                <?php } ?>
            </li>
            <?php } ?>
        </ul>
    </details>
    <?php } ?>
</div>
