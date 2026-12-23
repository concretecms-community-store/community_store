<?php
namespace Concrete\Package\CommunityStore\Controller\SinglePage\Dashboard\Store;

use Concrete\Core\File\Search\Menu\MenuFactory;
use Concrete\Core\Filesystem\ElementManager;
use Concrete\Core\Page\Page;
use Concrete\Core\Http\Request;
use Concrete\Core\Navigation\Item\Item;
use Concrete\Core\Routing\Redirect;
use Concrete\Core\User\Group\GroupList;
use Concrete\Core\Support\Facade\Config;
use Concrete\Core\Support\Facade\Events;
use Concrete\Core\Support\Facade\Session;
use Concrete\Core\Support\Facade\Url;
use Concrete\Core\Attribute\Key\Category;
use Concrete\Core\Page\Type\Type as PageType;
use Concrete\Core\Search\Pagination\PaginationFactory;
use Concrete\Package\CommunityStore\Attribute\ProductKey;
use Concrete\Core\Page\Controller\DashboardSitePageController;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductType\ProductType;
use Concrete\Package\CommunityStore\Src\CommunityStore\Tax\TaxClass;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\Product;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductFile;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductList;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductEvent;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductGroup;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductImage;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductRelated;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductLocation;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductPriceTier;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductUserGroup;
use Concrete\Package\CommunityStore\Src\CommunityStore\Manufacturer\ManufacturerList;
use Concrete\Package\CommunityStore\Src\CommunityStore\Group\Group as StoreGroup;
use Concrete\Package\CommunityStore\Src\CommunityStore\Group\GroupList as StoreGroupList;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductType\ProductTypeList;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductOption\ProductOption;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductVariation\ProductVariation;
use Concrete\Package\CommunityStore\Src\CommunityStore\Utilities\ProductImageInfoUpdater;
use Concrete\Package\CommunityStore\Src\CommunityStore\Utilities\ProductPageMetadataUpdater;

class Products extends DashboardSitePageController
{
    const PER_PAGE_OPTIONS = [20, 50, 100];

    // the most products a bulk action can be applied to when selecting all matching products
    const BULK_LIMIT = 1000;

    protected $headerSearch;

    public function view($gID = null, $typeID = null)
    {
        $query = $this->request->query;
        $filters = $this->getListFilters($query->all(), $gID, $typeID);
        $gID = $filters['group'];
        $typeID = $filters['type'];

        $perPage = (int) $query->get('perPage', Session::get('communitystore.dashboard.products.perpage', 20));
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }
        Session::set('communitystore.dashboard.products.perpage', $perPage);
        $filters['perPage'] = $perPage;

        $productsList = $this->createFilteredProductList($filters);
        $productsList->setItemsPerPage($perPage);
        $productType = $typeID ? ProductType::getByID($typeID) : null;

        if ($query->get('ccm_order_by')) {
            $productsList->setSortBy($query->get('ccm_order_by'));
            $productsList->setSortByDirection($query->get('ccm_order_by_direction'));
        } else {
            $productsList->setSortBy('date');
            $productsList->setSortByDirection('desc');
        }

        if ($filters['keywords'] !== '') {
            Session::set('communitystore.dashboard.products.keywords', $filters['keywords']);
        } else {
            Session::remove('communitystore.dashboard.products.keywords');
        }

        if ($filters['featured'] !== '') {
            Session::set('communitystore.dashboard.products.featured', $filters['featured'] === '1');
        } else {
            Session::remove('communitystore.dashboard.products.featured');
        }

        $this->set('productList', $productsList);

        $factory = new PaginationFactory($this->app->make(Request::class));
        $paginator = $factory->createPaginationObject($productsList);

        $pagination = $paginator->renderDefaultView();
        $this->set('products', $paginator->getCurrentPageResults());
        $this->set('pagination', $pagination);
        $this->set('paginator', $paginator);
        $this->requireAsset('css', 'communityStoreDashboard');
        $this->requireAsset('community-store-dashboard');

