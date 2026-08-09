<?php

/**
 * YakShaver CBSubs Sales List — plan option columns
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

use Joomla\Registry\Registry;

/**
 * Turns the option keys found in the sold rows into the report's option columns.
 *
 * Option sets are not uniform, not even within one plan, so the report cannot have
 * fixed colour/size/logo columns — see docs/yscbsubs_saleslist_adr.md, "Decode plan
 * options in PHP, not in SQL".
 */
class OptionsHelper
{
    /**
     * The option columns to render, in order.
     *
     * The union of keys across all rows, ordered by first appearance. That is
     * deterministic only because the model's ORDER BY is total, so the two belong
     * together: changing one without the other lets columns reorder between two runs
     * over identical data.
     *
     * @param   array     $rows    Row objects from SalesModel::getItems().
     * @param   Registry  $params  The merged component and menu item parameters.
     *
     * @return  array  Option key to display label.
     */
    public static function columns(array $rows, Registry $params): array
    {
        $overrides = self::labelOverrides($params);
        $columns   = [];

        foreach ($rows as $row) {
            if (!isset($row->planoptions) || !\is_array($row->planoptions)) {
                continue;
            }

            foreach (array_keys($row->planoptions) as $key) {
                $key = (string) $key;

                if ($key === '' || isset($columns[$key])) {
                    continue;
                }

                $columns[$key] = $overrides[$key] ?? ucfirst(str_replace('_', ' ', $key));
            }
        }

        return $columns;
    }

    /**
     * One row's value for one option column.
     *
     * @param   object  $row  A row object from SalesModel::getItems().
     * @param   string  $key  The option key.
     *
     * @return  ?string  The sold value, or null when this row did not carry the option.
     */
    public static function value(object $row, string $key): ?string
    {
        if (!isset($row->planoptions) || !\is_array($row->planoptions)) {
            return null;
        }

        if (!isset($row->planoptions[$key])) {
            return null;
        }

        return (string) $row->planoptions[$key];
    }

    /**
     * The administrator's option key to label map, if any.
     *
     * The `option_labels` subform arrives as a list of rows each carrying a `key` and a
     * `label`, as either objects or arrays depending on how the Registry was built.
     *
     * @param   Registry  $params  The merged component and menu item parameters.
     *
     * @return  array  Option key to label, skipping incomplete rows.
     */
    private static function labelOverrides(Registry $params): array
    {
        $configured = $params->get('option_labels', []);

        if (\is_object($configured)) {
            $configured = get_object_vars($configured);
        }

        if (!\is_array($configured)) {
            return [];
        }

        $overrides = [];

        foreach ($configured as $entry) {
            if (\is_object($entry)) {
                $entry = get_object_vars($entry);
            }

            if (!\is_array($entry)) {
                continue;
            }

            $key   = isset($entry['key']) ? trim((string) $entry['key']) : '';
            $label = isset($entry['label']) ? trim((string) $entry['label']) : '';

            if ($key === '' || $label === '') {
                continue;
            }

            $overrides[$key] = $label;
        }

        return $overrides;
    }
}
