<?php

/**
 * YakShaver CBSubs Sales List — service provider
 *
 * A Joomla component registers once, for both client sides; this is the only
 * provider file in the extension.
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Administrator
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use YakShaver\Component\YsCbSubsSalesList\Administrator\Extension\YsCbSubsSalesListComponent;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\YakShaver\\Component\\YsCbSubsSalesList'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\YakShaver\\Component\\YsCbSubsSalesList'));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new YsCbSubsSalesListComponent($container->get(ComponentDispatcherFactoryInterface::class));

                $component->setMVCFactory($container->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
