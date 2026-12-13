/**
 * YakShaver CBSubs Sales List - plan picker
 *
 * Offers unpublished plans while "Show unpublished" is ticked. Selected plans always stay.
 *
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */
((document, Joomla) => {
  'use strict';

  const update = (select, plans, showUnpublished) => {
    const choices = select.closest('joomla-field-fancy-select')?.choicesInstance;

    if (!choices) {
      return;
    }

    const selected = choices.getValue(true);

    // Clearing the store first drops the selection too, so it is restored through the
    // `selected` flag. Replacing the choices alone would leave it behind as duplicates.
    choices.clearStore();
    choices.setChoices(
      plans
        .filter((plan) => showUnpublished || plan.published || selected.includes(plan.value))
        .map((plan) => ({
          value: plan.value,
          label: plan.label,
          selected: selected.includes(plan.value),
        })),
      'value',
      'label',
      true,
    );
  };

  const init = () => {
    Object.entries(Joomla.getOptions('com_yscbsubs_saleslist.plans', {})).forEach(([id, config]) => {
      const select = document.getElementById(id);
      const toggle = document.getElementById(config.toggle);

      if (select && toggle) {
        toggle.addEventListener('change', () => update(select, config.plans, toggle.checked));
      }
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(document, Joomla);
