<?php

/**
 * YakShaver CBSubs Sales List — report layout
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use YakShaver\Component\YsCbSubsSalesList\Site\Helper\OptionsHelper;

/** @var \YakShaver\Component\YsCbSubsSalesList\Site\View\Subscriptions\HtmlView $this */

$dateFormat = Text::_('DATE_FORMAT_LC4');
$noValue    = Text::_('COM_YSCBSUBS_SALESLIST_VALUE_NONE');

// Name, Type and Valid to are the three cells to the left of Paid; on a plan's total row and
// the grand total one cell spans all three and carries the label. The count goes in the last
// column of all, well away from the amount, so the two numbers cannot be read as a single
// figure.
$leadColumnCount = 3;
$columnCount     = 6;

// A list request must repeat the page size, or ListModel takes it to mean no limit. It must
// also ask for the first page, because ListModel keeps the current one.
$listUrl = fn (string $sort, array $filter = []): string => Route::_('index.php?' . http_build_query([
    'option' => 'com_yscbsubs_saleslist',
    'view' => 'subscriptions',
    'Itemid' => $this->itemId,
    'list' => ['fullordering' => $sort, 'limit' => (int) $this->state->get('list.limit')],
    'limitstart' => 0,
] + $filter));

$clearUrl = $listUrl('b.time_completed ASC', [
    'filter' => [
        'plan_ids' => '',
        'period_from' => '',
        'period_to' => '',
        'reason' => '',
    ],
]);

$sortColumn = (string) $this->state->get('list.ordering');
$sortAsc    = $this->state->get('list.direction') === 'ASC';

