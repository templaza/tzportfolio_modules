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

namespace TemPlaza\Component\TZ_Portfolio\Module\Map\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

/**
 * Dispatcher of mod_tz_portfolio_map.
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data, or false when no project has a place.
     *
     * @return  array|false
     */
    protected function getLayoutData()
    {
        if (!ComponentHelper::isEnabled('com_tz_portfolio')) {
            return false;
        }

        // Defines the constants and namespaces of TZ Portfolio
        $this->getApplication()->bootComponent('com_tz_portfolio');

        $data   = parent::getLayoutData();
        $helper = $this->getHelperFactory()->getHelper('MapHelper');
        $places = $helper->getPlaces($data['params'], $this->getApplication());

        if (!$places) {
            return false;
        }

        $data['places']     = $places;
        $data['categories'] = $helper->getCategories($places);
        $data['config']     = $helper->getConfig($data['params'], $places);

        return $data;
    }
}
