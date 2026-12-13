<?php

/**
 * YakShaver CBSubs Sales List — subscription sales view
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Site\View\Subscriptions;

\defined('_JEXEC') or die;

use YakShaver\Component\YsCbSubsSalesList\Site\View\Sales\HtmlView as SalesHtmlView;

/**
 * Renders the subscription sales report through the sales view, and so through its access
 * check.
 */
class HtmlView extends SalesHtmlView
{
    /**
     * Language key of the title used when the menu item sets none.
     *
     * @var  string
     */
    protected string $titleKey = 'COM_YSCBSUBS_SALESLIST_VIEW_SUBSCRIPTIONS_TITLE';
}
