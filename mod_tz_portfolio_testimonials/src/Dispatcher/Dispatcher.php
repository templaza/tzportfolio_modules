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

namespace TemPlaza\Component\TZ_Portfolio\Module\Testimonials\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Site\Helper\TestimonialsHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * Dispatcher of mod_tz_portfolio_testimonials. The add-on Testimonials of TZ Portfolio has the data and the markup.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    /**
     * Returns the layout data, or false when there is nothing to show.
     *
     * @return  array|false
     */
    protected function getLayoutData()
    {
        if (!ComponentHelper::isEnabled('com_tz_portfolio')) {
            return false;
        }

        // Defines the constants and namespaces of TZ Portfolio, then those of the add-on
        $this->getApplication()->bootComponent('com_tz_portfolio');
        AddonHelper::importPlugin('content', 'testimonials');

        if (!class_exists(TestimonialsHelper::class) || !TestimonialsHelper::addon()) {
            return false;
        }

        $data   = parent::getLayoutData();
        $params = $data['params'];
        $items  = TestimonialsHelper::items([
            'featured' => $params->get('source', 'all') === 'featured',
            'order'    => (string) $params->get('order', 'ordering'),
            'limit'    => (int) $params->get('limit', 6),
        ]);

        if (!$items) {
            return false;
        }

        if ((int) $params->get('show_project', 1)) {
            TestimonialsHelper::addProjects($items);
        }

        $data['html'] = TestimonialsHelper::render($items, [
            'style'   => (string) $params->get('display_style', 'carousel'),
            'columns' => (int) $params->get('columns', 3),
            'rating'  => (int) $params->get('show_rating', 1),
        ]);

        return $data;
    }
}
