<?php
namespace Concrete\Package\CommunityStore\Src\CommunityStore\Product;

use Concrete\Core\Page\Page;
use Pagerfanta\Adapter\DoctrineDbalAdapter;
use Concrete\Core\Support\Facade\Application;
use Concrete\Core\Search\Pagination\Pagination;
use Concrete\Core\Search\ItemList\Database\AttributedItemList;
use Concrete\Core\Search\Pagination\PaginationProviderInterface;
use Concrete\Package\CommunityStore\Entity\Attribute\Key\StoreProductKey;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\Product as Product;
use Concrete\Package\CommunityStore\Src\CommunityStore\Report\ProductReport as ProductReport;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductType\ProductType;

class ProductList extends AttributedItemList implements PaginationProviderInterface
{
    protected $gIDs = [];
    protected $groupMatchAny = false;
    protected $groupNoMatchAny = false;
    protected $sortBy = 'alpha';
    protected $search = '';
    protected $randomSeed = '';
    protected $sortByDirection = 'desc';
    protected $featuredOnly = false;
    protected $notFeaturedOnly = false;
    protected $showOutOfStock = false;
    protected $saleOnly = false;
    protected $activeOnly = true;
    protected $inactiveOnly = false;
    protected $cIDs = [];
    protected $parentPageCID = false;
    protected $relatedProduct = false;
    protected $manufacturer = '';
    protected $attFilters = [];
    protected $productType = false;
    protected $excludeCID = false;

    public function setGroupID($gID)
    {
        $this->gIDs = [$gID];
    }

    public function setGroupIDs($groupIDs)
    {
        $this->gIDs = array_merge($this->gIDs, $groupIDs);
    }

    public function setSortBy($sort)
    {
        $this->sortBy = $sort;
    }

    public function setRandomSeed($seed = '')
    {
        $this->randomSeed = $seed;
    }

    public function setSortByDirection($dir)
    {
        $this->sortByDirection = $dir;
    }

    public function getSortByDirection()
    {
        return $this->sortByDirection;
    }

    public function setCID($cID)
    {
        $this->cIDs[] = $cID;
    }

    // filters by parent page, referring to actual product page locations in sitemap (not categorisation)
    public function setParentPageCID($cID) {
        $this->parentPageCID = $cID;
    }

    public function setExcludeCID($excludeCID) {
        $this->excludeCID = $excludeCID;
    }

    public function setCIDs($cIDs)
    {
        $this->cIDs = array_merge($this->cIDs, array_values($cIDs));
    }

    public function setGroupMatchAny($match)
    {
        $this->groupMatchAny = (bool) $match;
    }

    public function setGroupNoMatchAny($match)
    {
        $this->groupNoMatchAny = (bool) $match;
    }

    public function setFeaturedOnly($bool)
    {
        $this->featuredOnly = $bool;
    }

    public function setNotFeaturedOnly($bool)
    {
        $this->notFeaturedOnly = $bool;
    }

    public function setManufacturer($manufacturer)
    {
        $this->manufacturer = $manufacturer;
    }

    public function setSaleOnly($bool)
    {
        $this->saleOnly = $bool;
    }

    public function setActiveOnly($bool)
    {
        $this->activeOnly = $bool;
    }

    public function setInactiveOnly($bool)
    {
        $this->inactiveOnly = $bool;
    }

    public function setShowOutOfStock($bool)
    {
        $this->showOutOfStock = $bool;
    }

    public function setRelatedProduct($product)
    {
        $this->relatedProduct = $product;
    }

    public function setProductType($type)
    {
       if (is_integer($type)) {
           $type = ProductType::getByID($type);
       }

        $this->productType = $type;
    }

    public function setAttributeFilters($filterArray)
    {
        $this->attFilters = $filterArray;
        $app = Application::getFacadeApplication();
        $productCategory = $app->make('Concrete\Package\CommunityStore\Attribute\Category\ProductCategory');

        if (!empty($this->attFilters)) {
            foreach ($this->attFilters as $handle => $value) {
                if ('price' == $handle) {
                    $this->filterByPrice($value);
                } else {
                    $ak = $productCategory->getByHandle($handle);

                    if (is_object($ak)) {
                        $ak->getController()->filterByAttribute($this, $value);
                    }
                }
            }
        }
    }


