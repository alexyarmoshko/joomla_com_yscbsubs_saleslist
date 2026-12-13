<?php

/**
 * YakShaver CBSubs Sales List — sales model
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
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Joomla\Registry\Registry;
use YakShaver\Component\YsCbSubsSalesList\Site\Helper\OptionsHelper;

/**
 * Reads completed CBSubs merchandise sales for the plans and period a menu item names.
 *
 * Every row this model returns is a completed, paid sale. The two status conditions are
 * part of the query and are deliberately not parameters, so no caller can widen them —
 * see docs/yscbsubs_saleslist_adr.md, "Offer only published plans, and report only
 * completed sales".
 */
class SalesModel extends ListModel
{
    /**
     * Merchandise records that are neither cancelled nor refunded.
     *
     * @var  string
     */
    private const MERCHANDISE_STATUS_ACTIVE = 'A';

    /**
     * The only payment basket state this report counts as a sale.
     *
     * @var  string
     */
    protected const PAYMENT_STATUS_COMPLETED = 'Completed';

    /**
     * The list query's plan id, amount and currency columns, in that order.
     *
     * @var  string[]
     */
    protected array $totalColumns = ['m.plan_id', 'm.amount', 'm.currency'];

    /**
     * Constructor.
     *
     * @param   array                 $config   Model configuration.
     * @param   ?MVCFactoryInterface  $factory  MVC factory.
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['plan_ids', 'period_from', 'period_to'];
        }

        parent::__construct($config, $factory);
    }

    /**
     * Populate list state, then constrain viewer filters to the menu item.
     *
     * @param   string  $ordering   Default ordering column.
     * @param   string  $direction  Default ordering direction.
     *
     * @return  void
     */
    protected function populateState($ordering = 'm.payment_date', $direction = 'ASC'): void
    {
        $app = Factory::getApplication();

        // Keep saved list state separate for each report menu item. Direct requests
        // without an Itemid share the safe, separately constrained `.0` context.
        $this->context .= '.' . $app->getInput()->getInt('Itemid');

        parent::populateState($ordering, $direction);

        // Joomla's pagination footer submits the legacy `limit` field even when
        // this list already has modern `list` state in the session.
        $input = $app->getInput();

        if ($input->get('limit', null, 'raw') !== null) {
            $limit = max(0, $input->getInt('limit'));
            $list  = (array) $app->getUserState($this->context . '.list', []);

            $list['limit'] = $limit;

            $this->setState('list.limit', $limit);
            $app->setUserState('global.list.limit', $limit);
            $app->setUserState($this->context . '.list', $list);
        }

        $startName = $input->get('limitstart', null, 'raw') !== null ? 'limitstart' : 'start';

        if ($input->get($startName, null, 'raw') !== null) {
            $limit = (int) $this->state->get('list.limit', 0);
            $start = max(0, $input->getInt($startName));

            $this->setState('list.start', $limit > 0 ? (int) floor($start / $limit) * $limit : 0);
        }

        $params     = $app->getParams();
        $allowedIds = $this->getPlanIds($params);
        $selected   = $this->state->get('filter.plan_ids');

        if ($selected === null || $selected === '' || $selected === []) {
            $selectedIds = $allowedIds;
        } else {
            $selectedIds = array_values(array_intersect($allowedIds, $this->normalisePlanIds($selected)));
        }

        $this->setState('filter.plan_ids', $selectedIds);

        foreach (['period_from', 'period_to'] as $name) {
            $value = trim((string) $this->state->get('filter.' . $name, ''));

            if ($value === '') {
                $value = trim((string) $params->get($name, ''));
            }

            $this->setState('filter.' . $name, $value);
        }
    }

    /**
     * Include viewer filters in Joomla's list cache key.
     *
     * @param   string  $id  Existing cache-key suffix.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        $id .= ':' . implode(',', (array) $this->getState('filter.plan_ids', []));
        $id .= ':' . (string) $this->getState('filter.period_from', '');
        $id .= ':' . (string) $this->getState('filter.period_to', '');

        return parent::getStoreId($id);
    }

    /**
     * Build the viewer filter form from the effective state and allowed plans.
     *
     * @param   array  $data      Form data.
     * @param   bool   $loadData  Whether to load model state.
     *
     * @return  \Joomla\CMS\Form\Form|null
     */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form = parent::getFilterForm($data, $loadData);

        if ($form === null) {
            return null;
        }

        $form->setValue('plan_ids', 'filter', $this->getState('filter.plan_ids', []));
        $form->setValue('period_from', 'filter', $this->getState('filter.period_from', ''));
        $form->setValue('period_to', 'filter', $this->getState('filter.period_to', ''));

        $field = $form->getField('plan_ids', 'filter');

