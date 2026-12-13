<?php

/**
 * YakShaver CBSubs Sales List — plan picker field
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Site\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\Exception\ExecutionFailureException;

/**
 * Offers the CBSubs plans of one type, named by the `plan_type` XML attribute.
 *
 * Published plans and the plans already selected are always offered, so re-saving a menu
 * item never loses a plan that has since been unpublished. Other unpublished plans are
 * offered while the sibling `show_unpublished` checkbox is ticked.
 */
class PlansField extends ListField
{
    /**
     * The form field type.
     *
     * @var  string
     */
    protected $type = 'Plans';

    /**
     * Render the list and hand every plan to the script that follows the checkbox.
     *
     * @return  string  The field input markup.
     */
    protected function getInput()
    {
        $document = Factory::getApplication()->getDocument();
        $plans    = $this->getPlans();
        $options  = [];

        foreach ($plans as $plan) {
            $options[] = [
                'value'     => $plan->value,
                // Choices.js writes labels as HTML, so they must arrive already escaped.
                'label'     => htmlspecialchars($plan->text, ENT_QUOTES, 'UTF-8'),
                'published' => $plan->published,
            ];
        }

        $document->addScriptOptions(
            'com_yscbsubs_saleslist.plans',
            [
                $this->id => [
                    'toggle' => $this->getId('', 'show_unpublished'),
                    'plans'  => $options,
                ],
            ]
        );

        // The menu editor loads its own assets only, not those of the component the menu
        // item points at, so the field registers them itself.
        $assets = $document->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_yscbsubs_saleslist');
        $assets->useScript('com_yscbsubs_saleslist.plans-field');

        return parent::getInput();
    }

    /**
     * The plans on offer before the script runs.
     *
     * @return  object[]  The field option objects.
     */
    protected function getOptions()
    {
        $showUnpublished = (bool) $this->form->getValue('show_unpublished', $this->group);
        $selected        = $this->getSelectedIds();
        $options         = parent::getOptions();

        foreach ($this->getPlans() as $plan) {
            if ($showUnpublished || $plan->published || \in_array((int) $plan->value, $selected, true)) {
                $options[] = HTMLHelper::_('select.option', $plan->value, $plan->text);
            }
        }

        return $options;
    }

    /**
     * Every plan of this field's type, followed by selected plans CBSubs no longer has.
     *
     * @return  object[]  Objects carrying `value`, `text` and `published`.
     */
    private function getPlans(): array
    {
        $db       = $this->getDatabase();
        $planType = (string) $this->element['plan_type'];
        $query    = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'item_type', 'published']))
            ->from($db->quoteName('#__cbsubs_plans'))
            ->order([$db->quoteName('ordering') . ' ASC', $db->quoteName('name') . ' ASC']);

        try {
            $rows = $db->setQuery($query)->loadObjectList('id');
        } catch (ExecutionFailureException $e) {
            Factory::getApplication()->enqueueMessage(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 'error');

            return [];
        }

        $plans = [];

        foreach ($rows as $row) {
            if ($row->item_type !== $planType) {
                continue;
            }

            $published = (int) $row->published === 1;
            $plans[]   = (object) [
                'value'     => (string) $row->id,
                'text'      => $published
                    ? (string) $row->name
                    : Text::sprintf('COM_YSCBSUBS_SALESLIST_PLAN_UNPUBLISHED', $row->name),
                'published' => $published,
            ];
        }

        // A selected id that belongs to another plan type is left out: it can only come from
        // switching the menu item between reports, and this report could never show it.
        foreach ($this->getSelectedIds() as $planId) {
            if (!isset($rows[$planId])) {
                $plans[] = (object) [
                    'value'     => (string) $planId,
                    'text'      => Text::_('COM_YSCBSUBS_SALESLIST_PLAN_DELETED') . ' #' . $planId,
                    'published' => false,
                ];
            }
        }

        return $plans;
    }

    /**
     * The plan ids currently selected.
     *
     * @return  int[]
     */
    private function getSelectedIds(): array
    {
        return array_values(array_filter(array_map('intval', (array) $this->value)));
    }
}