    public function processUrlFilters(\Concrete\Core\Http\Request $request)
    {
        $service = Application::getFacadeApplication()->make('helper/security');
        $querystring = $request->getQueryString();

        // if query string has match=any, will combine matches across different attributes, instead of further filtering results
        $match = $request->get('match');
        $orOperation = ($match == 'any');

        $params = explode('&', $querystring);

        $searchparams = [];

        foreach ($params as $param) {
            $values = explode('=', $param);
            $handle = str_replace('%5B%5D', '', $values[0]);
            $handle = $service->sanitizeString($handle);

            $type = 'or';

            if (strpos($values[1], '%3B')) {
                $type = 'and';
            }

            $value = str_replace('%7C', '%2C', $values[1]);
            $value = str_replace('%3B', '%2C', $value);

            $value = str_replace('%20', ' ', $value);
            $value = $service->sanitizeString($value);
            $values = explode('%2C', $value);

            foreach ($values as $val) {
                if ($val) {
                    $searchparams[$handle]['type'] = $type;
                    $searchparams[$handle]['values'][] = urldecode($val);
                }
            }
        }


        $app = Application::getFacadeApplication();
        $productCategory = $app->make('Concrete\Package\CommunityStore\Attribute\Category\ProductCategory');

        $paramcount = 1;

        $query = $this->getQueryObject();

        $orFilters = [];

        foreach ($searchparams as $handle => $searchvalue) {
            $type = $searchvalue['type'];
            $value = $searchvalue['values'];

            $paramname = 'F' . $paramcount++;

            if ($handle == 'price') {
                $this->filterByPrice($value[0]);
            } else {
                $ak = $productCategory->getByHandle($handle);

                if (is_object($ak)) {
                    $value = array_filter($value);
                    if ($ak->getAttributeType()->getAttributeTypeHandle() == 'boolean') {
                        $query->andWhere('ak_' . $handle . ' = :'. $paramname);
                        $query->setParameter($paramname, $value[0]);
                    } else {
                        if ($type == 'and') {
                            foreach ($value as $searchterm) {
                                if ($orOperation) {
                                    $orFilters[] = 'ak_' . $handle . ' REGEXP :' .$paramname;
                                } else {
                                    $query->andWhere('ak_' . $handle . ' REGEXP :' .$paramname);
                                }

                                $query->setParameter($paramname, "(^|\n)" . preg_quote($searchterm) . "($|\n)");
                                $paramname = 'F' . $paramcount++;
                            }
                        } else {
                            $value = array_map('preg_quote', $value);

                            if ($orOperation) {
                                $orFilters[] = 'ak_' . $handle . ' REGEXP :' .$paramname;
                            } else {
                                $query->andWhere('ak_' . $handle . ' REGEXP :' .$paramname);
                            }

                            $query->setParameter($paramname, "(^|\n)" . implode("($|\n)|(^|\n)", $value ) . "($|\n)");
                        }
                    }
                }
            }
        }

        if ($orOperation) {
            $orString = implode(' OR ', $orFilters);

            if ($orString) {
                $query->andWhere('(' . $orString . ')');
            }
        }
    }

    public function filterByPrice($pricestring)
    {
        $items = explode('-', $pricestring);

        if (count($items) > 1) {
            $this->getQueryObject()->andWhere('pPrice <= ' . (float) $items[1]);
            $this->getQueryObject()->andWhere('pPrice >= ' . (float) $items[0]);
        } elseif (isset($items[0])) {  // if single price, treat as max
            $this->getQueryObject()->andWhere('pPrice <= ' . (float) $items[0]);
        }
    }

    protected function getAttributeKeyClassName()
    {
        return StoreProductKey::class;
    }

    public function createQuery()
    {
        $this->query
        ->select('p.pID')
        ->from('CommunityStoreProducts', 'p');
    }

    public function setSearch($search)
    {
        $this->search = $search;
    }

