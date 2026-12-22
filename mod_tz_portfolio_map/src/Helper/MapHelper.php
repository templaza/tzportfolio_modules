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

namespace TemPlaza\Component\TZ_Portfolio\Module\Map\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Filter\InputFilter;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * The projects of mod_tz_portfolio_map and where they are.
 */
class MapHelper
{
    private const OSM_URL    = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    private const OSM_CREDIT = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

    /**
     * The places of the projects the visitor may see. A project with several Location fields has several places.
     *
     * @return  object[]  title, link, lat, lng, address, image, categories (id => title), category (title of the main one)
     */
    public function getPlaces(Registry $params, SiteApplication $app): array
    {
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $levels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
        $now    = Factory::getDate()->toSql();
        $null   = $db->getNullDate();
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['c.id', 'c.title', 'c.alias', 'c.language', 'c.media', 'm.catid', 'v.value']))
            ->select($db->quoteName(['cc.title', 'cc.alias'], ['category', 'category_alias']))
            ->from($db->quoteName('#__tz_portfolio_field_content_map', 'v'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_fields', 'f') . ' ON f.id = v.fieldsid')
            ->join('INNER', $db->quoteName('#__tz_portfolio_content', 'c') . ' ON c.id = v.contentid')
            ->join('INNER', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id AND m.main = 1')
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'cc') . ' ON cc.id = m.catid')
            ->where($db->quoteName('f.type') . ' = ' . $db->quote('location'))
            ->where('f.published = 1')
            ->where('c.state = 1')
            ->where('cc.published = 1')
            ->where($db->quoteName('v.value') . ' LIKE ' . $db->quote('%"lat":"%'))
            ->whereIn('f.access', $levels)
            ->whereIn('c.access', $levels)
            ->whereIn('cc.access', $levels)
            ->where('(c.publish_up IS NULL OR c.publish_up = :null1 OR c.publish_up <= :now1)')
            ->where('(c.publish_down IS NULL OR c.publish_down = :null2 OR c.publish_down >= :now2)')
            ->bind([':null1', ':null2'], $null)
            ->bind([':now1', ':now2'], $now)
            ->order('c.created DESC, c.id DESC, f.ordering');

        if ($field = (int) $params->get('field')) {
            $query->where('f.id = ' . $field);
        }

        if ($app->getLanguageFilter()) {
            $query->whereIn('c.language', [$app->getLanguage()->getTag(), '*'], ParameterType::STRING);
        }

        if ($catids = array_filter(ArrayHelper::toInteger((array) $params->get('catid', [])))) {
            $query->where('EXISTS (SELECT 1 FROM ' . $db->quoteName('#__tz_portfolio_content_category_map', 'x')
                . ' WHERE x.contentid = c.id AND x.catid IN (' . implode(',', $catids) . '))');
        }

        // 0 = hide, 1 = show, 2 = only featured
        $featured = (int) $params->get('featured', 1);

        if ($featured !== 1) {
            $query->where('c.featured = ' . ($featured === 2 ? 1 : 0));
        }

        $limit    = max(0, (int) $params->get('limit', 0));
        $articles = [];
        $places   = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $value = json_decode((string) $row->value, true);

            if (!is_array($value) || !is_numeric($value['lat'] ?? null) || !is_numeric($value['lng'] ?? null)
                || abs((float) $value['lat']) > 90 || abs((float) $value['lng']) > 180) {
                continue;
            }

            if (!isset($articles[$row->id])) {
                if ($limit && count($articles) >= $limit) {
                    break;
                }

                $articles[$row->id] = [
                    'title'    => $row->title,
                    'link'     => Route::_(RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid . ':' . $row->category_alias, $row->language), false),
                    'image'    => $this->getImage((string) $row->media),
                    'category' => $row->category,
                ];
            }

            $places[] = (object) ($articles[$row->id] + [
                'id'      => (int) $row->id,
                'lat'     => (float) $value['lat'],
                'lng'     => (float) $value['lng'],
                'address' => is_string($value['address'] ?? null) ? $value['address'] : '',
            ]);
        }

        $this->addCategories($places, $catids, $levels, $db);

        return $places;
    }

    /**
     * Adds all categories of each project, the main one and the secondary ones.
     */
    private function addCategories(array $places, array $catids, array $levels, DatabaseInterface $db): void
    {
        if (!$places) {
            return;
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName(['m.contentid', 'cc.id', 'cc.title']))
            ->from($db->quoteName('#__tz_portfolio_content_category_map', 'm'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'cc') . ' ON cc.id = m.catid')
            ->where('cc.published = 1')
            ->whereIn('cc.access', $levels)
            ->whereIn('m.contentid', array_values(array_unique(array_column($places, 'id'))))
            ->order('cc.lft');

        // With chosen categories the filter offers only those
        if ($catids) {
            $query->whereIn('cc.id', $catids);
        }

        $map = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $map[$row->contentid][(int) $row->id] = $row->title;
        }

        foreach ($places as $place) {
            $place->categories = $map[$place->id] ?? [];
        }
    }

    /**
     * The categories for the filter with their number of projects, in the order of the category manager.
     *
     * @return  object[]  id, title, count
     */
    public function getCategories(array $places): array
    {
        $titles   = [];
        $articles = [];

        foreach ($places as $place) {
            foreach ($place->categories as $id => $title) {
                $titles[$id]                 = $title;
                $articles[$id][$place->id] = true;
            }
        }

        if (!$titles) {
            return [];
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('id')
            ->from($db->quoteName('#__tz_portfolio_categories'))
            ->whereIn('id', array_keys($titles))
            ->order('lft');

        return array_map(
            static fn($id) => (object) ['id' => (int) $id, 'title' => $titles[$id], 'count' => count($articles[$id])],
            $db->setQuery($query)->loadColumn()
        );
    }

    /**
     * A small image of the project: from the Image media type, or the first one of the Image Gallery.
     */
    private function getImage(string $media): string
    {
        $media = json_decode($media, true);
        $urls  = [$media['image']['url'] ?? '', ((array) ($media['image_gallery']['url'] ?? []))[0] ?? ''];

        foreach ($urls as $url) {
            $url = is_string($url) ? ltrim($url, '/') : '';
            $dot = strrpos($url, '.');

            if ($url === '' || $dot === false || str_contains($url, '..')) {
                continue;
            }

            // Sizes are stored next to the original as name_<size>.ext
            foreach (['_s', '_m', '_l', '_o', ''] as $size) {
                $file = substr($url, 0, $dot) . $size . substr($url, $dot);

                if (is_file(JPATH_ROOT . '/' . $file)) {
                    return Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $file)));
                }
            }
        }

        return '';
    }

    /**
     * What the script needs to draw the map.
     */
    public function getConfig(Registry $params, array $places): array
    {
        $url    = self::OSM_URL;
        $credit = self::OSM_CREDIT;
        $custom = trim((string) $params->get('tiles_url', ''));

        if ($params->get('tiles', 'osm') === 'custom' && preg_match('#^https://[^\s"\'<>]+$#i', $custom)
            && str_contains($custom, '{z}') && str_contains($custom, '{x}') && str_contains($custom, '{y}')) {
            $url    = $custom;
            $credit = (new InputFilter(['a'], ['href']))->clean((string) $params->get('tiles_credit', ''), 'html');
        }

        $config = [
            'url'     => $url,
            'credit'  => $credit,
            'maxZoom' => max(2, min(18, (int) $params->get('max_zoom', 14))),
            'cluster' => (bool) $params->get('cluster', 1),
            'wheel'   => (bool) $params->get('wheel', 0),
            'places'  => [],
        ];

        foreach ($places as $place) {
            $config['places'][] = [
                'lat'      => $place->lat,
                'lng'      => $place->lng,
                'title'    => $place->title,
                'link'     => $place->link,
                'image'    => (int) $params->get('show_image', 1) ? $place->image : '',
                'category' => (int) $params->get('show_category', 1) ? $place->category : '',
                'address'  => (int) $params->get('show_address', 1) ? $place->address : '',
                'cats'     => array_keys($place->categories),
            ];
        }

        return $config;
    }
}
