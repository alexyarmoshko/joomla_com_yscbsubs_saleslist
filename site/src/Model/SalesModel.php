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
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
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
class SalesModel extends BaseDatabaseModel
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
    private const PAYMENT_STATUS_COMPLETED = 'Completed';

    /**
     * The rows to report.
     *
     * Returns an empty array when the menu item names no plans, so a half-configured
     * menu item shows "no plans selected" rather than the entire sales history.
     *
     * @return  array  Row objects, each carrying a decoded `planoptions` array.
     *
     * @throws  \InvalidArgumentException  When the configured period cannot be interpreted.
     */
    public function getItems(): array
    {
        $params  = Factory::getApplication()->getParams();
        $planIds = $this->getPlanIds($params);

        if ($planIds === []) {
            return [];
        }

        // Both boundaries are computed here rather than in SQL: the database session
        // clock is not guaranteed to be the clock payment_date is stored on, so NOW()
        // and friends would compare against a different timezone. See the ADR entry
        // "Compare dates against UTC computed in PHP, never SQL NOW()".
        [$from, $to] = $this->getPeriodBounds($params);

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
                $db->quoteName('u.email'),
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

        $query->whereIn($db->quoteName('m.plan_id'), $planIds);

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

        // The trailing `m.id` is not decoration: it makes the order total. Plan ordering
        // keeps each item's rows contiguous so the layout can group them in one pass.
        $query->order(
            [
                $db->quoteName('p.ordering') . ' ASC',
                $db->quoteName('p.name') . ' ASC',
                $db->quoteName('m.payment_date') . ' ASC',
                $db->quoteName('m.id') . ' ASC',
            ]
        );

        $db->setQuery($query);

        $rows = $db->loadObjectList();

        if (!\is_array($rows)) {
            return [];
        }

        foreach ($rows as $row) {
            $row->planoptions = $this->decodeOptions($row->integrations);
            $row->optionlines = OptionsHelper::resolveOptionLines(
                $row->planoptions,
                $row->plan_integrations === null ? null : (string) $row->plan_integrations
            );

            // Plan definitions can be much larger than the chosen values. The layout
            // receives only the resolved lines it needs, not the bulky source JSON.
            unset($row->plan_integrations);
        }

        return $rows;
    }

    /**
     * The merchandise plan ids the menu item names.
     *
     * @param   Registry  $params  The merged component and menu item parameters.
     *
     * @return  array  Positive integer plan ids, deduplicated.
     */
    private function getPlanIds(Registry $params): array
    {
        $configured = $params->get('plan_ids', []);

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
     * The period as two bound values, or null on an unbounded side.
     *
     * Both parameters are **inclusive dates**, which is how an administrator reads a
     * field labelled "to". `from` becomes midnight of that day; `to` becomes midnight of
     * the day *after* it, still compared with `<`. Adding a day rather than reaching for
     * 23:59:59 matters because payment dates carry a real time, and a 23:59:59 bound
     * would silently lose anything in the final second.
     *
     * @param   Registry  $params  The merged component and menu item parameters.
     *
     * @return  array{0: ?string, 1: ?string}  [from, to] as `Y-m-d H:i:s` UTC, or null.
     *
     * @throws  \InvalidArgumentException  When a boundary cannot be parsed or the two are reversed.
     */
    private function getPeriodBounds(Registry $params): array
    {
        $rawFrom = trim((string) $params->get('period_from', ''));
        $rawTo   = trim((string) $params->get('period_to', ''));

        if ($rawFrom !== '' && $rawTo !== '' && $rawTo < $rawFrom) {
            throw new \InvalidArgumentException(Text::_('COM_YSCBSUBS_SALESLIST_ERROR_BAD_PERIOD'));
        }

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
