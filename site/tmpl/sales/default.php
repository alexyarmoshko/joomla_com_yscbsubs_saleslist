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

/** @var \YakShaver\Component\YsCbSubsSalesList\Site\View\Sales\HtmlView $this */

$dateFormat       = Text::_('DATE_FORMAT_LC4');
$noValue          = Text::_('COM_YSCBSUBS_SALESLIST_VALUE_NONE');
$labelColumnCount = $this->showEmail ? 4 : 3;
$listOrder        = (string) $this->state->get('list.ordering', 'm.payment_date');
$listDirection    = (string) $this->state->get('list.direction', 'ASC');

HTMLHelper::_('searchtools.form', '#adminForm');

$clearUrl         = Route::_('index.php?' . http_build_query([
    'option' => 'com_yscbsubs_saleslist',
    'view' => 'sales',
    'Itemid' => $this->itemId,
    'filter' => [
        'plan_ids' => '',
        'period_from' => '',
        'period_to' => '',
    ],
]));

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
            <div class="row align-items-end mb-3">
                <div class="col-lg-4">
                    <?php echo $this->filterForm->renderField('plan_ids', 'filter'); ?>
                </div>
                <div class="col-md-4 col-lg-3">
                    <?php echo $this->filterForm->renderField('period_from', 'filter'); ?>
                </div>
                <div class="col-md-4 col-lg-3">
                    <?php echo $this->filterForm->renderField('period_to', 'filter'); ?>
                </div>
                <div class="col-md-4 col-lg-2 mb-3">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_FILTER_APPLY')); ?>
                    </button>
                    <a class="btn btn-secondary mt-1" href="<?php echo $clearUrl; ?>">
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
                <caption>
                    <?php echo $this->escape(Text::sprintf(
                        'COM_YSCBSUBS_SALESLIST_CAPTION',
                        implode(', ', $planNames),
                        $this->periodLabel
                    )); ?>
                    <?php echo $this->escape(Text::_('COM_YSCBSUBS_SALESLIST_CAPTION_COMPLETED_ONLY')); ?>
                    <?php if ($this->isPaginated) : ?>
                        <?php echo $this->escape(Text::sprintf(
                            'COM_YSCBSUBS_SALESLIST_CAPTION_PAGE_COUNT',
                            \count($this->items),
                            $this->total
                        )); ?>
                    <?php else : ?>
                        <?php echo $this->escape(Text::sprintf(
                            'COM_YSCBSUBS_SALESLIST_CAPTION_COUNT',
                            \count($this->items)
                        )); ?>
                    <?php endif; ?>
                </caption>
                <thead>
                    <tr>
                        <th scope="col">
                            <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_PERSON', 'u.name', $listDirection, $listOrder); ?>
                        </th>
                        <?php if ($this->showEmail) : ?>
                            <th scope="col">
                                <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_EMAIL', 'u.email', $listDirection, $listOrder); ?>
                            </th>
                        <?php endif; ?>
                        <th scope="col">
                            <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_ITEM', 'pi.description', $listDirection, $listOrder); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_ARTNUM', 'pi.artnum', $listDirection, $listOrder); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_PAID', 'm.amount', $listDirection, $listOrder); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_DATE', 'm.payment_date', $listDirection, $listOrder); ?>
                        </th>
                        <th scope="col">
                            <?php echo HTMLHelper::_('searchtools.sort', 'COM_YSCBSUBS_SALESLIST_HEADING_INVOICE', 'b.invoice', $listDirection, $listOrder); ?>
                        </th>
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
                                        $this->isPaginated
                                            ? 'COM_YSCBSUBS_SALESLIST_PAGE_SUBTOTAL'
                                            : 'COM_YSCBSUBS_SALESLIST_SUBTOTAL',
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
                            <?php echo $this->escape(Text::_(
                                $this->isPaginated
                                    ? 'COM_YSCBSUBS_SALESLIST_PAGE_TOTAL'
                                    : 'COM_YSCBSUBS_SALESLIST_GRAND_TOTAL'
                            )); ?>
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
        <?php if ($this->pagination !== null) : ?>
            <?php echo str_replace('&amp;amp;', '&amp;', $this->pagination->getListFooter()); ?>
        <?php endif; ?>
    <?php endif; ?>

    </form>
</div>
