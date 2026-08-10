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

// The cells to the left of Paid: Name, optionally Email, Item and Art. On a subtotal or
// total row the count occupies the last of them, so it reads directly beside the amount,
// and one spanning cell covers the rest.
$labelColumnCount = $this->showEmail ? 4 : 3;
$leadColumnCount  = $labelColumnCount - 1;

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
        <?php if ($this->itemId > 0) : ?>
            <input type="hidden" name="Itemid" value="<?php echo $this->itemId; ?>">
        <?php endif; ?>

        <?php if ($this->filterForm !== null) : ?>
            <div class="row align-items-end mb-3 com-yscbsubs-saleslist__filters">
                <div class="col-12 col-lg-6">
                    <?php echo $this->filterForm->renderField('plan_ids', 'filter'); ?>
                </div>
                <div class="col-6 col-lg-2">
                    <?php echo $this->filterForm->renderField('period_from', 'filter'); ?>
                </div>
                <div class="col-6 col-lg-2">
                    <?php echo $this->filterForm->renderField('period_to', 'filter'); ?>
                </div>
                <div class="col-12 col-lg-2 mb-3">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_FILTER_APPLY')); ?>
                    </button>
                    <a class="btn btn-secondary" href="<?php echo $clearUrl; ?>">
                        <?php echo $this->escape(Text::_('JSEARCH_FILTER_CLEAR')); ?>
                    </a>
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
                        <?php if ($this->showEmail) : ?>
                            <th scope="col">
                                <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_EMAIL')); ?>
                            </th>
                        <?php endif; ?>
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
                    <?php $groupIndex = 0; ?>
                    <?php foreach ($this->items as $index => $row) : ?>
                        <?php
                        $planName     = (string) ($row->plan_name ?? '');
                        $nextPlanName = isset($this->items[$index + 1])
                            ? (string) ($this->items[$index + 1]->plan_name ?? '')
                            : null;
                        $groupEnds    = $nextPlanName === null || $nextPlanName !== $planName;
                        ?>
                        <tr>
                            <td>
                                <?php echo $this->escape(
                                    (string) ($row->full_name ?? '') !== ''
                                        ? (string) $row->full_name
                                        : Text::_('COM_YSCBSUBS_SALESLIST_USER_DELETED')
                                ); ?>
                            </td>
                            <?php if ($this->showEmail) : ?>
                                <td>
                                    <?php echo $this->escape(
                                        (string) ($row->email ?? '') !== '' ? (string) $row->email : $noValue
                                    ); ?>
                                </td>
                            <?php endif; ?>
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
                        <?php if ($groupEnds) : ?>
                            <?php $group = $this->totals['groups'][$groupIndex] ?? ['count' => 0, 'currencies' => []]; ?>
                            <tr class="table-secondary fw-semibold">
                                <td colspan="<?php echo $leadColumnCount; ?>"></td>
                                <td class="text-end"><?php echo (int) $group['count']; ?></td>
                                <td>
                                    <?php foreach ($group['currencies'] as $currency => $amount) : ?>
                                        <div>
                                            <?php echo $this->escape(
                                                OptionsHelper::formatAmount((float) $amount, (string) $currency)
                                            ); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            <?php $groupIndex++; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-dark fw-bold">
                        <th scope="row" colspan="<?php echo $leadColumnCount; ?>">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_TOTAL')); ?>
                        </th>
                        <td class="text-end"><?php echo (int) $this->totals['count']; ?></td>
                        <td>
                            <?php foreach ($this->totals['grand'] as $currency => $amount) : ?>
                                <div>
                                    <?php echo $this->escape(
                                        OptionsHelper::formatAmount((float) $amount, (string) $currency)
                                    ); ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if ($this->pagination !== null && $this->pagination->pagesTotal > 1) : ?>
            <div class="com-yscbsubs-saleslist__pagination w-100">
                <?php // The active template escapes Joomla's already XHTML-escaped link a
                      // second time; see docs/project_findings.md. Normalising that one
                      // sequence is a no-op once a template stops doing it. ?>
                <?php echo str_replace('&amp;amp;', '&amp;', $this->pagination->getPagesLinks()); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    </form>
</div>
