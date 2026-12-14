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

/** @var \YakShaver\Component\YsCbSubsSalesList\Site\View\Sales\HtmlView $this */

$dateFormat = Text::_('DATE_FORMAT_LC4');
$noValue    = Text::_('COM_YSCBSUBS_SALESLIST_VALUE_NONE');

// Name, Item and Art. are the three cells to the left of Paid; on a subtotal or total row
// one cell spans all three, carrying the label where there is one. The count goes in the
// last column of all, well away from the amount, so the two numbers cannot be read as a
// single figure.
$leadColumnCount = 3;

$clearUrl = Route::_('index.php?' . http_build_query([
    'option' => 'com_yscbsubs_saleslist',
    'view' => 'sales',
    'Itemid' => $this->itemId,
    'filter' => [
        'plan_ids' => '',
        'period_from' => '',
        'period_to' => '',
    ],
]));
?>
<div class="com-yscbsubs-saleslist">
    <form
        action="<?php echo Route::_('index.php?option=com_yscbsubs_saleslist&view=sales&Itemid=' . $this->itemId); ?>"
        method="get"
        name="adminForm"
        id="adminForm"
    >
        <input type="hidden" name="option" value="com_yscbsubs_saleslist">
        <input type="hidden" name="view" value="sales">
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
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_PERSON')); ?>
                        </th>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_ITEM')); ?>
                        </th>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_ARTNUM')); ?>
                        </th>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_PAID')); ?>
                        </th>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_DATE')); ?>
                        </th>
                        <th scope="col">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_INVOICE')); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php $firstRow = (int) ($this->pagination->limitstart ?? 0); ?>
                    <?php foreach ($this->items as $index => $row) : ?>
                        <tr>
                            <td>
                                <?php echo $this->escape(
                                    (string) ($row->full_name ?? '') !== ''
                                        ? (string) $row->full_name
                                        : Text::_('COM_YSCBSUBS_SALESLIST_USER_DELETED')
                                ); ?>
                            </td>
                            <td>
                                <div>
                                    <?php echo $this->escape(
                                        (string) ($row->item_name ?? '') !== ''
                                            ? (string) $row->item_name
                                            : $noValue
                                    ); ?>
                                </div>
                                <?php if (!empty($row->optionlines) && \is_array($row->optionlines)) : ?>
                                    <ul class="list-unstyled ms-3 mb-0 small com-yscbsubs-saleslist__options">
                                        <?php foreach ($row->optionlines as $optionLine) : ?>
                                            <li>
                                                <?php echo $this->escape(Text::sprintf(
                                                    'COM_YSCBSUBS_SALESLIST_OPTION_LINE',
                                                    (string) ($optionLine['title'] ?? ''),
                                                    (string) ($optionLine['label'] ?? '')
                                                )); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo $this->escape(
                                    (string) ($row->artnum ?? '') !== '' ? (string) $row->artnum : $noValue
                                ); ?>
                            </td>
                            <td>
                                <?php echo $this->escape(
                                    OptionsHelper::formatAmount((float) $row->amount, (string) $row->currency)
                                ); ?>
                            </td>
                            <td>
                                <?php echo $this->escape(HTMLHelper::_('date', $row->payment_date, $dateFormat)); ?>
                            </td>
                            <td>
                                <?php echo $this->escape(
                                    (string) ($row->invoice ?? '') !== '' ? (string) $row->invoice : $noValue
                                ); ?>
                            </td>
                        </tr>
                        <?php // Set only on a plan's last row, so a plan that runs on to the
                              // next page gets its one subtotal there. ?>
                        <?php $group = $this->totals['groups'][$firstRow + $index] ?? null; ?>
                        <?php if ($group !== null) : ?>
                            <tr class="com-yscbsubs-saleslist__subtotal fw-semibold">
                                <td colspan="<?php echo $leadColumnCount; ?>"></td>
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
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_TOTAL')); ?>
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
