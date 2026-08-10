<?php

/**
 * YakShaver CBSubs Sales List — administrator display controller
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Administrator
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Sends the component's administrator entry point to Global Configuration.
 *
 * This component has no administrator screen: it owns no tables and its only
 * administrator-side surface is its Options. It still needs this controller, because
 * core reaches for one whether or not the component offers anything to display.
 * `Joomla\Component\Config\Administrator\Controller\ComponentController::save()` sends
 * Save & Close to `index.php?option=<component>` when no `return` was supplied — which
 * is the case when the Options were opened from Global Configuration's own sidebar — and
 * without a controller here that lands on "Invalid controller class: display" and a 404.
 *
 * Redirecting to Global Configuration makes Save & Close close back to where the
 * administrator started, and makes typing the component's administrator URL land on the
 * only thing it has.
 */
class DisplayController extends BaseController
{
    /**
     * Redirect rather than display; there is nothing here to render.
     *
     * @param   bool   $cachable   Ignored. Nothing is rendered, so nothing is cached.
     * @param   array  $urlparams  Ignored, for the same reason.
     *
     * @return  static
     */
    public function display($cachable = false, $urlparams = [])
    {
        $this->setRedirect(Route::_('index.php?option=com_config', false));

        return $this;
    }
}
