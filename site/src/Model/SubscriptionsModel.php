<?php

/**
 * YakShaver CBSubs Sales List — subscription sales model
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Site\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

/**
 * Reads completed CBSubs subscription sales for the plans and period a menu item names.
 *
 * One row is one subscription item in a completed payment basket, so a renewal the member
 * pays for has its own row. The subscription's current status is deliberately not
 * consulted: an expired membership was still a sale.
 */
class SubscriptionsModel extends SalesModel
{
    /**
     * CBSubs payment reasons and the language key naming each.
     *
     * @var  array<string, string>
     */
    private const REASONS = [
        'N' => 'COM_YSCBSUBS_SALESLIST_TYPE_NEW',
        'R' => 'COM_YSCBSUBS_SALESLIST_TYPE_RENEWAL',
        'U' => 'COM_YSCBSUBS_SALESLIST_TYPE_UPGRADE',
    ];

    /**
     * The orders a viewer may choose, as `list[fullordering]` values; the first is the default.
     *
     * @var  string[]
     */
    private const SORTS = [
        'b.time_completed ASC',
        'b.time_completed DESC',
        'u.name ASC',
        'u.name DESC',
    ];

    /**
     * The list query's plan id, amount and currency columns, in that order.
     *
     * @var  string[]
     */
    protected array $totalColumns = ['i.plan_id', 'i.rate', 'i.currency'];

    /**
     * Constructor.
     *
     * @param   array                 $config   Model configuration.
     * @param   ?MVCFactoryInterface  $factory  MVC factory.
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['plan_ids', 'period_from', 'period_to', 'reason'];
        }

        parent::__construct($config, $factory);
    }

    /**
     * Populate list state, then drop a type CBSubs does not define and an unknown sort.
     *
     * @param   string  $ordering   Default ordering column.
     * @param   string  $direction  Default ordering direction.
     *
     * @return  void
     */
    protected function populateState($ordering = 'b.time_completed', $direction = 'ASC'): void
    {
        parent::populateState($ordering, $direction);

        $reason = $this->state->get('filter.reason');

        $this->setState('filter.reason', \is_string($reason) && isset(self::REASONS[$reason]) ? $reason : '');

        // Read as sent, not as core parsed it: core replaces only the invalid half of a pair.
        $list = (array) Factory::getApplication()->getUserState($this->context . '.list', []);
        $sort = $list['fullordering'] ?? null;

        if (!\in_array($sort, self::SORTS, true)) {
            $sort = self::SORTS[0];
        }

        [$column, $direction] = explode(' ', $sort);

        $this->setState('list.ordering', $column);
        $this->setState('list.direction', $direction);
    }

    /**
     * Include the type filter in Joomla's list cache key.
     *
     * @param   string  $id  Existing cache-key suffix.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . (string) $this->getState('filter.reason', ''));
    }

    /**
     * Build the viewer filter form, including the effective type.
     *
     * @param   array  $data      Form data.
     * @param   bool   $loadData  Whether to load model state.
     *
     * @return  \Joomla\CMS\Form\Form|null
     */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form = parent::getFilterForm($data, $loadData);

        $form?->setValue('reason', 'filter', $this->getState('filter.reason', ''));

        return $form;
    }

    /**
     * Build the filtered, ordered subscription sales query.
     *
     * @return  QueryInterface
     *
     * @throws  \InvalidArgumentException  When the effective period cannot be interpreted.
     */
    protected function getListQuery(): QueryInterface
    {
        $planIds     = (array) $this->getState('filter.plan_ids', []);
        $reason      = (string) $this->getState('filter.reason', '');
        [$from, $to] = $this->getPeriodBounds();

        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select(
            [
                $db->quoteName('i.id'),
                $db->quoteName('i.plan_id'),
                $db->quoteName('i.reason'),
                $db->quoteName('i.rate', 'amount'),
                $db->quoteName('i.currency'),
                $db->quoteName('i.stop_date'),
                $db->quoteName('b.time_completed', 'payment_date'),
                $db->quoteName('b.invoice'),
                $db->quoteName('p.name', 'plan_name'),
                $db->quoteName('u.name', 'full_name'),
            ]
        )
            ->from($db->quoteName('#__cbsubs_payment_items', 'i'))
            ->join(
                'INNER',
                $db->quoteName('#__cbsubs_payment_baskets', 'b'),
                $db->quoteName('b.id') . ' = ' . $db->quoteName('i.payment_basket_id')
            )
            // LEFT, so that deleting a plan or a user does not take the sale with it.
            ->join(
                'LEFT',
                $db->quoteName('#__cbsubs_plans', 'p'),
                $db->quoteName('p.id') . ' = ' . $db->quoteName('i.plan_id')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__users', 'u'),
                $db->quoteName('u.id') . ' = ' . $db->quoteName('b.user_id')
            );

        $itemType      = 'usersubscription';
        $paymentStatus = self::PAYMENT_STATUS_COMPLETED;

        $query->where($db->quoteName('i.item_type') . ' = :itemtype')
            ->bind(':itemtype', $itemType, ParameterType::STRING)
            ->where($db->quoteName('b.payment_status') . ' = :paystatus')
            ->bind(':paystatus', $paymentStatus, ParameterType::STRING);

        if ($planIds === []) {
            $query->where('1 = 0');
        } else {
            $query->whereIn($db->quoteName('i.plan_id'), $planIds);
        }

        if ($reason !== '') {
            $query->where($db->quoteName('i.reason') . ' = :reason')
                ->bind(':reason', $reason, ParameterType::STRING);
        }

        if ($from !== null) {
            $query->where($db->quoteName('b.time_completed') . ' >= :from')
                ->bind(':from', $from, ParameterType::STRING);
        }

        if ($to !== null) {
            $query->where($db->quoteName('b.time_completed') . ' < :to')
                ->bind(':to', $to, ParameterType::STRING);
        }

        // populateState() allows only the columns and directions in SORTS.
        $column    = (string) $this->getState('list.ordering');
        $direction = (string) $this->getState('list.direction');

        // Plan first, whatever the viewer sorts by, so each plan's rows stay together.
        $order = [
            $db->quoteName('p.ordering') . ' ASC',
            $db->quoteName('p.name') . ' ASC',
            $db->quoteName('i.plan_id') . ' ASC',
        ];

        if ($column === 'u.name') {
            // A deleted user has no name to sort by, so goes last in both directions.
            $order[] = 'COALESCE(' . $db->quoteName('u.name') . ", '') = '' ASC";
            $order[] = $db->quoteName('u.name') . ' ' . $direction;
            $order[] = $db->quoteName('b.time_completed') . ' ASC';
        } else {
            $order[] = $db->quoteName('b.time_completed') . ' ' . $direction;
        }

        // The id makes the order total, so paging cannot show or skip a row twice.
        $order[] = $db->quoteName('i.id') . ' ASC';

        $query->order($order);

        return $query;
    }

    /**
     * Add the type's language key to one row.
     *
     * @param   object  $row  The row, changed in place.
     *
     * @return  void
     */
    protected function prepareRow(object $row): void
    {
        $row->type_key = self::REASONS[$row->reason] ?? '';
    }
}
