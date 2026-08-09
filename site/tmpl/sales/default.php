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

/** @var \YakShaver\Component\YsCbSubsSalesList\Site\View\Sales\HtmlView $this */

$dateFormat       = Text::_('DATE_FORMAT_LC4');
$noValue          = Text::_('COM_YSCBSUBS_SALESLIST_VALUE_NONE');
$labelColumnCount = $this->showEmail ? 4 : 3;

// The plan set named in the caption is derived from the rows themselves, so it states
// what the table actually shows rather than what was configured.
$planNames = [];

foreach ($this->items as $row) {
    $name             = (string) ($row->plan_name ?? '');
    $name             = $name === '' ? Text::_('COM_YSCBSUBS_SALESLIST_PLAN_DELETED') : $name;
    $planNames[$name] = $name;
}
?>
<div class="com-yscbsubs-saleslist">
    <?php if ($this->periodRejected) : ?>
        <?php // The error itself is already enqueued; nothing is rendered in its place. ?>
    <?php elseif ($this->items === []) : ?>
        <div class="alert alert-info" role="alert">
            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_NO_SALES')); ?>
        </div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle com-yscbsubs-saleslist__table">
                <caption>
                    <?php echo $this->escape(Text::sprintf(
                        'COM_YSCBSUBS_SALESLIST_CAPTION',
                        implode(', ', $planNames),
                        $this->periodLabel
                    )); ?>
                    <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_CAPTION_COMPLETED_ONLY')); ?>
                    <?php echo $this->escape(Text::sprintf(
                        'COM_YSCBSUBS_SALESLIST_CAPTION_COUNT',
                        \count($this->items)
                    )); ?>
                </caption>
                <thead>
                    <tr>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_PERSON')); ?></th>
                        <?php if ($this->showEmail) : ?>
                            <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_EMAIL')); ?></th>
                        <?php endif; ?>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_ITEM')); ?></th>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_ARTNUM')); ?></th>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_PAID')); ?></th>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_DATE')); ?></th>
                        <th scope="col"><?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_HEADING_INVOICE')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $groupIndex = 0; ?>
                    <?php foreach ($this->items as $index => $row) : ?>
                        <?php
                        $planName        = (string) ($row->plan_name ?? '');
                        $displayPlanName = $planName !== ''
                            ? $planName
                            : Text::_('COM_YSCBSUBS_SALESLIST_PLAN_DELETED');
                        $nextPlanName    = isset($this->items[$index + 1])
                            ? (string) ($this->items[$index + 1]->plan_name ?? '')
                            : null;
                        $groupEnds       = $nextPlanName === null || $nextPlanName !== $planName;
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
                                        (string) ($row->item_description ?? '') !== ''
                                            ? (string) $row->item_description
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
                                    number_format((float) $row->amount, 2) . ' ' . (string) $row->currency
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
                            <?php $groupTotals = $this->totals['groups'][$groupIndex]['currencies'] ?? []; ?>
                            <tr class="table-secondary fw-semibold">
                                <th scope="row" colspan="<?php echo $labelColumnCount; ?>">
                                    <?php echo $this->escape(Text::sprintf(
                                        'COM_YSCBSUBS_SALESLIST_SUBTOTAL',
                                        $displayPlanName
                                    )); ?>
                                </th>
                                <td>
                                    <?php foreach ($groupTotals as $currency => $amount) : ?>
                                        <div>
                                            <?php echo $this->escape(
                                                number_format((float) $amount, 2) . ' ' . (string) $currency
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
                        <th scope="row" colspan="<?php echo $labelColumnCount; ?>">
                            <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_GRAND_TOTAL')); ?>
                        </th>
                        <td>
                            <?php foreach ($this->totals['grand'] as $currency => $amount) : ?>
                                <div>
                                    <?php echo $this->escape(
                                        number_format((float) $amount, 2) . ' ' . (string) $currency
                                    ); ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