        $grouplist = StoreGroupList::getGroupList();
        $this->set("grouplist", $grouplist);
        $this->set('gID', $gID);

        $this->set('typeID', $typeID);

        if ($gID) {
            Session::set('communitystore.dashboard.products.group', $gID);
        } else {
            Session::remove('communitystore.dashboard.products.group');
        }

        $site = $this->getSite();
        $pages = \Concrete\Core\Multilingual\Page\Section\Section::getList($site);
        $this->set('multilingualEnabled', (count($pages) > 1));

        $typeList = ProductTypeList::getProductTypeList();
        $this->set("typeList", $typeList);

        $this->set('activeFilters', $this->getActiveFilters($filters, $grouplist, $productType));
        $this->set('perPage', $perPage);
        $this->set('totalResults', (int) $paginator->getNbResults());
        $this->set('bulkLimit', self::BULK_LIMIT);

        $headerSearch = $this->getHeaderSearch($grouplist, $typeList, $filters);
        $this->set('headerSearch', $headerSearch);
    }

    /**
     * Read the product list filters from query parameters.
     * The filter form sends the group and type as query parameters, links pass them in the path.
     */
    protected function getListFilters(array $query, $gID = null, $typeID = null)
    {
        if (isset($query['group'])) {
            $gID = $query['group'];
        }
        if (isset($query['type'])) {
            $typeID = $query['type'];
        }

        $active = (string) ($query['active'] ?? '');
        $featured = (string) ($query['featured'] ?? '');

        return [
            'group' => (int) $gID ?: null,
            'type' => (int) $typeID ?: null,
            'active' => in_array($active, ['0', '1'], true) ? $active : '',
            'featured' => in_array($featured, ['0', '1'], true) ? $featured : '',
            'keywords' => is_string($query['keywords'] ?? null) ? trim($query['keywords']) : '',
        ];
    }

    /**
     * Create a product list for the dashboard, with the given filters applied.
     */
    protected function createFilteredProductList(array $filters)
    {
        $productsList = new ProductList();
        $productsList->setGroupID($filters['group']);
        $productsList->setActiveOnly(false);
        $productsList->setShowOutOfStock(true);
        $productsList->setGroupMatchAny(true);

        if ($filters['type']) {
            $productsList->setProductType(ProductType::getByID($filters['type']));
        }

        if ($filters['active'] === '1') {
            $productsList->setActiveOnly(true);
        } elseif ($filters['active'] === '0') {
            $productsList->setInactiveOnly(true);
        }

        if ($filters['featured'] === '1') {
            $productsList->setFeaturedOnly(true);
        } elseif ($filters['featured'] === '0') {
            $productsList->setNotFeaturedOnly(true);
        }

        if ($filters['keywords'] !== '') {
            $productsList->setSearch($filters['keywords']);
        }

        return $productsList;
    }

    /**
     * Describe the filters applied to the product list, each with a URL to the list without that filter.
     */
    protected function getActiveFilters(array $filters, $groupList, $productType)
    {
        $labels = [];

        if ($filters['keywords'] !== '') {
            $labels['keywords'] = t('Search: %s', $filters['keywords']);
        }
        if ($filters['group']) {
            foreach ($groupList as $group) {
                if ($group->getGroupID() == $filters['group']) {
                    $labels['group'] = t('Group: %s', $group->getGroupName());
                }
            }
        }
        if ($productType) {
            $labels['type'] = t('Type: %s', $productType->getTypeName());
        }
        if ($filters['active'] !== '') {
            $labels['active'] = t('Status: %s', $filters['active'] === '1' ? t('Active') : t('Inactive'));
        }
        if ($filters['featured'] !== '') {
            $labels['featured'] = $filters['featured'] === '1' ? t('Featured') : t('Not Featured');
        }

        // keep sorting and page size when removing a filter, but go back to the first page
        $base = array_filter([
            'ccm_order_by' => $this->request->query->get('ccm_order_by'),
            'ccm_order_by_direction' => $this->request->query->get('ccm_order_by_direction'),
            'perPage' => $filters['perPage'],
        ]);

        $activeFilters = [];
        foreach ($labels as $key => $label) {
            $query = array_merge(array_filter(array_diff_key($filters, [$key => true, 'perPage' => true]), function ($value) {
                return $value !== null && $value !== '';
            }), $base);
            $activeFilters[] = [
                'label' => $label,
                'removeURL' => (string) Url::to('/dashboard/store/products') . '?' . http_build_query($query),
            ];
        }

        return $activeFilters;
    }

    public function add($typeID = false)
    {
        if ($this->request->getMethod() == 'POST') {
            $return = $this->save();
            if ($return) {
                return $return;
            }
        }

        $this->loadFormAssets();
        $this->set('actionDescription', t('Add Product'));

        $grouplist = StoreGroupList::getGroupList();
        $this->set("grouplist", $grouplist);

        $typeList = ProductTypeList::getProductTypeList();

        $producttypes = [];
        foreach ($typeList as $type) {
            $producttypes[$type->getTypeID()] = $type->getTypeName();
        }

        $this->set("producttypes", $producttypes);

        $productgroups = [];
        foreach ($grouplist as $productgroup) {
            $productgroups[$productgroup->getGroupID()] = $productgroup->getGroupName();
        }
        $this->set("productgroups", $productgroups);

        $gl = new GroupList();
        $gl->setItemsPerPage(1000);
        $gl->filterByAssignable();
        $usergroups = $gl->getResults();

        $usergrouparray = [];

        foreach ($usergroups as $ug) {
            if ('Administrators' != $ug->gName) {
                $usergrouparray[$ug->gID] = $ug->gName;
            }
        }

        $manufacturersList = ManufacturerList::getManufacturerList();

        $this->set('manufacturersList', $manufacturersList);
        $productmanufacturers = array("0" => t("None"));
        foreach ($manufacturersList as $productmanufacturer) {
            $productmanufacturers[$productmanufacturer->getID()] = $productmanufacturer->getName();
        }
        $this->set('manufacturers', $productmanufacturers);

        $targetCID = Config::get('community_store.productPublishTarget');

        $productPublishTarget = false;

        if ($targetCID > 0) {
            $parentPage = Page::getByID($targetCID);
            $productPublishTarget = ($parentPage && !$parentPage->isError() && !$parentPage->isInTrash());
        }

        $this->set('productPublishTarget', $productPublishTarget);
        $this->set('page', false);
        $this->set('pageTitle', t('Add Product'));
        $this->set('usergroups', $usergrouparray);

        $productType = false;
        if ($typeID) {
            $productType = ProductType::getByID($typeID);
        }
        $this->set('productType', $productType);

        if (method_exists($this, 'createBreadcrumb')) {
            $this->setBreadcrumb($breacrumb = $this->getBreadcrumb() ?: $this->createBreadcrumb());
            $breacrumb->add(new Item('#', t('Add Product')));
        }
    }

    public function edit($pID)
    {
        if ($this->request->getMethod() == 'POST') {
            $return = $this->save();
            if ($return) {
                return $return;
            }
        }

        $this->loadFormAssets();
        $this->set('actionDescription', t('Update Product'));

        //get the product
        $product = Product::getByID($pID);

        if (!$product) {
            return Redirect::to('/dashboard/store/products');
        }

        $this->set('product', $product);

        $options = $product->getOptions();

        $variations = $product->getVariations();

        $variationLookup = [];
        $optionArrays = [];
        $optionLookup = [];
        $optionItemLookup = [];
        $optionItems = [];

        foreach ($options as $opt) {
            if ($opt->getIncludeVariations()) {
                $optionLookup[$opt->getID()] = $opt;

                foreach ($opt->getOptionItems() as $optItem) {
                    $optionArrays[$opt->getID()][] = $optItem->getID();
                    $optionItemLookup[$optItem->getID()] = $optItem;
                    $optionItems[] = $optItem;
                }
            }
        }

        $this->set('optionItems', $optionItems);
        $this->set('optionLookup', $optionLookup);

        $optionArrays = array_values($optionArrays);

        $comboOptions = ProductVariation::combinations($optionArrays);

        $checkedOptions = [];

        foreach ($comboOptions as $option) {
            if (!is_array($option)) {
                $checkedOptions[] = [$option];
            } else {
                $checkedOptions[] = $option;
            }
        }

        $comboOptions = $checkedOptions;

        $this->set('comboOptions', $comboOptions);
        $this->set('optionItemLookup', $optionItemLookup);

        foreach ($variations as $variation) {
            $options = $variation->getOptions();
            $optionids = [];

            foreach ($options as $varoption) {
                $option = $varoption->getOptionItem();

                if ($option) {
                    $optionids[] = $option->getID();
                }
            }

            sort($optionids);
            $variationLookup[implode('_', $optionids)] = $variation;
        }

        $this->set('variations', $variations);
        $this->set('variationLookup', $variationLookup);

        //populate "Groups" select box options
        $grouplist = StoreGroupList::getGroupList();
        $productgroups = [];
        foreach ($grouplist as $productgroup) {
            $productgroups[$productgroup->getGroupID()] = $productgroup->getGroupName();
        }
        $this->set("productgroups", $productgroups);

        $typeList = ProductTypeList::getProductTypeList();

        $producttypes = [];
        foreach ($typeList as $type) {
            $producttypes[$type->getTypeID()] = $type->getTypeName();
        }

        $this->set("producttypes", $producttypes);

        $gl = new GroupList();
        $gl->setItemsPerPage(1000);
        $gl->filterByAssignable();
        $usergroups = $gl->getResults();

        $usergrouparray = [];

        foreach ($usergroups as $ug) {
            if ('Administrators' != $ug->gName) {
                $usergrouparray[$ug->gID] = $ug->gName;
            }
        }
        $manufacturersList = ManufacturerList::getManufacturerList();

        $this->set("manufacturersList", $manufacturersList);
        $productmanufacturers = array("0" => t("None"));
        foreach ($manufacturersList as $productmanufacturer) {
            $productmanufacturers[$productmanufacturer->getID()] = $productmanufacturer->getName();
        }
        $this->set('manufacturers', $productmanufacturers);

        $targetCID = Config::get('community_store.productPublishTarget');

        $productPublishTarget = false;

        if ($targetCID > 0) {
            $parentPage = Page::getByID($targetCID);
            $productPublishTarget = ($parentPage && !$parentPage->isError() && !$parentPage->isInTrash());
        }

        $this->set('productPublishTarget', $productPublishTarget);

        $pageID = $product->getPageID();
        $page = false;

        if ($pageID) {
            $page = Page::getByID($pageID);

            if ($page->isError()) {
                $page = false;
            }
        }
        $this->set('page', $page);

        $this->set('pageTitle', t('Edit Product'));
        $this->set('usergroups', $usergrouparray);

        $this->set('keywordsSearch', Session::get('communitystore.dashboard.products.keywords'));
        $this->set('featuredSearch', Session::get('communitystore.dashboard.products.featured'));
        $this->set('groupSearch', Session::get('communitystore.dashboard.products.group'));

        if (method_exists($this, 'createBreadcrumb')) {
            $this->setBreadcrumb($breacrumb = $this->getBreadcrumb() ?: $this->createBreadcrumb());
            $breacrumb->add(new Item('#', $product->getName()));
        }
    }

    public function generate($pID, $templateID = null)
    {
        $product = Product::getByID($pID);

        if (!$product || !$this->token->validate('community_store')) {
            return Redirect::to('/dashboard/store/products');
        }

        $product->generatePage($templateID);

        return Redirect::to('/dashboard/store/products/edit', $pID);
    }

    public function duplicate($pID)
    {
        $product = Product::getByID($pID);
        if (!$product) {
            return Redirect::to('/dashboard/store/products');
        }

        if ($this->request->request->all() && $this->token->validate('community_store')) {
            $newproduct = $product->duplicate($this->request->request->get('newName'), $this->request->request->get('newSKU'));
            $this->flash('success', t('Product Duplicated'));

            return Redirect::to('/dashboard/store/products/edit/' . $newproduct->getID());
        }

        $this->requireAsset('community-store-dashboard');
        $this->set('pageTitle', t('Duplicate Product'));
        $this->set('product', $product);
        $newProductName = $product->getName() . ' ' . t('(Copy)');
        $this->set('newProductName', $newProductName);

        if (method_exists($this, 'createBreadcrumb')) {
            $this->setBreadcrumb($breacrumb = $this->getBreadcrumb() ?: $this->createBreadcrumb());
            $breacrumb->add(new Item('#', $newProductName));
        }
    }

    public function delete($pID)
    {
        if ($this->token->validate('community_store')) {
            $product = Product::getByID($pID);
            if ($product) {
                $product->remove();
            }
            $this->flash('success', t('Product Removed'));

            return Redirect::to('/dashboard/store/products');
        }

        $this->flash('success', t('Product Removed'));

        return Redirect::to('/dashboard/store/products');
    }

    public function bulk()
    {
        $data = $this->request->request->all();

        // return to the product list with the same group, type, filters, sorting and page
        $path = ['/dashboard/store/products'];
        $gID = (int) ($data['gID'] ?? 0);
        $typeID = (int) ($data['typeID'] ?? 0);
        if ($gID || $typeID) {
            $path[] = $gID;
        }
        if ($typeID) {
            $path[] = $typeID;
        }
        $query = [];
        parse_str((string) ($data['returnQuery'] ?? ''), $query);
        $query = array_filter($query, 'is_scalar');
        $allMatching = ($data['scope'] ?? '') === 'all';
        if ($allMatching) {
            // the current page may no longer exist after changing every matching product
            unset($query[$this->app->make('config')->get('concrete.seo.paging_string')]);
        }
        $returnURL = (string) Url::to(...$path) . ($query ? '?' . http_build_query($query) : '');

        if (!$this->request->isMethod('POST') || !$this->token->validate('community_store')) {
            $this->flash('error', $this->token->getErrorMessage());

            return Redirect::url($returnURL);
        }

        $action = (string) ($data['bulkAction'] ?? '');
        if ($allMatching) {
            // apply to every product matching the list's filters, rather than to the selected products
            $pIDs = $this->createFilteredProductList($this->getListFilters($query, $gID, $typeID))->getResultIDs();

            if (count($pIDs) > self::BULK_LIMIT) {
                $this->flash('error', t('Bulk actions can be applied to up to %s products at once. Please narrow down the list with a search or filters.', self::BULK_LIMIT));

                return Redirect::url($returnURL);
            }

            if (count($pIDs) !== (int) ($data['expectedCount'] ?? -1)) {
                $this->flash('error', t('The products matching the filters have changed. Please check the list and try again.'));

                return Redirect::url($returnURL);
            }
        } else {
            $pIDs = (array) ($data['pIDs'] ?? []);
        }
        $pIDs = array_unique(array_filter(array_map('intval', $pIDs)));

        $group = null;
        if ($action === 'addgroup' || $action === 'removegroup') {
            $group = StoreGroup::getByID((int) ($data['groupID'] ?? 0));
        }

        if (empty($pIDs)
            || !in_array($action, ['activate', 'deactivate', 'feature', 'unfeature', 'addgroup', 'removegroup', 'delete'], true)
            || (($action === 'addgroup' || $action === 'removegroup') && !$group)
        ) {
            $this->flash('error', t('No products were updated.'));

            return Redirect::url($returnURL);
        }

        $count = 0;

        foreach ($pIDs as $pID) {
            $product = Product::getByID($pID);
            if (!$product) {
                continue;
            }

            if ($action === 'delete') {
                $product->remove();
                $count++;
                continue;
            }

            $originalProduct = clone $product;
            $originalProduct->setID($pID);

            if ($action === 'activate' || $action === 'deactivate') {
                $value = $action === 'activate';
                if ($product->isActive() === $value) {
                    continue;
                }
                $product->setIsActive($value);
            } elseif ($action === 'feature' || $action === 'unfeature') {
                $value = $action === 'feature';
                if ($product->isFeatured() === $value) {
                    continue;
                }
                $product->setIsFeatured($value);
            } else {
                $productGroup = null;
                foreach ($product->getGroups() as $existingGroup) {
                    if ($existingGroup->getGroupID() == $group->getGroupID()) {
                        $productGroup = $existingGroup;
                    }
                }

                if ($action === 'addgroup') {
                    if ($productGroup) {
                        continue;
                    }
                    $product->getGroups()->add(ProductGroup::add($product, $group->getGroupID()));
                } else {
                    if (!$productGroup) {
                        continue;
                    }
                    $product->getGroups()->removeElement($productGroup);
                    $productGroup->delete();
                }
            }

            $product->save();

            // create product event and dispatch
            $event = new ProductEvent($originalProduct, $product);
            Events::dispatch(ProductEvent::PRODUCT_UPDATE, $event);

            $count++;
        }

        if ($action === 'delete') {
            $this->flash('success', t2('%s product removed', '%s products removed', $count));
        } else {
            $this->flash('success', t2('%s product updated', '%s products updated', $count));
        }

        return Redirect::url($returnURL);
    }

    public function loadFormAssets()
    {
        $this->requireAsset('community-store-dashboard');

        $this->set('al', $this->app->make('helper/concrete/asset_library'));

        $this->requireAsset('css', 'communityStoreDashboard');

        $this->set('productAttributeCategory', Category::getByHandle('store_product'));

        $pageType = PageType::getByHandle("store_product");
        $templates = [];

        $defaultTemplateID = 0;

        if ($pageType) {
            $pageTemplates = $pageType->getPageTypePageTemplateObjects();

            foreach ($pageTemplates as $pt) {
                $templates[$pt->getPageTemplateID()] = $pt->getPageTemplateName();
            }

            $defaultTemplateID = $pageType->getPageTypeDefaultPageTemplateID();
        }
        $this->set('pageTemplates', $templates);
        $this->set('defaultTemplateID', $defaultTemplateID);
        $taxClasses = [];
        foreach (TaxClass::getTaxClasses() as $taxClass) {
            $taxClasses[$taxClass->getID()] = $taxClass->getTaxClassName();
        }
        $this->set('taxClasses', $taxClasses);

        $this->set('hideStockAvailabilityDates', Config::get('community_store.hideStockAvailabilityDates'));
        $this->set('hideWholesalePrice', Config::get('community_store.hideWholesalePrice'));
        $this->set('hideCostPrice', Config::get('community_store.hideCostPrice'));
        $this->set('hideSize', Config::get('community_store::products.hideSize'));
        $this->set('hideWeight', Config::get('community_store::products.hideWeight'));
        $this->set('hideBarcode', Config::get('community_store::products.hideBarcode'));
        $this->set('hideVariationPrices', Config::get('community_store.hideVariationPrices'));
        $this->set('hideVariationShippingFields', Config::get('community_store.hideVariationShippingFields'));
        $this->set('hideSalePrice', Config::get('community_store.hideSalePrice'));
        $this->set('hideCustomerPriceEntry', Config::get('community_store.hideCustomerPriceEntry'));
        $this->set('hideQuantityBasedPricing', Config::get('community_store.hideQuantityBasedPricing'));
        $this->set('productDefaultActive', Config::get('community_store.productDefaultActive'));
        $this->set('productDefaultShippingNo', Config::get('community_store.productDefaultShippingNo'));
        $this->set('variationDefaultUnlimited', Config::get('community_store.variationDefaultUnlimited'));


    }

    public function save()
    {
        $this->requireAsset('community-store-dashboard');
        $data = $this->request->request->all();

        if ($data && $this->token->validate('community_store')) {
            $payload = json_decode($this->request->get('variationJSON'), true);
            if ($payload) {
                $variations = [];
                parse_str($payload, $variations);
                $data = array_merge($data, $variations);
            }
            $errors = $this->validate($data);
            $this->error = null; //clear errors
            $this->error = $errors;
            if (!$errors->has()) {
                $originalProduct = false;

                if ($data['pID']) {
                    $product = Product::getByID($data['pID']);
                    $originalProduct = clone $product;
                    $originalProduct->setID($data['pID']);
                }

                // if the save sent no options with variation inclusion, uncheck the variations box
                if (isset($data['poIncludeVariations'])) {
                    $allowVariations = false;

                    foreach ($data['poIncludeVariations'] as $variationInclude) {
                        if (1 == $variationInclude) {
                            $allowVariations = true;
                        }
                    }

                    if (!$allowVariations) {
                        $data['pVariations'] = 0;
                    }
                }

                $typeID = '';
                if (isset($product)) {
                    $type = $product->getType();
                    if ($type) {
                        $typeID = $type->getTypeID();
                    }
                }

                //save the product
                $product = Product::saveProduct($data);
                //save product attributes

                // only save attributes if product type hasn't changed during save
                if (!isset($data['pType']) || (isset($data['pType']) && $data['pType'] == $typeID)) {
                    $aks = ProductKey::getList();

                    foreach ($aks as $uak) {
                        $controller = $uak->getController();

                        if (isset($this->request->request->get('akID')[$uak->getAttributeKeyID()])) {
                            $value = $controller->createAttributeValueFromRequest();
                            $product->setAttribute($uak, $value);
                        } else {
                            $product->setAttribute($uak, false);
                        }
                    }
                }

                //save images
                ProductImage::addImagesForProduct($data, $product);

                //save product groups
                ProductGroup::addGroupsForProduct($data, $product);

                //save product user groups
                ProductUserGroup::addUserGroupsForProduct($data, $product);

                //save product options
                ProductOption::addProductOptions($data, $product);

                //save files
                ProductFile::addFilesForProduct($data, $product);

                //save category locations
                ProductLocation::addLocationsForProduct($data, $product);

                // save variations
                ProductVariation::addVariations($data, $product);

                // save related products
                ProductRelated::addRelatedProducts($data, $product);

                ProductPriceTier::addPriceTiersForProduct($data, $product);

                $imageUpdater = $this->app->make(ProductImageInfoUpdater::class);
                $imageUpdater->applyToProduct($product);

                $pageUpdater = $this->app->make(ProductPageMetadataUpdater::class);
                $pageUpdater->applyToProduct($product);

                //$product->reindex();

                // create product event and dispatch
                if (!$originalProduct) {
                    $event = new ProductEvent($product);
                    Events::dispatch(ProductEvent::PRODUCT_ADD, $event);
                } else {
                    $event = new ProductEvent($originalProduct, $product);
                    Events::dispatch(ProductEvent::PRODUCT_UPDATE, $event);
                }

                if ($data['pID']) {
                    $this->flash('success', t('Product Updated'));
                    return Redirect::to('/dashboard/store/products/edit/' . $product->getID());
                } else {
                    $this->flash('success', t('Product Added'));
                    return Redirect::to('/dashboard/store/products/edit/' . $product->getID());
                }
            }//if no errors
        }//if post
    }

    public function validate($args)
    {
        $e = $this->app->make('helper/validation/error');

        if ("" == $args['pName']) {
            $e->add(t('Please enter a Product Name'));
        }
        if (strlen($args['pName']) > 255) {
            $e->add(t('The Product Name can not be greater than 255 Characters'));
        }

        if (!isset($args['pQty']) && !$args['pQtyUnlim']) {
            $e->add(t('The Quantity must be set, and numeric'));
        }

        return $e;
    }

    protected function getHeaderSearch($groupList, $typeList, array $filters)
    {
        if (!isset($this->headerSearch)) {
            $this->headerSearch = $this->app->make(ElementManager::class)->get('products/search', 'community_store', [
                'groupList' => $groupList,
                'gID' => $filters['group'],
                'typeList' => $typeList,
                'filters' => $filters,
                'perPageOptions' => self::PER_PAGE_OPTIONS,
            ]);
        }
        return $this->headerSearch;
    }
}
