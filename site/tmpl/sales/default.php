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
use YakShaver\Component\YsCbSubsSalesList\Site\Helper\OptionsHelper;

/** @var \YakShaver\Component\YsCbSubsSalesList\Site\View\Sales\HtmlView $this */

$dateFormat = Text::_('DATE_FORMAT_LC4');
$noValue    = Text::_('COM_YSCBSUBS_SALESLIST_VALUE_NONE');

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
            <?php echo Text::_('COM_YSCBSUBS_SALESLIST_NO_SALES'); ?>
        </div>
    <?php else : ?>
        <table class="table table-striped com-yscbsubs-saleslist__table">
            <caption>
                <?php echo Text::sprintf(
                    'COM_YSCBSUBS_SALESLIST_CAPTION',
                    $this->escape(implode(', ', $planNames)),
                    $this->escape($this->periodLabel)
                ); ?>
                <?php echo Text::_('COM_YSCBSUBS_SALESLIST_CAPTION_COMPLETED_ONLY'); ?>
                <?php echo Text::sprintf('COM_YSCBSUBS_SALESLIST_CAPTION_COUNT', \count($this->items)); ?>
            </caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_YSCBSUBS_SALESLIST_HEADING_PLAN'); ?></th>
                    <?php foreach ($this->optionColumns as $label) : ?>
                        <th scope="col"><?php echo $this->escape($label); ?></th>
                    <?php endforeach; ?>
                    <th scope="col"><?php echo Text::_('COM_YSCBSUBS_SALESLIST_HEADING_NAME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_YSCBSUBS_SALESLIST_HEADING_USERNAME'); ?></th>
                    <?php if ($this->showEmail) : ?>
                        <th scope="col"><?php echo Text::_('COM_YSCBSUBS_SALESLIST_HEADING_EMAIL'); ?></th>
                    <?php endif; ?>
                    <th scope="col"><?php echo Text::_('COM_YSCBSUBS_SALESLIST_HEADING_AMOUNT'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_YSCBSUBS_SALESLIST_HEADING_DATE'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $row) : ?>
                    <tr>
                        <td>
                            <?php echo $this->escape(
                                (string) ($row->plan_name ?? '') !== ''
                                    ? (string) $row->plan_name
                                    : Text::_('COM_YSCBSUBS_SALESLIST_PLAN_DELETED')
                            ); ?>
                        </td>
                        <?php foreach (array_keys($this->optionColumns) as $key) : ?>
                            <?php $value = OptionsHelper::value($row, $key); ?>
                            <td><?php echo $value === null ? $noValue : $this->escape($value); ?></td>
                        <?php endforeach; ?>
                        <td>
                            <?php echo $this->escape(
                                (string) ($row->full_name ?? '') !== ''
                                    ? (string) $row->full_name
                                    : Text::_('COM_YSCBSUBS_SALESLIST_USER_DELETED')
                            ); ?>
                        </td>
                        <td>
                            <?php echo (string) ($row->username ?? '') !== ''
                                ? $this->escape((string) $row->username)
                                : $noValue; ?>
                        </td>
                        <?php if ($this->showEmail) : ?>
                            <td>
                                <?php echo (string) ($row->email ?? '') !== ''
                                    ? $this->escape((string) $row->email)
                                    : $noValue; ?>
                            </td>
                        <?php endif; ?>
                        <td>
                            <?php echo $this->escape(number_format((float) $row->amount, 2)); ?>
                            <?php echo $this->escape((string) $row->currency); ?>
                        </td>
                        <td>
                            <?php echo $this->escape(HTMLHelper::_('date', $row->payment_date, $dateFormat)); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
