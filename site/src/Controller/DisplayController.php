<?php

/**
 * YakShaver CBSubs Sales List — front-end display controller
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Default controller.
 *
 * Deliberately behaviourless: the milestone builds exactly one view class and no
 * controller tasks, so there is no second executable endpoint that could render report
 * data without passing the access check in HtmlView::display().
 */
class DisplayController extends BaseController
{
    /**
     * The default view.
     *
     * @var    string
     */
    protected $default_view = 'sales';
}