    public function finalizeQuery(\Doctrine\DBAL\Query\QueryBuilder $query)
    {
        $paramcount = 0;

        if (!empty($this->gIDs)) {
            $validgids = [];

            foreach ($this->gIDs as $gID) {
                // only accept positive integer IDs, as they are included directly in the query
                if (is_numeric($gID) && (int) $gID > 0) {
                    $validgids[] = (int) $gID;
                }
            }

            if (!empty($validgids)) {
                if ($this->groupNoMatchAny) {
                     $query->andWhere('p.pID not in (select pID from CommunityStoreProductGroups g where g.gID in (' . implode(',', $validgids) . '))');
                } else {
                    $query->innerJoin('p', 'CommunityStoreProductGroups', 'g', 'p.pID = g.pID and g.gID in (' . implode(',', $validgids) . ')');

                    if (!$this->groupMatchAny) {
                        $query->having('count(g.gID) = ' . count($validgids));
                    }
                }
            }
        }

        $relatedids = [];

        // if we have a true value for related, we don't have an object, meaning it couldn't find a product to look for related products for
        // this means we should return no products
        if (true === $this->relatedProduct) {
            $query->andWhere("1 = 0");
        } elseif (is_object($this->relatedProduct)) {
            $related = $this->relatedProduct->getRelatedProducts();

            foreach ($related as $r) {
                $relatedids[] = (int) $r->getRelatedProductID();
            }

            if (!empty($relatedids)) {
                $query->andWhere('p.pID in (' . implode(',', $relatedids) . ')');
            } else {
                $query->andWhere('1 = 0');
            }
        } elseif (is_array($this->cIDs) && !empty($this->cIDs)) {
            $query->innerJoin('p', 'CommunityStoreProductLocations', 'l', 'p.pID = l.pID and l.cID in (' . implode(',', array_map('intval', $this->cIDs)) . ')');
        }

        switch ($this->sortBy) {
            case "alpha":
                $query->orderBy('pName', $this->getSortByDirection());
                break;
            case "alpha_asc":
                $query->orderBy('pName', 'asc');
                break;
            case "alpha_desc":
                $query->orderBy('pName', 'desc');
                break;
            case "sku":
                $query->orderBy('pSKU', $this->getSortByDirection());
                break;
            case "sku_asc":
                $query->orderBy('pSKU', 'asc');
                break;
            case "sku_desc":
                $query->orderBy('pSKU', 'desc');
                break;
            case "price":
                $query->orderBy('pPrice', $this->getSortByDirection());
                break;
            case "price_asc":
                $query->orderBy('pPrice', 'asc');
                break;
            case "price_desc":
                $query->orderBy('pPrice', 'desc');
                break;
            case "active":
                $query->orderBy('pActive', $this->getSortByDirection());
                break;
            case "date":
                $query->orderBy('pDateAdded', $this->getSortByDirection());
                break;
            case "popular":
                $pr = new ProductReport();
                $pr->sortByPopularity();
                $products = $pr->getProducts();
                $pIDs = [];
                foreach ($products as $product) {
                    $pIDs[] = $product['pID'];
                }
                if (!empty($pIDs)) {
                    $query->addOrderBy('CASE WHEN p.pID IN (' . implode(',', $pIDs) . ') THEN 0 ELSE 1 END')
                        ->addOrderBy('FIELD (p.pID, ' . implode(',', $pIDs) . ')')
                        ->addOrderBy('pDateAdded', 'desc');  // finally, sort by date added
                } else {
                    $query->addOrderBy('pDateAdded', 'desc');  // default to sorting by date added
                }
                break;
            case "related":
                if (!empty($relatedids)) {
                    $query->addOrderBy('FIELD (p.pID, ' . implode(',', $relatedids) . ')');
                }
                break;
            case "category":
                $query->addOrderBy('categorySortOrder');
                break;
            case "group":
                if (!empty($validgids) && !$this->groupNoMatchAny) {
                    $query->addOrderBy('sortOrder');
                }
                break;
            case "random":
                $query->orderBy('RAND(' . $this->randomSeed . ')', null); break;
                break;
        }
        if ($this->featuredOnly) {
            $query->andWhere("pFeatured = 1");
        }
        if ($this->notFeaturedOnly) {
            $query->andWhere('pFeatured = 0');
        }
        if ($this->manufacturer) {
            $query->andWhere("pManufacturer = :pManufacturer")->setParameter('pManufacturer', $this->manufacturer);
        }

        $version = app()->make('config')->get('concrete.version');
        $version8 = version_compare($version, '9.0', '<');

        if ($this->saleOnly) {
            $query->andWhere("pSalePrice is not null");

            if ($version8) {
                $query->andWhere($query->expr()->orX('pSaleStart IS NULL',
                    $query->expr()->lte('pSaleStart', $query->createNamedParameter(date('Y-m-d H:i:s')))));

                $query->andWhere($query->expr()->orX('pSaleEnd IS NULL',
                    $query->expr()->gte('pSaleEnd', $query->createNamedParameter(date('Y-m-d H:i:s')))));
            } else {
                $query->andWhere($query->expr()->or('pSaleStart IS NULL',
                    $query->expr()->lte('pSaleStart', $query->createNamedParameter(date('Y-m-d H:i:s')))));

                $query->andWhere($query->expr()->or('pSaleEnd IS NULL',
                    $query->expr()->gte('pSaleEnd', $query->createNamedParameter(date('Y-m-d H:i:s')))));
            }
        }
        if (!$this->showOutOfStock) {
            $query->andWhere("pQty > 0 OR pQtyUnlim = 1");

            if ($version8) {
                $query->andWhere($query->expr()->orX('pDateAvailableStart IS NULL',
                    $query->expr()->lte('pDateAvailableStart', $query->createNamedParameter(date('Y-m-d H:i:s')))));

                $query->andWhere($query->expr()->orX('pDateAvailableEnd IS NULL',
                    $query->expr()->gte('pDateAvailableEnd', $query->createNamedParameter(date('Y-m-d H:i:s')))));
            } else {
                $query->andWhere($query->expr()->or('pDateAvailableStart IS NULL',
                    $query->expr()->lte('pDateAvailableStart', $query->createNamedParameter(date('Y-m-d H:i:s')))));

                $query->andWhere($query->expr()->or('pDateAvailableEnd IS NULL',
                    $query->expr()->gte('pDateAvailableEnd', $query->createNamedParameter(date('Y-m-d H:i:s')))));
            }
        }

        if ($this->activeOnly) {
            $query->andWhere("pActive = 1");
        }

        if ($this->inactiveOnly) {
            $query->andWhere("pActive = 0");
        }

        if ($this->productType && is_object($this->productType)) {
            $query->andWhere("pType = :pType")->setParameter('pType', $this->productType->getTypeID());
        }

        if ($this->sortBy == 'category') {
            $query->groupBy('p.pID, p.pName, p.pPrice, p.pActive, p.pDateAdded, categorySortOrder');
        } elseif ($this->sortBy == 'group' && !empty($validgids) && !$this->groupNoMatchAny) {
                $query->groupBy('p.pID, p.pName, p.pPrice, p.pActive, p.pDateAdded, sortOrder');
        } else {
            $query->groupBy('p.pID, p.pName, p.pPrice, p.pActive, p.pDateAdded');
        }

        if ($this->parentPageCID) {
            $parentPage = Page::getByID($this->parentPageCID);
            $children = $parentPage->getCollectionChildrenArray(1);

            $query->andWhere('cID IN (:childrenids)')
                ->setParameter('childrenids', $children, \Doctrine\DBAL\Connection::PARAM_STR_ARRAY);
        }

        if ($this->excludeCID) {

            $query->andWhere('cID <> (:excludeCID)')
                ->setParameter('excludeCID', $this->excludeCID);
        }



        if ($this->search) {
            $query->andWhere('pName like :search')->setParameter(':search', '%' . $this->search . '%')->orWhere('pSKU like :searchsku')->setParameter('searchsku', '%' . $this->search . '%');
        }

        $query->leftJoin('p', 'CommunityStoreProductSearchIndexAttributes', 'csi', 'p.pID = csi.pID');

        return $query;
    }

