<?php

/**
 * YakShaver CBSubs Sales List — component class
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Administrator
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Psr\Container\ContainerInterface;

/**
 * Component class for com_yscbsubs_saleslist.
 *
 * The component ships no administrator views; this class exists so the MVC factory
 * registered in admin/services/provider.php has a component to attach itself to.
 */
class YsCbSubsSalesListComponent extends MVCComponent implements BootableExtensionInterface
{
    /**
     * Boot the extension.
     *
     * @param   ContainerInterface  $container  The container
     *
     * @return  void
     */
    public function boot(ContainerInterface $container): void
    {
        // Nothing to boot: the component links against no third-party code.
    }
}
