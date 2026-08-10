<?php

/**
 * YakShaver CBSubs Sales List — sales view
 *
 * @package     YakShaver\Component\YsCbSubsSalesList
 * @subpackage  Site
 * @author      Yak Shaver <me@kayakshaver.com>
 * @copyright   (C) 2026 Yak Shaver https://www.kayakshaver.com
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

declare(strict_types=1);

namespace YakShaver\Component\YsCbSubsSalesList\Site\View\Sales;

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use YakShaver\Component\YsCbSubsSalesList\Site\Helper\OptionsHelper;

/**
 * Renders the sales report.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The rows to display.
     *
     * @var  array
     */
    protected array $items = [];

    /**
     * Viewer filter form.
     *
     * @var  ?Form
     */
    protected ?Form $filterForm = null;

    /**
     * Pagination for the filtered result.
     *
     * @var  ?Pagination
     */
    protected ?Pagination $pagination = null;

    /**
     * Current list and filter state.
     *
     * @var  Registry
     */
    protected Registry $state;

    /**
     * Active menu item id, preserved by the GET filter form.
     *
     * @var  int
     */
    protected int $itemId = 0;

    /**
     * Per-plan and overall totals, each accumulated by currency, with row counts.
     *
     * @var  array
     */
    protected array $totals = ['groups' => [], 'grand' => [], 'count' => 0];

    /**
     * The merged component and menu item parameters.
     *
     * @var  Registry
     */
    protected Registry $params;

    /**
     * Whether the buyer's email address column is shown.
     *
     * @var  bool
     */
    protected bool $showEmail = false;

    /**
     * Set when the configured period could not be interpreted; no table is rendered.
     *
     * @var  bool
     */
    protected bool $periodRejected = false;

    /**
     * Execute and display a template script.
     *
     * @param   string  $tpl  The name of the template file to parse.
     *
     * @return  void
     *
     * @throws  NotAllowed  When the user's view levels do not include the required one.
     */
    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        $this->params = $app->getParams();

        // Authorisation first, before any data is read. This backstops the menu item's
        // Access field rather than replacing it: core enforces that level only when the
        // request carries the matching Itemid, and AbstractMenu::authorise() returns true
        // outright when no menu item matches. A request with no Itemid is therefore not
        // covered by core, and this is what covers it.
        $this->authorise();

        /** @var \YakShaver\Component\YsCbSubsSalesList\Site\Model\SalesModel $model */
        $model = $this->getModel();

        try {
            $this->items = $model->getItems();

            if (\count($errors = $model->getErrors())) {
                throw new GenericDataException(implode("\n", $errors), 500);
            }

            $this->pagination = $model->getPagination();
        } catch (\InvalidArgumentException $e) {
            // A misconfigured period is an administrator's mistake, not a failure of the
            // page: say so and render no table rather than replacing the site with an
            // error page.
            $this->periodRejected = true;
            $this->items          = [];

            $app->enqueueMessage($e->getMessage(), 'error');
        }

        $this->state      = $model->getState();
        $this->filterForm = $model->getFilterForm();
        $this->itemId     = $app->getInput()->getInt('Itemid');
        $this->totals     = OptionsHelper::totals($this->items);
        $this->showEmail  = (bool) $this->params->get('show_email', 0);

        // Registered from media/joomla.asset.json, which SiteApplication adds to the web
        // asset registry for whichever component is handling the request.
        $app->getDocument()->getWebAssetManager()->useStyle('com_yscbsubs_saleslist.report');

        $this->prepareDocument();

        parent::display($tpl);
    }

    /**
     * Refuse anyone outside the view access level the component requires.
     *
     * @return  void
     *
     * @throws  NotAllowed
     */
    private function authorise(): void
    {
        $app  = Factory::getApplication();
        $user = $app->getIdentity();

        // Read the floor from the component's own parameters, NOT from the merged
        // registry in $this->params. $app->getParams() merges the active menu item's
        // params over the component's, so taking the floor from there would let whatever
        // menu item the request names have a say in the level it must clear. No core
        // menu item type declares a params field called `access` today — the item's
        // access level is a column, not a param — so this is hardening rather than a
        // live hole, but a security floor should not be reachable by merge at all.
        //
        // An unset or renamed parameter yields 0, which is in nobody's levels. That is a
        // total failure, but a safe one: it refuses everyone rather than admitting them.
        $required = (int) ComponentHelper::getParams('com_yscbsubs_saleslist')->get('access');

        if ($user !== null && \in_array($required, $user->getAuthorisedViewLevels(), true)) {
            return;
        }

        if ($user === null || $user->guest) {
            $return = base64_encode((string) Uri::getInstance());

            $app->enqueueMessage(Text::_('COM_YSCBSUBS_SALESLIST_ERROR_LOGIN_REQUIRED'), 'notice');

            // Route::_() HTML-escapes its result by default, which is right for an href and
            // wrong for a Location header: the "&amp;" would reach Joomla as a parameter
            // literally named "amp;Itemid". The second argument turns that off.
            $app->redirect(Route::_('index.php?option=com_users&view=login&return=' . $return, false), 302);
        }

        throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
    }

    /**
     * Set the page title and the breadcrumb entry.
     *
     * @return  void
     */
    private function prepareDocument(): void
    {
        $app   = Factory::getApplication();
        $title = trim((string) $this->params->get('page_title', ''));

        if ($title === '') {
            $title = Text::_('COM_YSCBSUBS_SALESLIST_VIEW_SALES_TITLE');
        }

        $this->setDocumentTitle($title);

        $app->getPathway()->addItem($title);
    }
}
