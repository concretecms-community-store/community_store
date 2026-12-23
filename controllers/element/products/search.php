<?php
namespace Concrete\Package\CommunityStore\Controller\Element\Products;

use Concrete\Core\Entity\Search\Query;
use Concrete\Core\Controller\ElementController;

class Search extends ElementController
{

    /**
     * This is where the header search bar in the page should point. This search bar allows keyword searching in
     * different contexts. Valid options are `view` and `folder`.
     *
     * @var string
     */
    protected $headerSearchAction;
    protected $groupList;
    protected $gID;
    protected $typeList;
    protected $filters;
    protected $perPageOptions;

    /**
     * @var Query
     */
    protected $query;

    public function __construct($groupList, $gID, $typeList = [], array $filters = [], array $perPageOptions = [])
    {
        $this->groupList = $groupList;
        $this->gID = $gID;
        $this->typeList = $typeList;
        $this->filters = $filters;
        $this->perPageOptions = $perPageOptions;
    }

    public function getElement()
    {
        return 'products/search';
    }

    /**
     * @param Query $query
     */
    public function setQuery(?Query $query = null): void
    {
        $this->query = $query;
    }

    /**
     * @param string $headerSearchAction
     */
    public function setHeaderSearchAction(string $headerSearchAction): void
    {
        $this->headerSearchAction = $headerSearchAction;
    }

    public function view()
    {
        $filters = $this->filters + ['group' => $this->gID, 'type' => null, 'active' => '', 'featured' => '', 'keywords' => '', 'perPage' => null];

        $this->set('form', $this->app->make('helper/form'));
        $this->set('gID', $this->gID);
        $this->set('groupList', $this->groupList);
        $this->set('typeList', $this->typeList);
        $this->set('filters', $filters);
        $this->set('perPageOptions', $this->perPageOptions);
        $this->set('keywords', $filters['keywords']);

        // number of filters applied from the filter menu, shown on its button
        $this->set('filterCount', count(array_filter([$filters['group'], $filters['type'], $filters['active'] !== '', $filters['featured'] !== ''])));

        if (isset($this->headerSearchAction)) {
            $this->set('headerSearchAction', $this->headerSearchAction);
        } else {
            $this->set('headerSearchAction', $this->app->make('url')->to('/dashboard/store/products'));
        }
    }

}