    public function getResult($queryRow)
    {
        return Product::getByID($queryRow['pID']);
    }

    protected function createPaginationObject()
    {
        $adapter = new DoctrineDbalAdapter($this->deliverQueryObject(), function ($query) {
            $query->resetQueryParts(['groupBy', 'orderBy'])->select('count(distinct p.pID)')->setMaxResults(1)->execute()->fetchColumn();
        });
        $pagination = new Pagination($this, $adapter);

        return $pagination;
    }

    public function getPaginationAdapter()
    {
        $adapter = new DoctrineDbalAdapter($this->deliverQueryObject(), function ($query) {

            $reset = ['groupBy', 'orderBy'];

            if (!$this->groupMatchAny) {
                $reset[] = 'having';
            }

            $query->resetQueryParts($reset)->select('count(distinct p.pID)')->setMaxResults(1);
        });

        return $adapter;
    }

    public function getTotalResults()
    {
        $query = $this->deliverQueryObject();
        return $query->resetQueryParts(['groupBy', 'orderBy'])->select('count(distinct p.pID)')->setMaxResults(1)->execute()->fetchColumn();
    }

    public function getResultIDs()
    {
        $query = $this->deliverQueryObject();
        $values = $query->execute()->fetchAll();

        $productids = [];

        foreach ($values as $val) {
            $productids[] = $val['pID'];
        }

        return $productids;
    }
}