        if ($field instanceof ListField) {
            foreach ($this->getAllowedPlanOptions() as $value => $label) {
                $field->addOption($label, ['value' => (string) $value]);
            }
        }

        return $form;
    }

    /**
     * Build the filtered, ordered sales query used by Joomla's list model.
     *
     * @return  QueryInterface
     *
     * @throws  \InvalidArgumentException  When the effective period cannot be interpreted.
     */
    protected function getListQuery(): QueryInterface
    {
        $planIds = (array) $this->getState('filter.plan_ids', []);

        // Both boundaries are computed here rather than in SQL: the database session
        // clock is not guaranteed to be the clock payment_date is stored on, so NOW()
        // and friends would compare against a different timezone. See the ADR entry
        // "Compare dates against UTC computed in PHP, never SQL NOW()".
        [$from, $to] = $this->getPeriodBounds();

        $db    = $this->getDatabase();
        $query = $db->getQuery(true);

        $query->select(
            [
                $db->quoteName('m.id'),
                $db->quoteName('m.plan_id'),
                $db->quoteName('m.status'),
                $db->quoteName('m.amount'),
                $db->quoteName('m.currency'),
                $db->quoteName('m.payment_date'),
                $db->quoteName('m.integrations'),
                $db->quoteName('p.name', 'plan_name'),
                $db->quoteName('p.ordering', 'plan_ordering'),
                $db->quoteName('p.integrations', 'plan_integrations'),
                $db->quoteName('u.id', 'user_id'),
                $db->quoteName('u.username'),
                $db->quoteName('u.name', 'full_name'),
                $db->quoteName('pi.artnum'),
                'TRIM(' . $db->quoteName('pi.description') . ') AS ' . $db->quoteName('item_description'),
                $db->quoteName('b.id', 'basket_id'),
                $db->quoteName('b.payment_status'),
                $db->quoteName('b.invoice'),
            ]
        )
            ->from($db->quoteName('#__cbsubs_merchandises', 'm'));

        // Every join is a LEFT join. A hard-deleted plan must not take its historic
        // sales out of the report with it; the layout renders the missing name instead.
        $query->join(
            'LEFT',
            $db->quoteName('#__cbsubs_plans', 'p'),
            $db->quoteName('p.id') . ' = ' . $db->quoteName('m.plan_id')
        );

        // The schema permits several payment items per merchandise record. Picking the
        // lowest id makes one-row-per-merchandise a property of the query rather than of
        // the data that happens to be there today.
        $itemType = 'merchandise';
        $subQuery = $db->getQuery(true)
            ->select('MIN(' . $db->quoteName('pi2.id') . ')')
            ->from($db->quoteName('#__cbsubs_payment_items', 'pi2'))
            ->where($db->quoteName('pi2.subscription_id') . ' = ' . $db->quoteName('m.id'))
            ->where($db->quoteName('pi2.item_type') . ' = :itemtype');

        $query->join(
            'LEFT',
            $db->quoteName('#__cbsubs_payment_items', 'pi'),
            $db->quoteName('pi.id') . ' = (' . (string) $subQuery . ')'
        )
            ->bind(':itemtype', $itemType, ParameterType::STRING);

        $query->join(
            'LEFT',
            $db->quoteName('#__cbsubs_payment_baskets', 'b'),
            $db->quoteName('b.id') . ' = ' . $db->quoteName('pi.payment_basket_id')
        );

        $query->join(
            'LEFT',
            $db->quoteName('#__users', 'u'),
            $db->quoteName('u.id') . ' = ' . $db->quoteName('m.user_id')
        );

        if ($planIds === []) {
            // A half-configured menu item or an invalid requested subset must never
            // fall through to the full sales history.
            $query->where('1 = 0');
        } else {
            $query->whereIn($db->quoteName('m.plan_id'), $planIds);
        }

        // Fixed, not configurable. `b.payment_status` compares a column from a
        // LEFT-joined table, so this also excludes merchandise records with no payment
        // item at all — they have no completed payment, so they are not sales here.
        $merchandiseStatus = self::MERCHANDISE_STATUS_ACTIVE;
        $paymentStatus     = self::PAYMENT_STATUS_COMPLETED;

        $query->where($db->quoteName('m.status') . ' = :merchstatus')
            ->bind(':merchstatus', $merchandiseStatus, ParameterType::STRING)
            ->where($db->quoteName('b.payment_status') . ' = :paystatus')
            ->bind(':paystatus', $paymentStatus, ParameterType::STRING);

        if ($from !== null) {
            $query->where($db->quoteName('m.payment_date') . ' >= :from')
                ->bind(':from', $from, ParameterType::STRING);
        }

        if ($to !== null) {
            $query->where($db->quoteName('m.payment_date') . ' < :to')
                ->bind(':to', $to, ParameterType::STRING);
        }

        // The order is fixed, and no request value reaches it. Plan order is primary, with
        // the plan id keeping plans that share a name apart, so each subtotal's rows stay
        // together; the trailing id makes the order
        // total, so pagination cannot show or skip a row twice.
        $query->order(
            [
                $db->quoteName('p.ordering') . ' ASC',
                $db->quoteName('p.name') . ' ASC',
                $db->quoteName('m.plan_id') . ' ASC',
                $db->quoteName('m.payment_date') . ' ASC',
                $db->quoteName('m.id') . ' ASC',
            ]
        );

        return $query;
    }

    /**
     * The current page of sales, with CBSubs option JSON resolved for display.
     *
     * @return  array  Row objects, each carrying `item_name`, `planoptions` and `optionlines`.
     *
     * @throws  \InvalidArgumentException  When the effective period cannot be interpreted.
     */
    public function getItems(): array
    {
        $rows = parent::getItems();

        if (!\is_array($rows)) {
            return [];
        }

        foreach ($rows as $row) {
            $this->prepareRow($row);
        }

        return $rows;
    }

    /**
     * Subtotals and total for the whole filtered list, whichever page is shown.
     *
     * @return  array  As OptionsHelper::totals() returns it.
     *
     * @throws  \InvalidArgumentException  When the effective period cannot be interpreted.
     */
    public function getTotals(): array
    {
        $db    = $this->getDatabase();
        $query = $this->getListQuery();

        // Same joins, conditions and order as the list, but only the columns the sums need.
        $query->clear('select')
            ->select($db->quoteName($this->totalColumns, ['plan_id', 'amount', 'currency']));

        return OptionsHelper::totals($db->setQuery($query)->loadObjectList());
    }

    /**
     * Add what the layout needs to one row.
     *
     * @param   object  $row  The row, changed in place.
     *
     * @return  void
     */
    protected function prepareRow(object $row): void
    {
        $row->item_name   = $this->itemName(
            (string) ($row->item_description ?? ''),
            (string) ($row->plan_name ?? '')
        );
        $row->planoptions = $this->decodeOptions($row->integrations);
        $row->optionlines = OptionsHelper::resolveOptionLines(
            $row->planoptions,
            $row->plan_integrations === null ? null : (string) $row->plan_integrations
        );

        // Plan definitions can be much larger than the chosen values. The layout
        // receives only the resolved lines it needs, not the bulky source JSON.
        unset($row->plan_integrations);
    }

    /**
     * The item's own name, without the buyer CBSubs appends to it.
     *
     * CBSubs writes the payment item's description as "<plan name> for <buyer>", using the
     * buyer's name as it stood when the basket was created. The report already has a column
     * for the buyer, so the suffix is noise here — but it is only removed when the
     * description really does begin with the current plan name, so a description this does
     * not recognise is shown whole rather than cut at a guess.
     *
     * @param   string  $description  The trimmed payment item description.
     * @param   string  $planName     The plan's current name.
     *
     * @return  string
     */
    private function itemName(string $description, string $planName): string
    {
        if ($planName !== '' && str_starts_with($description, $planName . ' for ')) {
            return $planName;
        }

        return $description;
    }

    /**
     * The plan ids the menu item names.
     *
     * @param   Registry  $params  The merged component and menu item parameters.
     *
     * @return  array  Positive integer plan ids, deduplicated.
     */
    private function getPlanIds(Registry $params): array
    {
        return $this->normalisePlanIds($params->get('plan_ids', []));
    }

    /**
     * Positive integer plan ids, deduplicated in their configured order.
     *
     * @param   mixed  $configured  Scalar or array form value.
     *
     * @return  array<int, int>
     */
    private function normalisePlanIds($configured): array
    {
        if (!\is_array($configured)) {
            $configured = $configured === '' || $configured === null ? [] : [$configured];
        }

        $planIds = [];

        foreach ($configured as $planId) {
            $planId = (int) $planId;

            if ($planId > 0) {
                $planIds[$planId] = $planId;
            }
        }

        return array_values($planIds);
    }

    /**
     * Labels for only the plans stored on the active menu item.
     *
     * @return  array<int, string>  Plan id to display label.
     */
    private function getAllowedPlanOptions(): array
    {
        $planIds = $this->getPlanIds(Factory::getApplication()->getParams());

        if ($planIds === []) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('name')])
            ->from($db->quoteName('#__cbsubs_plans'))
            ->whereIn($db->quoteName('id'), $planIds)
            ->order([$db->quoteName('ordering') . ' ASC', $db->quoteName('name') . ' ASC']);

        $db->setQuery($query);

        $existing = $db->loadObjectList('id');
        $options  = [];

        if (\is_array($existing)) {
            foreach ($existing as $id => $plan) {
                $options[(int) $id] = (string) $plan->name;
            }
        }

        foreach ($planIds as $planId) {
            if (!isset($options[$planId])) {
                $options[$planId] = Text::_('COM_YSCBSUBS_SALESLIST_PLAN_DELETED') . ' #' . $planId;
            }
        }

        return $options;
    }

    /**
     * The period as two bound values, or null on an unbounded side.
     *
     * Both parameters are **inclusive dates**, which is how an administrator reads a
     * field labelled "to". `from` becomes midnight of that day; `to` becomes midnight of
     * the day *after* it, still compared with `<`. Adding a day rather than reaching for
     * 23:59:59 matters because payment dates carry a real time, and a 23:59:59 bound
     * would silently lose anything in the final second.
     *
     * @return  array{0: ?string, 1: ?string}  [from, to] as `Y-m-d H:i:s` UTC, or null.
     *
     * @throws  \InvalidArgumentException  When a boundary cannot be parsed or the two are reversed.
     */
    protected function getPeriodBounds(): array
    {
        $params      = Factory::getApplication()->getParams();
        $allowedFrom = trim((string) $params->get('period_from', ''));
        $allowedTo   = trim((string) $params->get('period_to', ''));
        $rawFrom     = trim((string) $this->getState('filter.period_from', ''));
        $rawTo       = trim((string) $this->getState('filter.period_to', ''));

        // Validate every configured and requested value before lexical comparison.
        foreach ([$allowedFrom, $allowedTo, $rawFrom, $rawTo] as $boundary) {
            if ($boundary !== '') {
                $this->toUtcMidnight($boundary);
            }
        }

        if ($allowedFrom !== '' && ($rawFrom === '' || $rawFrom < $allowedFrom)) {
            $rawFrom = $allowedFrom;
        }

        if ($allowedTo !== '' && ($rawTo === '' || $rawTo > $allowedTo)) {
            $rawTo = $allowedTo;
        }

        if ($rawFrom !== '' && $rawTo !== '' && $rawTo < $rawFrom) {
            throw new \InvalidArgumentException(Text::_('COM_YSCBSUBS_SALESLIST_ERROR_BAD_PERIOD'));
        }

        $this->setState('filter.period_from', $rawFrom);
        $this->setState('filter.period_to', $rawTo);

        $from = $rawFrom === '' ? null : $this->toUtcMidnight($rawFrom)->format('Y-m-d H:i:s');
        $to   = $rawTo === '' ? null : $this->toUtcMidnight($rawTo)->modify('+1 day')->format('Y-m-d H:i:s');

        return [$from, $to];
    }

    /**
     * One inclusive `Y-m-d` parameter as midnight UTC.
     *
     * @param   string  $date  The date as the calendar field stores it.
     *
     * @return  \Joomla\CMS\Date\Date
     *
     * @throws  \InvalidArgumentException  When the value is not a calendar date this can trust.
     */
    private function toUtcMidnight(string $date): \Joomla\CMS\Date\Date
    {
        // Refuse anything that is not exactly what the `%Y-%m-%d` calendar field emits.
        // Date would happily interpret "next tuesday" or "0000-00-00" into a boundary
        // nobody configured.
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new \InvalidArgumentException(Text::_('COM_YSCBSUBS_SALESLIST_ERROR_BAD_PERIOD'));
        }

        try {
            $parsed = Factory::getDate($date . ' 00:00:00', 'UTC');
        } catch (\Exception $e) {
            throw new \InvalidArgumentException(Text::_('COM_YSCBSUBS_SALESLIST_ERROR_BAD_PERIOD'), 0, $e);
        }

        // A syntactically valid but impossible date such as 2026-02-31 rolls forward
        // rather than failing, which would silently shift the boundary.
        if ($parsed->format('Y-m-d', true) !== $date) {
            throw new \InvalidArgumentException(Text::_('COM_YSCBSUBS_SALESLIST_ERROR_BAD_PERIOD'));
        }

        return $parsed;
    }

    /**
     * The buyer's chosen options for one row.
     *
     * Each option is stored as an array and the sold value is element zero. Which options
     * are present varies by plan and by row, and a row may carry none at all.
     *
     * @param   ?string  $integrations  The raw `integrations` column.
     *
     * @return  array  Option key to scalar value; empty when absent or malformed.
     */
    private function decodeOptions(?string $integrations): array
    {
        if ($integrations === null || trim($integrations) === '') {
            return [];
        }

        $decoded = json_decode($integrations, true);

        if (!\is_array($decoded) || !isset($decoded['planoptions']) || !\is_array($decoded['planoptions'])) {
            return [];
        }

        $options = [];

        foreach ($decoded['planoptions'] as $key => $value) {
            if (\is_array($value)) {
                $value = $value === [] ? null : reset($value);
            }

            if ($value === null || \is_array($value) || \is_object($value)) {
                continue;
            }

            $options[(string) $key] = (string) $value;
        }

        return $options;
    }
}