// A heading that sorts by its column, or turns the order round if the list already does.
$sortHeading = function (string $column, string $label) use ($listUrl, $sortColumn, $sortAsc): string {
    $active = $column === $sortColumn;
    $url    = $listUrl($column . ($active && $sortAsc ? ' DESC' : ' ASC'));
    $aria   = $active ? ' aria-sort="' . ($sortAsc ? 'ascending' : 'descending') . '"' : '';
    $arrow  = $active ? ' <span aria-hidden="true">' . ($sortAsc ? '&#9650;' : '&#9660;') . '</span>' : '';

    return '<th scope="col" class="text-nowrap"' . $aria . '><a href="' . $url . '">'
        . $this->escape(Text::_($label)) . '</a>' . $arrow . '</th>';
};
?>
<div class="com-yscbsubs-saleslist">
    <form
        action="<?php echo Route::_('index.php?option=com_yscbsubs_saleslist&view=subscriptions&Itemid=' . $this->itemId); ?>"
        method="get"
        name="adminForm"
        id="adminForm"
    >
        <input type="hidden" name="option" value="com_yscbsubs_saleslist">
        <input type="hidden" name="view" value="subscriptions">
        <?php // ListModel keeps the current page, so new filters must ask for the first one. ?>
        <input type="hidden" name="limitstart" value="0">
        <?php if ($this->itemId > 0) : ?>
            <input type="hidden" name="Itemid" value="<?php echo $this->itemId; ?>">
        <?php endif; ?>

        <?php if ($this->filterForm !== null) : ?>
            <div class="com-yscbsubs-saleslist__filters mb-3">
                <?php // The dates and the buttons share one line and take only the width
                      // they need, which leaves the whole of the next line to the plan
                      // selector, whose chosen plans would otherwise wrap into a column.
                      // The calendars carry size="10", the width of the Y-m-d they accept,
                      // so nothing here has to be squeezed into a grid column to fit. ?>
                <div class="d-flex flex-wrap align-items-end gap-3 mb-2">
                    <div>
                        <?php echo $this->filterForm->renderField('period_from', 'filter'); ?>
                    </div>
                    <div>
                        <?php echo $this->filterForm->renderField('period_to', 'filter'); ?>
                    </div>
                    <div>
                        <?php echo $this->filterForm->renderField('reason', 'filter'); ?>
                    </div>
                    <div class="mb-3">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_FILTER_APPLY')); ?>
                        </button>
                        <a class="btn btn-secondary" href="<?php echo $clearUrl; ?>">
                            <?php echo $this->escape(Text::_('JSEARCH_FILTER_CLEAR')); ?>
                        </a>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <?php echo $this->filterForm->renderField('plan_ids', 'filter'); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php if ($this->periodRejected) : ?>
        <?php // The error itself is already enqueued; nothing is rendered in its place. ?>
    <?php elseif ($this->items === []) : ?>
        <div class="alert alert-info" role="alert">
            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_NO_SALES')); ?>
        </div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle com-yscbsubs-saleslist__table">
                <thead>
                    <tr>
                        <?php echo $sortHeading('u.name', 'COM_YSCBSUBS_SALESLIST_HEADING_PERSON'); ?>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_TYPE')); ?>
                        </th>
                        <th scope="col" class="text-nowrap">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_VALID_TO')); ?>
                        </th>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_PAID')); ?>
                        </th>
                        <?php echo $sortHeading('b.time_completed', 'COM_YSCBSUBS_SALESLIST_HEADING_DATE'); ?>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_INVOICE')); ?>
                        </th>
                    </tr>
                </thead>
                <?php // One tbody per plan on the page, so each header row heads its own group. ?>
                <tbody>
                    <?php $firstRow = (int) ($this->pagination->limitstart ?? 0); ?>
                    <?php $planId = null; ?>
                    <?php foreach ($this->items as $index => $row) : ?>
                        <?php if ((int) $row->plan_id !== $planId) : ?>
                            <?php if ($planId !== null) : ?>
                </tbody>
                <tbody>
                            <?php endif; ?>
                            <?php $planId = (int) $row->plan_id; ?>
                            <?php $planName = (string) ($row->plan_name ?? '') !== ''
                                ? (string) $row->plan_name
                                : Text::_('COM_YSCBSUBS_SALESLIST_PLAN_DELETED') . ' #' . $planId; ?>
                            <tr class="com-yscbsubs-saleslist__plan">
                                <th scope="rowgroup" colspan="<?php echo $columnCount; ?>">
                                    <?php echo $this->escape($planName); ?>
                                </th>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td>
                                <?php echo $this->escape(
                                    (string) ($row->full_name ?? '') !== ''
                                        ? (string) $row->full_name
                                        : Text::_('COM_YSCBSUBS_SALESLIST_USER_DELETED')
                                ); ?>
                            </td>
                            <td>
                                <?php echo $this->escape(
                                    $row->type_key !== '' ? Text::_($row->type_key) : $noValue
                                ); ?>
                            </td>
                            <td class="text-nowrap">
                                <?php // The end of a membership is a calendar day, not a moment:
                                      // shown in UTC, as stored, so it cannot slip to the next one. ?>
                                <?php echo $this->escape(
                                    (int) $row->stop_date > 0
                                        ? HTMLHelper::_('date', $row->stop_date, $dateFormat, 'UTC')
                                        : $noValue
                                ); ?>
                            </td>
                            <td>
                                <?php echo $this->escape(
                                    OptionsHelper::formatAmount((float) $row->amount, (string) $row->currency)
                                ); ?>
                            </td>
                            <td class="text-nowrap">
                                <?php echo $this->escape(HTMLHelper::_('date', $row->payment_date, $dateFormat)); ?>
                            </td>
                            <td>
                                <?php echo $this->escape(
                                    (string) ($row->invoice ?? '') !== '' ? (string) $row->invoice : $noValue
                                ); ?>
                            </td>
                        </tr>
                        <?php // Set only on a plan's last row, so a plan that runs on to the
                              // next page gets its one total there. ?>
                        <?php $group = $this->totals['groups'][$firstRow + $index] ?? null; ?>
                        <?php if ($group !== null) : ?>
                            <tr class="com-yscbsubs-saleslist__subtotal fw-semibold">
                                <th scope="row" colspan="<?php echo $leadColumnCount; ?>">
                                    <?php echo $this->escape(
                                        Text::sprintf('COM_YSCBSUBS_SALESLIST_PLAN_TOTAL', $planName)
                                    ); ?>
                                </th>
                                <td>
                                    <?php foreach ($group['currencies'] as $currency => $amount) : ?>
                                        <div>
                                            <?php echo $this->escape(
                                                OptionsHelper::formatAmount((float) $amount, (string) $currency)
                                            ); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td></td>
                                <td><?php echo (int) $group['count']; ?></td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
                <?php // The total covers the whole list, so only the last page carries it. ?>
                <?php if ($firstRow + \count($this->items) >= $this->totals['count']) : ?>
                <tfoot>
                    <tr class="table-dark fw-bold">
                        <th scope="row" colspan="<?php echo $leadColumnCount; ?>">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_GRAND_TOTAL')); ?>
                        </th>
                        <td>
                            <?php foreach ($this->totals['grand'] as $currency => $amount) : ?>
                                <div>
                                    <?php echo $this->escape(
                                        OptionsHelper::formatAmount((float) $amount, (string) $currency)
                                    ); ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td></td>
                        <td><?php echo (int) $this->totals['count']; ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
        <?php if ($this->pagination !== null && $this->pagination->pagesTotal > 1) : ?>
            <div class="com-yscbsubs-saleslist__pagination w-100">
                <?php // The active template escapes Joomla's already XHTML-escaped link a
                      // second time. Normalising that one sequence is a no-op once a
                      // template stops doing it. ?>
                <?php echo str_replace('&amp;amp;', '&amp;', $this->pagination->getPagesLinks()); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    </form>
</div>
