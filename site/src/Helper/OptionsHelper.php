<?php

/**
 * YakShaver CBSubs Sales List — report option and total helpers
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Site\Helper;

\defined('_JEXEC') or die;

/**
 * Resolves sold option values for display and totals the report by currency.
 *
 * Option definitions are read as plain JSON rather than through CBSubs' object model,
 * keeping this component independent of CBSubs internals while matching its invoices.
 */
class OptionsHelper
{
    /**
     * Symbols for the currency codes CBSubs records, keyed by ISO 4217 code.
     *
     * Anything absent renders with the fallback symbol below, which is the reporting
     * convention the report's owner asked for rather than a claim about the currency.
     *
     * @var  array<string, string>
     */
    private const CURRENCY_SYMBOLS = [
        'EUR' => '€',
        'GBP' => '£',
        'USD' => '$',
        'JPY' => '¥',
    ];

    /**
     * The symbol used for any currency with no entry above.
     *
     * @var  string
     */
    private const CURRENCY_SYMBOL_FALLBACK = '$';

    /**
     * Resolve one row's sold values against its plan's option definitions.
     *
     * Defined options follow the plan's own order. Values left over after walking the
     * definitions are historic or otherwise unknown to the plan and retain their order
     * from the sold row.
     *
     * @param   array    $planoptions          Option key to sold value.
     * @param   ?string  $planIntegrationsJson  The plan's raw integrations JSON.
     *
     * @return  array<int, array{title: string, label: string}>  Ordered display lines.
     */
    public static function resolveOptionLines(array $planoptions, ?string $planIntegrationsJson): array
    {
        $remaining   = $planoptions;
        $optionLines = [];
        $definitions = [];

        if ($planIntegrationsJson !== null && trim($planIntegrationsJson) !== '') {
            $decoded = json_decode($planIntegrationsJson, true);

            if (\is_array($decoded) && isset($decoded['options_options']) && \is_array($decoded['options_options'])) {
                $definitions = $decoded['options_options'];
            }
        }

        // CBSubs may encode both this collection and its values collection as JSON
        // objects with non-contiguous numeric keys, so neither is indexed by position.
        foreach ((array) $definitions as $definition) {
            if (!\is_array($definition) || !isset($definition['name']) || !\is_scalar($definition['name'])) {
                continue;
            }

            $key = (string) $definition['name'];

            if (!array_key_exists($key, $remaining)) {
                continue;
            }

            $rawTitle = $definition['title'] ?? null;
            $title    = \is_scalar($rawTitle) && (string) $rawTitle !== ''
                ? (string) $rawTitle
                : self::fallbackTitle($key);
            $label    = self::resolveLabel((string) $remaining[$key], $definition['values'] ?? []);

            $optionLines[] = ['title' => $title, 'label' => $label];

            unset($remaining[$key]);
        }

        foreach ($remaining as $key => $label) {
            $key = (string) $key;

            if ($label === null || \is_array($label) || \is_object($label)) {
                continue;
            }

            $optionLines[] = [
                'title' => self::fallbackTitle($key),
                'label' => (string) $label,
            ];
        }

        return $optionLines;
    }

    /**
     * Totals for each contiguous plan group and for the full report.
     *
     * A plan can contain more than one currency, so every subtotal is a currency map
     * rather than a single number. The row count beside it is not per currency: it counts
     * the lines the group put on the page. Groups follow row order because the layout
     * breaks whenever the plan name changes.
     *
     * @param   array  $rows  Row objects from SalesModel::getItems().
     *
     * @return  array{
     *     groups: array<int, array{plan_name: string, count: int, currencies: array<string, float>}>,
     *     grand: array<string, float>,
     *     count: int
     * }
     */
    public static function totals(array $rows): array
    {
        $groups          = [];
        $grand           = [];
        $count           = 0;
        $currentPlanName = null;
        $groupIndex      = -1;

        foreach ($rows as $row) {
            if (!\is_object($row)) {
                continue;
            }

            $planName = (string) ($row->plan_name ?? '');

            if ($groupIndex < 0 || $planName !== $currentPlanName) {
                $groups[] = [
                    'plan_name' => $planName,
                    'count' => 0,
                    'currencies' => [],
                ];
                $groupIndex      = \count($groups) - 1;
                $currentPlanName = $planName;
            }

            $currency = (string) ($row->currency ?? '');
            $amount   = (float) ($row->amount ?? 0);

            $groups[$groupIndex]['count']++;
            $groups[$groupIndex]['currencies'][$currency] =
                ($groups[$groupIndex]['currencies'][$currency] ?? 0.0) + $amount;
            $grand[$currency] = ($grand[$currency] ?? 0.0) + $amount;
            $count++;
        }

        return ['groups' => $groups, 'grand' => $grand, 'count' => $count];
    }

    /**
     * One amount with its currency symbol in front of it.
     *
     * @param   float   $amount    The amount.
     * @param   string  $currency  The ISO 4217 code stored with the sale.
     *
     * @return  string
     */
    public static function formatAmount(float $amount, string $currency): string
    {
        $symbol = self::CURRENCY_SYMBOLS[strtoupper(trim($currency))] ?? self::CURRENCY_SYMBOL_FALLBACK;

        return $symbol . number_format($amount, 2);
    }

    /**
     * Resolve a sold value against one option definition's value collection.
     *
     * @param   string  $soldValue  The value stored with the merchandise row.
     * @param   mixed   $values     The definition's values collection.
     *
     * @return  string  The configured label, or the raw sold value when none matches.
     */
    private static function resolveLabel(string $soldValue, $values): string
    {
        foreach ((array) $values as $definition) {
            if (!\is_array($definition) || !array_key_exists('value', $definition)) {
                continue;
            }

            if (!\is_scalar($definition['value']) || (string) $definition['value'] !== $soldValue) {
                continue;
            }

            $label = $definition['label'] ?? null;

            return \is_scalar($label) ? (string) $label : $soldValue;
        }

        return $soldValue;
    }

    /**
     * A readable title when the plan no longer defines an option key.
     *
     * @param   string  $key  The raw option key.
     *
     * @return  string
     */
    private static function fallbackTitle(string $key): string
    {
        return ucfirst(str_replace('_', ' ', $key));
    }
}
