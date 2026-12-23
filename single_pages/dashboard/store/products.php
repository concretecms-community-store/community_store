<?php
defined('C5_EXECUTE') or die("Access Denied.");

use Concrete\Controller\Element\Attribute\Form;
use Concrete\Core\Page\Page;
use Concrete\Core\Support\Facade\Config;
use Concrete\Core\Support\Facade\Url;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\Product;
use Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductVariation\ProductVariation;
use Concrete\Package\CommunityStore\Src\CommunityStore\Utilities\AutoUpdaterQuantitiesFromVariations;
use Concrete\Core\Support\Facade\Log;

/**
 * @var Concrete\Core\Application\Service\FileManager $al
 * @var Concrete\Core\Entity\Attribute\Category $productAttributeCategory
 * @var array $pageTemplates
 * @var int $defaultTemplateID
 * @var array $taxClasses
 * @var bool $hideStockAvailabilityDates
 * @var bool $hideWholesalePrice
 * @var bool $hideCostPrice
 * @var bool $hideSize
 * @var bool $hideWeight
 * @var bool $hideBarcode
 * @var bool $hideVariationPrices
 * @var bool $hideVariationShippingFields
 * @var bool $hideSalePrice
 * @var bool $hideCustomerPriceEntry
 * @var bool $hideQuantityBasedPricing
 * @var bool $productDefaultActive
 * @var bool $productDefaultShippingNo
 * @var bool $variationDefaultUnlimited
 * @var string $actionDescription
 * @var ProductVariation $variationLookup []
 */

$app = \Concrete\Core\Support\Facade\Application::getFacadeApplication();
$listViews = ['view', 'updated', 'removed', 'success'];
$addViews = ['add', 'edit', 'save'];
$attributeViews = ['attributes', 'attributeadded', 'attributeremoved'];
$ps = $app->make('helper/form/page_selector');
$dh = $app->make('helper/date');

$editor = $app->make('editor');
$editor->getPluginManager()->deselect(array('autogrow'));

$version = $app->make('config')->get('concrete.version');
$badgeClass = ' badge ';
if (version_compare($version, '9.0', '<')) {
    $badgeClass = '';
}

?>

<?php if (in_array($controller->getAction(), $addViews)) { //if adding or editing a product
    $automaticProductQuantities = $app->make(AutoUpdaterQuantitiesFromVariations::class)->isEnabled();
    if (!isset($product) || !is_object($product)) {
        $product = new Product();
        $product->setIsUnlimited(true);
        $product->setIsTaxable(true);

        if (!$productDefaultShippingNo) {
            $product->setIsShippable(true);
        }

        if ($productDefaultActive) {
            $product->setIsActive(true);
        }

    } else {
        $images = $product->getImages();
        $options = $product->getOptions();
        $locationPages = $product->getLocationPages();
        $pgroups = $product->getGroupIDs();
    }

    $pID = $product->getID()
    ?>

    <?php if ($pID > 0) { ?>
        <div class="ccm-dashboard-header-buttons">

            <form class="pull-right float-end" method="post" id="delete" action="<?= Url::to('/dashboard/store/products/delete/', $pID) ?>">
                <?= $token->output('community_store'); ?>&nbsp;
                <button class="btn btn-danger"><?= t('Delete Product') ?></button>
            </form>

            <form class="pull-right float-end" method="get" id="duplicate" action="<?= Url::to('/dashboard/store/products/duplicate/', $pID) ?>">
                &nbsp;&nbsp;<button class="btn btn-default btn-secondary"><i class="fa fa-copy"></i> <?= t('Duplicate Product') ?></button>
            </form>

            <?php if ($page && !$page->isInTrash()) { ?>
                <div class="pull-right float-end">
                    <a class="btn btn-primary" target="_blank" href="<?= $page->getCollectionLink() ?>" target="_blank"><?= t('View Product Page'); ?></a>
                </div>
            <?php } ?>

            <script type="text/javascript">
                communityStoreDashboard.confirmSubmit('#delete', <?= json_encode(t('Are you sure you want to delete this product?')); ?>);
            </script>
        </div>
    <?php } ?>

    <form method="post" id="productForm">
        <?= $token->output('community_store'); ?>
        <input type="hidden" name="pID" value="<?= $product->getID() ?>"/>

        <div class="row">
            <div class="col-sm-3">
                <ul class="nav nav-pills nav-stacked flex-column">
                    <li class="nav-item active"><a class="nav-link text-primary" href="#product-overview" data-pane-toggle><?= t('Overview') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-descriptions" data-pane-toggle><?= t('Descriptions and Manufacturer') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-images" data-pane-toggle><?= t('Images') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-categories" data-pane-toggle><?= t('Categories and Groups') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-shipping" data-pane-toggle><?= t('Shipping') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-options" data-pane-toggle><?= t('Options and Variants') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-related" data-pane-toggle><?= t('Related Products') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-attributes" data-pane-toggle><?= t('Attributes') ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-digital" data-pane-toggle><?= t("Downloads and User Groups") ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-checkout" data-pane-toggle><?= t("Checkout Options") ?></a></li>
                    <li class="nav-item"><a class="nav-link text-primary" href="#product-page" data-pane-toggle><?= t('Detail Page') ?></a></li>
                </ul>
            </div>
            <div class="col-sm-9">
                <div id="product-header">

                    <?php
                    $fieldWidth1 = 8;
                    $fieldWidth2 = 4;
                    $showProductType = false;

                    if (!isset($productType) || !$productType) {
                        $productType = $product->getType();
                    }

                    if (count($producttypes)) {
                        $fieldWidth1 = 6;
                        $fieldWidth2 = 2;
                        $showProductType = true;

                        $producttypes = [''=>t('No Type')] + $producttypes;
                    } ?>

                    <div class="row">
                        <div class="col-md-<?= $fieldWidth1; ?> col">
                            <div class="form-group">
                                <?= $form->label("pName", t('Product Name')); ?>
                                <?= $form->text("pName", $product->getName(), ['required' => 'required']); ?>
                            </div>
                        </div>
                        <div class="col-md-<?= $fieldWidth2; ?> col">
                            <div class="form-group">
                                <?= $form->label("pSKU", t('Code / SKU')); ?>
                                <?= $form->text("pSKU", $product->getSKU(), ['maxlength' => 100]); ?>
                            </div>
                        </div>

                        <?php if ($showProductType) { ?>
                        <div class="col-md-4 col">
                            <div class="form-group">
                                <?= $form->label("pType", t('Product Type')); ?>
                                <?= $form->select('pType', $producttypes, $productType ? $productType->getTypeID() : ''); ?>
                            </div>

                        </div>
                        <?php } ?>

                    </div>
                    <hr/>

                </div>

                <div class="store-pane active" id="product-overview">
                    <div class="row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <?= $form->label("pActive", t('Active')); ?>
                                <?= $form->select("pActive", ['1' => t('Active'), '0' => t('Inactive')], $product->isActive() ? '1' : '0'); ?>
                            </div>
                        </div>
                        <div id="main-product-stock-level" class="col-lg-5<?= $automaticProductQuantities && $product->hasVariations() ? ' hidden d-none' : ''?>">
                        <div class="form-group">
                            <?= $form->label("pQty", t('Stock Level')); ?>
                            <?php $qty = $product->getStockLevel(); ?>
                            <div class="input-group">
                                <?= $form->number("pQty", $qty !== '' ? round($qty, 3) : '999', [($product->isUnlimited(true) ? 'disabled' : '') => ($product->isUnlimited(true) ? 'disabled' : ''), 'class' => 'cstore-qty-step']); ?>
                                <div class="input-group-addon input-group-text">
                                    <div class="form-check-inline">
                                    <?= $form->checkbox('pQtyUnlim', '1', $product->isUnlimited(true),  ['class'=>'form-check-input']) ?>
                                    <?= $form->label('pQtyUnlim', t('Unlimited'), ['class'=>'form-label form-check-label']) ?>
                                    </div>
                                </div>

                                <script>
                                    communityStoreDashboard.ready(function () {
                                        var dashboard = communityStoreDashboard;
                                        var byId = function (id) {
                                            return document.getElementById(id);
                                        };
                                        var onChange = function (id, handler) {
                                            var element = byId(id);
                                            if (element) {
                                                element.addEventListener('change', handler);
                                            }
                                            return element;
                                        };

                                        onChange('pQtyUnlim', function () {
                                            byId('pQty').disabled = this.checked;
                                            var backorders = byId('backorders');
                                            dashboard.toggle(backorders, backorders.style.display === 'none');
                                        });

                                        function updateDecimalQty()
                                        {
                                            var allowDecimalQty = byId('pAllowDecimalQty') && byId('pAllowDecimalQty').value == 1;
                                            dashboard.setHidden(byId('quantitystepscontainer'), !allowDecimalQty);
                                            var step;
                                            if (allowDecimalQty) {
                                                step = parseFloat(byId('pQtySteps').value);
                                                if (!step || step <= 0) {
                                                    step = 0.001;
                                                }
                                            } else {
                                                step = 1;
                                            }
                                            document.querySelectorAll('.cstore-qty-step').forEach(function (field) {
                                                field.setAttribute('step', step);
                                            });
                                        }
                                        updateDecimalQty();

                                        onChange('pAllowDecimalQty', updateDecimalQty);
                                        onChange('pQtySteps', updateDecimalQty);

                                        onChange('pQuantityPrice', function () {
                                            ['tieredoptionscontainer', 'tieredoptionsnote'].forEach(function (id) {
                                                var element = byId(id);
                                                dashboard.setHidden(element, !element.classList.contains('d-none'));
                                            });
                                        });

                                        onChange('pNoQty', function () {
                                            if (this.value == '1') {
                                                dashboard.setHidden(byId('quantityoptions'), true);
                                                dashboard.setHidden(byId('quantitystepscontainer'), true);
                                            } else {
                                                dashboard.setHidden(byId('quantityoptions'), false);
                                                updateDecimalQty();
                                            }
                                        });

                                        var updateVariations = function () {
                                            var hasVariations = byId('pVariations').checked;
                                            dashboard.setHidden(document.querySelectorAll('#variations, #variationnotice'), !hasVariations);
                                            <?php
                                            if ($automaticProductQuantities) {
                                                ?>
                                                dashboard.setHidden(byId('main-product-stock-level'), hasVariations);
                                                <?php
                                            }
                                            ?>
                                        };
                                        if (onChange('pVariations', updateVariations)) {
                                            updateVariations();
                                        }

                                        onChange('pType', function () {
                                            var changed = this.value != <?= json_encode($product->getType() ? (string) $product->getType()->getTypeID() : ''); ?>;
                                            dashboard.setHidden(byId('attributeChangeNotice'), !changed);
                                            dashboard.setHidden(byId('attributeList'), changed);
                                        });

                                        document.querySelectorAll('input[name^="pvQtyUnlim"]').forEach(function (checkbox) {
                                            checkbox.addEventListener('change', function () {
                                                checkbox.closest('.input-group').querySelectorAll('.ccm-input-number').forEach(function (field) {
                                                    field.readOnly = checkbox.checked;
                                                });
                                            });
                                        });

                                        <?php if ($controller->getAction() == 'add') { ?>
                                        byId('pName').focus();
                                        <?php } ?>
                                    });
                                </script>
                            </div>

                        </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group" id="backorders" <?= ($product->isUnlimited(true) ? 'style="display: none"' : ''); ?>>
                                <?= $form->label("pBackOrder", t('Allow Back Orders')); ?>
                                <?= $form->select("pBackOrder", ['1' => t('Yes'), '0' => t('No')], $product->allowBackOrders() ? '1' : '0'); ?>
                            </div>
                        </div>
                    </div>

                    <div class="<?= ($hideStockAvailabilityDates ? 'hidden d-none' : ''); ?>">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <?= $form->label("pDateAvailableStart", t('Stock Available From')); ?>
                                    <?= $app->make('helper/form/date_time')->datetime('pDateAvailableStart', $product->getDateAvailableStart()); ?>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <?= $form->label("pDateAvailableEnd", t('Stock Available Until')); ?>
                                    <?= $app->make('helper/form/date_time')->datetime('pDateAvailableEnd', $product->getDateAvailableEnd()); ?>
                                </div>
                            </div>
                        </div>
                        <hr />
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <?php
                                $priceclass = 'nonpriceentry';
                                $defaultpriceclass = 'priceentry';
                                if ($product->allowCustomerPrice()) {
                                    $priceclass .= ' hidden d-none';
                                } else {
                                    $defaultpriceclass .= ' hidden d-none';
                                }
                                ?>
                                <?= $form->label("pPrice", t("Price"), ['class' => $priceclass]); ?>
                                <?= $form->label("pPrice", t("Default Price"), ['class' => $defaultpriceclass]); ?>
                                <div class="input-group">
                                    <div class="input-group-addon input-group-text">
                                        <?= Config::get('community_store.symbol'); ?>
                                    </div>
                                    <?php $price = $product->getBasePrice(); ?>
                                    <?= $form->number("pPrice", $price, ['step'=>'0.01', 'placeholder' => ($product->allowCustomerPrice() ? t('No Price Set') : '')]); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 <?= ($hideWholesalePrice ? 'hidden d-none' : ''); ?>">
                            <div class="form-group nonpriceentry <?= ($product->allowCustomerPrice() ? 'hidden' : '');?> ">
                                <?= $form->label("pWholesalePrice", t('Wholesale Price'), array('class'=>$priceclass));?>
                                <div class="input-group">
                                    <div class="input-group-addon input-group-text">
                                        <?= Config::get('community_store.symbol');?>
                                    </div>
                                    <?php $wholesalePrice = $product->getWholesalePriceValue(); ?>
                                    <?= $form->number("pWholesalePrice", $wholesalePrice, ['step'=>'0.01', 'placeholder'=>t('No Wholesale Price Set')]);?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 <?= ($hideCostPrice ? 'hidden d-none' : ''); ?>">
                            <div class="form-group">
                                <?= $form->label("pCostPrice", t('Cost Price'), array('class'=>$priceclass));?>
                                <div class="input-group">
                                    <div class="input-group-addon input-group-text">
                                        <?= Config::get('community_store.symbol');?>
                                    </div>
                                    <?php $costPrice = $product->getCostPrice(); ?>
                                    <?= $form->number("pCostPrice", $costPrice, ['step'=>'0.01', 'placeholder'=>t('No Cost Price Set')]);?>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="row <?= ($hideCustomerPriceEntry ? 'hidden d-none' : ''); ?>">
                        <div class="col-md-6">
                            <div class="form-group">
                                <?= $form->checkbox('pCustomerPrice', '1', $product->allowCustomerPrice()) ?>
                                <?= $form->label('pCustomerPrice', t('Allow customer to enter price')) ?>
                            </div>
                        </div>
                    </div>



                    <div class="row <?= ($hideSalePrice ? 'hidden d-none' : ''); ?>">

                        <div class="col-md-6">
                            <div class="form-group nonpriceentry <?= ($product->allowCustomerPrice() ? 'hidden d-none' : ''); ?>">
                                <?= $form->label("pSalePrice", tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Sale Price'), ['class' => $priceclass]); ?>
                                <div class="input-group">
                                    <div class="input-group-addon input-group-text">
                                        <?= Config::get('community_store.symbol'); ?>
                                    </div>
                                    <?php $salePrice = $product->getSalePriceValue(); ?>
                                    <?= $form->number("pSalePrice", $salePrice, ['step'=>'0.01', 'placeholder' => tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'No Sale Price Set')]); ?>
                                </div>
                                <span class="help-block <?=($salePrice ? 'hidden d-none' : ''); ?>" id="saleNote">
                                    <?= tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Enter a value to set start and end dates for the sale') ?>
                                </span>

                                <script>
                                    communityStoreDashboard.ready(function () {
                                        var dashboard = communityStoreDashboard;

                                        document.getElementById('pSalePrice').addEventListener('keyup', function () {
                                            dashboard.setHidden(document.querySelectorAll('.saleDates'), !this.value);
                                            dashboard.setHidden(document.getElementById('saleNote'), !!this.value);
                                        });

                                        document.getElementById('pCustomerPrice').addEventListener('change', function () {
                                            dashboard.setHidden(document.querySelectorAll('.priceentry'), !this.checked);
                                            dashboard.setHidden(document.querySelectorAll('.nonpriceentry'), this.checked);
                                        });
                                    });
                                </script>

                            </div>
                        </div>

                    </div>
                    <div class="row saleDates <?=($salePrice ? '' : 'hidden d-none'); ?>">
                        <div class="col-md-12">

                            <div class="form-group nonpriceentry <?= ($product->allowCustomerPrice() ? 'hidden d-none' : ''); ?>">
                                <?= $form->label("pSaleStart", tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Sale Start')); ?>
                                <?= $app->make('helper/form/date_time')->datetime('pSaleStart', $product->getSaleStart()); ?>
                            </div>

                        </div>

                        <div class="col-md-12">

                            <div class="form-group nonpriceentry <?= ($product->allowCustomerPrice() ? 'hidden d-none' : ''); ?>">
                                <?= $form->label("pSaleEnd", tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Sale End')); ?>
                                <?= $app->make('helper/form/date_time')->datetime('pSaleEnd', $product->getSaleEnd()); ?>
                            </div>
                            <style>
                                #ui-datepicker-div {
                                    z-index: 100 !important;
                                }
                            </style>
                        </div>

                    </div>
                    <div class="row priceentry <?= ($product->allowCustomerPrice() ? '' : 'hidden d-none'); ?>">
                        <div class="col-md-4">
                            <div class="form-group">
                                <?= $form->label("pPriceMinimum", t('Minimum Price')); ?>
                                <div class="input-group">
                                    <div class="input-group-addon input-group-text">
                                        <?= Config::get('community_store.symbol'); ?>
                                    </div>
                                    <?php $minimumPrice = $product->getPriceMinimum(); ?>
                                    <?= $form->number("pPriceMinimum", $minimumPrice, ['step'=>'0.01', 'placeholder' => t('No Minimum Price')]); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <?= $form->label("pPriceMaximum", t('Maximum Price')); ?>
                                <div class="input-group">
                                    <div class="input-group-addon input-group-text">
                                        <?= Config::get('community_store.symbol'); ?>
                                    </div>
                                    <?php $maximumPrice = $product->getPriceMaximum(); ?>
                                    <?= $form->number("pPriceMaximum", $maximumPrice, ['step'=>'0.01', 'placeholder' => t('No Maximum Price')]); ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                            <?= $form->label('pPriceSuggestions', t('Price Suggestions')) ?>
                            <?= $form->text('pPriceSuggestions', $product->getPriceSuggestions(), ['placeholder' => t('e.g. 10,20,30')]) ?>
                            </div>
                        </div>
                    </div>

                    <div class="row nonpriceentry <?= ($product->allowCustomerPrice() ? 'hidden d-none' : ''); ?> <?= ($hideQuantityBasedPricing ? 'hidden d-none' : ''); ?>">

                        <div class="col-md-12">
                            <div class="form-group">
                                <?= $form->checkbox('pQuantityPrice', '1', $product->hasQuantityPrice()) ?>
                                <?= $form->label('pQuantityPrice', t('Quantity based pricing')) ?>
                                <span id="tieredoptionsnote" class="help-block <?= $product->hasQuantityPrice() ? '' : 'hidden d-none' ?>">
                                    <?= tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Note: quantity based pricing is not overridden by a sale price') ?>
                                </span>
                            </div>
                        </div>

                        <div id="tieredoptionscontainer" class="col-md-12  <?= $product->hasQuantityPrice() ? '' : 'hidden d-none' ?>">

                            <div id="tierscontainer">
                                <div class="row">
                                    <div class="col-md-3"><strong><?= tc('QuantityStart', 'From'); ?></strong></div>
                                    <div class="col-md-3"><strong><?= tc('QuantityEnd', 'To'); ?></strong></div>
                                    <div class="col-md-3"><strong><?= t('Price'); ?></strong></div>
                                    <th class="col-md-3"></th>
                                </div>
                            </div>

                            <p><a href="#" data-action="add-tier" class="btn btn-secondary btn-default"><?= t('Add Tier'); ?></a></p>


                            <template id="price-tier-template">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <input type="text" name="ptFrom[]" class="form-control ccm-input-text" data-value="from">
                                        </div>
                                    </div>

                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <input type="text" name="ptTo[]" class="form-control ccm-input-text" data-value="to">
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="form-group">
                                            <div class="input-group">
                                                <div class="input-group-addon input-group-text">
                                                    <?= h(Config::get('community_store.symbol')); ?>
                                                </div>
                                                <input type="number" name="ptPrice[]" class="form-control ccm-input-text" step="0.01" data-value="price">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-1">
                                        <a href="#" data-action="delete-tier" class="btn btn-sm btn-danger remove"><i class="fa fa-times"></i></a>
                                    </div>
                                </div>
                            </template>

                            <script type="text/javascript">
                                function addtier(values) {
                                    var tiersContainer = document.getElementById('tierscontainer');
                                    tiersContainer.appendChild(communityStoreDashboard.renderTemplate('price-tier-template', values));
                                }

                                function deletetier(tier) {
                                    tier.remove();

                                    if (document.querySelectorAll('#tierscontainer .row').length == 1) {
                                        addtier();
                                    }
                                }

                                document.addEventListener('click', function (e) {
                                    var link = e.target.closest('[data-action="add-tier"], [data-action="delete-tier"]');
                                    if (!link) {
                                        return;
                                    }
                                    e.preventDefault();
                                    if (link.getAttribute('data-action') === 'add-tier') {
                                        addtier();
                                    } else {
                                        deletetier(link.closest('.row'));
                                    }
                                });

                                communityStoreDashboard.ready(function () {
                                    //load up existing price tiers
                                    <?php
                                    $priceTiers = $product->getPriceTiers();

                                    if ($priceTiers) {
                                        foreach ($priceTiers as $priceTier) {
                                            ?>
                                    addtier({
                                        from: <?= json_encode((string) $priceTier->getFrom()); ?>,
                                        to: <?= json_encode((string) $priceTier->getTo()); ?>,
                                        price: <?= json_encode((string) $priceTier->getPrice()); ?>
                                    });
                                            <?php
                                        }
                                    }
                                    ?>

                                    if (document.querySelectorAll('#tierscontainer .row').length == 1) {
                                        addtier();
                                    }
                                });
                            </script>

                        </div>

                    </div>

                    <hr />
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <?= $form->label("pTaxable", t('Taxable')); ?>
                                <?= $form->select("pTaxable", ['1' => t('Yes'), '0' => t('No')], $product->isTaxable() ? '1' : '0'); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <?= $form->label("pTaxClass", t('Tax Class')); ?>
                                <?= $form->select("pTaxClass", $taxClasses, $product->getTaxClassID()); ?>
                            </div>
                        </div>
                    </div>
                    <hr />

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <?= $form->label("pNoQty", t('Offer quantity selection')); ?>
                                <?= $form->select("pNoQty", ['0' => t('Yes'), '1' => t('No, only allow one of this product in a cart')], !$product->allowQuantity()); ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <?= $form->label("pQtyLabel", t('Quantity Label')); ?>
                                <?= $form->text("pQtyLabel", $product->getQtyLabel(), ['placeholder' => t('e.g. cm'), 'maxlength'=>100]); ?>
                            </div>
                        </div>

                    </div>


                    <div class="row <?= !$product->allowQuantity() ? 'hidden d-none' : ''; ?>" id="quantityoptions">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <?= $form->label("pAllowDecimalQty", t('Allow Decimal Quantities')); ?>
                                <?= $form->select("pAllowDecimalQty", ['0' => t('No, whole number quantities only'), '1' => t('Yes')], $product->getAllowDecimalQty()); ?>
                            </div>
                        </div>
                        <div class="col-lg-4 <?= ($product->getAllowDecimalQty() ? '' : 'hidden d-none'); ?>" id="quantitystepscontainer">
                            <div class="form-group">
                                <?= $form->label("pQtySteps", t('Quantity Steps')); ?>
                                <?= $form->number("pQtySteps", $product->getQtySteps() > 0 ? round($product->getQtySteps(), 4) : '', ['min' => 0, 'step' => 0.001, 'placeholder' => t('e.g. 0.1')]); ?>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <?= $form->label("pMaxQty", t('Maximum Quantity In Cart')); ?>
                                <?= $form->number("pMaxQty", $product->getMaxQty(), ['min' => 0, 'class' => 'cstore-qty-step']); ?>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <?php $outOfStockMessage = $product->getOutOfStockMessage(); ?>
                                <?= $form->label("pOutOfStockMessage", t('Out of Stock Message')); ?>
                                <?= $form->text("pOutOfStockMessage", $product->getOutOfStockMessage(), ['placeholder'=>t('Out of Stock'), 'maxlength'=>200]); ?>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <?= $form->label("pAddToCartText", t('Add To Cart Button Text')); ?>
                                <?= $form->text("pAddToCartText", $product->getAddToCartText(), ['placeholder'=>t('Add to Cart'), 'maxlength'=>120]); ?>
                            </div>
                        </div>
                    </div>


                    <hr />

                    <?php if ($controller->getAction() == 'edit') { ?>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <?= $form->label("pDateAdded", t('Date Added')); ?>
                                    <?= $app->make('helper/form/date_time')->datetime('pDateAdded', $product->getDateAdded()); ?>
                                </div>
                                <style>
                                    #ui-datepicker-div {
                                        z-index: 100 !important;
                                    }
                                </style>
                            </div>

                            <div class="col-md-12">
                                <div class="form-group">
                                    <?= $form->label("pDateUpdated", t('Last Updated')); ?>
                                    <div class="form-control-static">
                                        <?= $dh->formatDateTime($product->getDateUpdated()); ?>
                                    </div>
                                </div>
                            </div>
                        </div>



                    <?php } ?>

                </div><!-- #product-overview -->

                <div class="store-pane" id="product-descriptions">

                    <div class="form-group">
                        <?= $form->label("pDesc", t('Short Description')); ?><br>
                        <?php
                        echo $editor->outputStandardEditor('pDesc', $product->getDescriptionEdit());
                        ?>
                    </div>

                    <div class="form-group">
                        <?= $form->label("pDetail", t('Product Details (Long Description)')); ?><br>
                        <?php
                        echo $editor->outputStandardEditor('pDetail', $product->getDetailEdit());
                        ?>
                    </div>

                    <div class="form-group">
                        <?= $form->label("pManufacturer", t('Brand / Manufacturer')); ?>
                        <?= $form->select('pManufacturer', $manufacturers, $product->getManufacturer() ? $product->getManufacturer()->getID() : '',  ['class' => 'selectize']); ?>
                    </div>



                    <div class="form-group<?= $hideBarcode ? ' hidden d-none' : '' ?>">
                        <?= $form->label("pBarcode", t('Barcode')); ?>
                        <?= $form->text("pBarcode", $product->getBarcode()); ?>
                    </div>


                </div><!-- #product-descriptions -->

                <div class="store-pane" id="product-images">

                    <div class="form-group">
                        <?= $form->label('pfID', t('Primary Product Image')); ?>
                        <?php $pfID = $product->getImageID(); ?>
                        <?= $al->image('ccm-image', 'pfID', t('Choose Image'), $pfID ? File::getByID($pfID) : null); ?>
                    </div>

                    <?= $form->label('', t('Additional Images')); ?>

                    <ul class="list-group multi-select-list multi-select-sortable" id="additional-image-list">
                        <?php foreach ($product->getimagesobjects() as $file) {
                            if ($file) {
                                $thumb = $file->getListingThumbnailImage();
                                if ($thumb) {
                                    echo '<li class="list-group-item">' . $thumb . ' ' . h($file->getTitle()) . '<a><i class="float-end pull-right fa fa-minus-circle"></i></a><input type="hidden" name="pifID[]" value="' . $file->getFileID() . '" /></li>';
                                }
                            }
                        }
                        ?>
                    </ul>

                    <div href="#" id="launch_additional" data-launch="file-manager" class="ccm-file-selector">
                        <div class="ccm-file-selector-choose-new btn btn-secondary"><?= t('Choose Images'); ?></div>
                    </div>
                    <script type="text/javascript">
                        communityStoreDashboard.ready(function () {
                            var imageList = document.getElementById('additional-image-list');

                            document.getElementById('launch_additional').addEventListener('click', function (e) {
                                e.preventDefault();

                                var options = {
                                    multipleSelection: true, filters: [{field: 'type', type: '<?= \Concrete\Core\File\Type\Type::T_IMAGE; ?>'}]
                                };

                                ConcreteFileManager.launchDialog(function (data) {
                                    ConcreteFileManager.getFileDetails(data.fID, function (r) {
                                        for (var i in r.files) {
                                            var file = r.files[i];
                                            var item = communityStoreDashboard.listItem(file.title, 'pifID[]', file.fID);
                                            item.insertAdjacentHTML('afterbegin', file.resultsThumbnailImg + ' ');
                                            imageList.appendChild(item);
                                        }
                                    });
                                }, options);
                            });

                            communityStoreDashboard.sortable(imageList);
                            communityStoreDashboard.removableList(imageList);
                        });
                    </script>

                </div><!-- #product-images -->

                <div class="store-pane" id="product-categories">
                    <?= $form->label('', t("Categorized under pages")); ?>

                    <div class="form-group" id="page_pickers">

                        <ul class="list-group multi-select-list multi-select-sortable" id="pagelocations">
                            <?php
                            if (!empty($locationPages)) {
                                foreach ($locationPages as $location) {
                                    if ($location) {
                                        $locationpage = Page::getByID($location->getCollectionID());
                                        if ($locationpage) {
                                            echo '<li class="list-group-item">' . h($locationpage->getCollectionName()) . ' <a><i class="float-end pull-right fa fa-minus-circle"></i></a> <input type="hidden" name="cID[]" value="' . $location->getCollectionID() . '" /></li>';
                                        }
                                    }
                                }
                            }
                            ?>
                        </ul>

                        <script type="text/javascript">
                            communityStoreDashboard.ready(function () {
                                communityStoreDashboard.sortable('#pagelocations');
                            });
                        </script>

                        <div class="page_picker">
                            <?= $ps->selectPage('noneselection'); ?>
                        </div>
                    </div>

                    <?= $form->label('', t('In product groups')); ?>
                    <div class="ccm-search-field-content ccm-search-field-content-select2">
                        <select multiple="multiple" name="pProductGroups[]" class="existing-select2 select2-select" style="width: 100%"
                                placeholder="<?= (empty($productgroups) ? t('No Product Groups Available') : t('Select Product Groups')); ?>">
                            <?php
                            if (!empty($productgroups)) {
                                if (!isset($pgroups) || !is_array($pgroups)) {
                                    $pgroups = [];
                                }
                                foreach ($productgroups as $pgkey => $pglabel) { ?>
                                    <option value="<?= $pgkey; ?>" <?= (in_array($pgkey, $pgroups) ? 'selected="selected"' : ''); ?>>  <?= h($pglabel); ?></option>
                                <?php }
                            } ?>
                        </select>
                    </div>

                    <br />
                    <div class="form-group">
                        <?= $form->label("pFeatured", t('Featured Product')); ?>
                        <?= $form->select("pFeatured", ['0' => t('No'), '1' => t('Yes')], $product->isFeatured() ? '1' : '0'); ?>
                    </div>


                    <script>
                        communityStoreDashboard.ready(function () {
                            var pageLocations = document.getElementById('pagelocations');

                            document.querySelectorAll('select.existing-select2').forEach(function (select) {
                                communityStoreDashboard.select(select);
                            });

                            communityStoreDashboard.removableList(pageLocations);

                            Concrete.event.bind('ConcreteSitemap', function (e, instance) {
                                Concrete.event.bind('SitemapSelectPage', function (e, data) {
                                    if (data.instance == instance) {
                                        Concrete.event.unbind(e);

                                        if (!pageLocations.querySelector('input[value="' + parseInt(data.cID, 10) + '"]')) {
                                            pageLocations.appendChild(communityStoreDashboard.listItem(data.title, 'cID[]', data.cID));
                                        }

                                        var pickers = document.querySelectorAll('.page_picker > div');
                                        communityStoreDashboard.toggle(pickers, false);

                                        setTimeout(function () {
                                            document.querySelectorAll('#product-categories a[data-page-selector-action=clear]').forEach(function (link) {
                                                link.click();
                                            });
                                            communityStoreDashboard.toggle(pickers, true);
                                        }, 1000);
                                    }
                                });
                            });
                        });
                    </script>

                    <style>
                        .picker_hidden {
                            display: none;
                        }
                    </style>
                </div><!-- #product-categories -->

                <div class="store-pane" id="product-shipping">

                    <div class="form-group">
                        <?= $form->label("pShippable", t('Product is Shippable')); ?>
                        <?= $form->select("pShippable", ['1' => t('Yes'), '0' => t('No')], ($product->isShippable() ? '1' : '0')); ?>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group<?= $hideWeight ? ' hidden d-none' : '' ?>">
                                <?= $form->label("pWeight", t('Weight')); ?>
                                <div class="input-group">
                                    <?php $weight = $product->getWeight(); ?>
                                    <?= $form->number('pWeight', $weight ? $weight : '0', ['step'=>'0.01']) ?>
                                    <div class="input-group-addon input-group-text"><?= Config::get('community_store.weightUnit') ?></div>
                                </div>
                            </div>

                            <div class="form-group">
                                <?= $form->label("pNumberItems", t('Number Of Items')); ?>
                                <?= $form->number('pNumberItems', $product->getNumberItems(), ['min' => 0, 'step' => 1]) ?>
                            </div>
                            <div class="form-group">
                                <?= $form->label("pSeperateShip", t('Product can be packaged with other items')); ?>
                                <?= $form->select("pSeperateShip", ['0' => t('Yes'), '1' => t('No, must be shipped as separate package')], ($product->isSeparateShip() ? '1' : '0')); ?>
                            </div>
                        </div>
                        <div class="col-md-6<?= $hideSize ? ' hidden d-none' : '' ?>">
                            <div class="form-group">
                                <div class="form-group">
                                    <?= $form->label("pLength", t('Length')); ?>
                                    <div class="input-group">
                                        <?php $length = $product->getLength(); ?>
                                        <?= $form->number('pLength', $length ? $length : '0', ['step'=>'0.01','min'=>0]) ?>
                                        <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <?= $form->label("pWidth", t('Width')); ?>
                                    <div class="input-group">
                                        <?php $width = $product->getWidth(); ?>
                                        <?= $form->number('pWidth', $width ? $width : '0', ['step'=>'0.01','min'=>0]) ?>
                                        <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <?= $form->label("pHeight", t('Height')); ?>
                                    <div class="input-group">
                                        <?php $height = $product->getHeight(); ?>
                                        <?= $form->number('pHeight', $height ? $height : '0', ['step'=>'0.01','min'=>0]) ?>
                                        <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <?= $form->label("pStackedHeight", t('Stacked Height')); ?>
                                    <div class="input-group">
                                        <?php $height = $product->getStackedHeight(); ?>
                                        <?= $form->number('pStackedHeight', $height ? $height : '0', ['step'=>'0.01','min'=>0]) ?>
                                        <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row <?= Config::get('community_store.multiplePackages') ? '' : 'hidden d-none'; ?>">
                        <div class="col-md-12">
                            <div class="form-group">
                                <?= $form->label("pPackageData", t('Or, Package(s) Data')); ?>
                                <?= $form->textarea('pPackageData', $product->getPackageData(), ['rows' => 4, 'placeholder' => t(/* i18n: %s is a weight unit */'%s LENGTHxWIDTHxHEIGHT', strtoupper(Config::get('community_store.weightUnit')))]) ?>
                                <span class="help-block">
                                    <?= t('Values entered will override individual set weights and sizes'); ?>
                                    <br/>
                                    <?= t('Enter packages on new lines, using the format:'); ?>
                                    <br/>
                                    <?= t(/* i18n: %s is a weight unit */'%s LENGTHxWIDTHxHEIGHT', strtoupper(Config::get('community_store.weightUnit'))); ?>
                                    <br/>
                                    <?= t('E.g. 10 4x6x8'); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                </div><!-- #product-shipping -->

                <div class="store-pane" id="product-options">

                    <?= $form->label('', t("Options")); ?>
                    <div id="product-options-container"></div>

                    <div class="clearfix mt-3">
                        <h4><?= t('Add'); ?></h4>
                        <span class="btn btn-sm btn-primary" id="btn-add-option-group"><?= t('Option List') ?></span>
                        <span class="btn btn-sm btn-primary" id="btn-add-text"><?= t('Text Input') ?></span>
                        <span class="btn btn-sm btn-primary" id="btn-add-textarea"><?= t('Text Area') ?></span>
                        <span class="btn btn-sm btn-primary" id="btn-add-checkbox"><?= t('Checkbox') ?></span>
                        <span class="btn btn-sm btn-primary" id="btn-add-hidden"><?= t('Hidden Value') ?></span>
                        <span class="btn btn-sm btn-primary" id="btn-add-static"><?= t('Content') ?></span>
                    </div>

                    <!-- THE TEMPLATE WE'LL USE FOR EACH OPTION GROUP -->
                    <template id="option-group-template">
                        <div class="card panel panel-default option-group clearfix mb-3">
                            <div class="panel-heading card-title ps-3 pt-3 pe-3">

                                <div class="row">
                                    <div class="col-md-6">
                                        <h3 class="panel-title"><i class="fa fa-arrows-alt drag-handle mr-2"></i> <span data-text="poLabel"></span></h3>
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <a href="#" data-action="delete-option-group" class="btn btn-sm btn-delete-item btn-danger float-end" title="<?= h(t('Delete the Option Group')) ?>"><i class="fa fa-times"></i> <?= t('Remove') ?></a>
                                    </div>
                                </div>
                            </div>
                            <div class="panel-body card-body">

                                <div class="row">
                                    <input data-show-types="static" type="hidden" name="poName[]" data-value="poType">
                                    <input data-show-types="static" type="hidden" name="poHandle[]" data-value="poHandle">

                                    <div class="col-md-5" data-hide-types="static">
                                        <div class="form-group">
                                            <label class="control-label"><?= t('Option Name'); ?></label>
                                            <input type="text" class="form-control" name="poName[]" data-value="poName">
                                        </div>
                                    </div>
                                    <div class="col-md-4" data-hide-types="static">
                                        <div class="form-group">
                                            <label class="control-label"><?= t('Option Handle'); ?></label>
                                            <input type="text" class="form-control" name="poHandle[]" placeholder="<?= h(t('Optional')); ?>" data-value="poHandle">
                                        </div>
                                    </div>

                                    <div class="col-md-3" data-show-types="select">
                                        <div class="form-group">
                                            <label class="control-label"><?= t('In Variants'); ?></label>
                                            <select class="form-control form-select" name="poIncludeVariations[]" data-value="poIncludeVariations">
                                                <option value="1"><?= t('Yes'); ?></option>
                                                <option value="0"><?= t('No'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                    <input data-hide-types="select" type="hidden" value="0" name="poIncludeVariations[]"/>

                                    <div class="col-md-3" data-hide-types="static">
                                        <div class="form-group">
                                            <label class="control-label"><?= t('Required'); ?></label>
                                            <select class="form-control form-select" name="poRequired[]" data-value="poRequired">
                                                <option value="0"><?= t('No'); ?></option>
                                                <option value="1"><?= t('Yes'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                    <input data-show-types="static" type="hidden" value="0" name="poRequired[]"/>
                                </div>

                                <div class="row" data-hide-types="hidden static">
                                    <div class="col-md-9">
                                        <div class="form-group">
                                            <label class="control-label"><?= t('Option Details');?></label>
                                            <textarea rows="1" placeholder="<?= h(t('Optional - help text for an option')); ?>" class="form-control" name="poDetails[]" data-value="poDetails"></textarea>
                                        </div>
                                    </div>

                                    <div class="col-md-3" data-show-types="select">
                                        <div class="form-group">
                                            <label class="control-label"><?= t('Display Type'); ?></label>
                                            <select class="form-control form-select" name="poDisplayType[]" data-value="poDisplayType">
                                                <option value="select"><?= t('Drop-down'); ?></option>
                                                <option value="radio"><?= t('Radio Buttons'); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                    <input data-hide-types="select" type="hidden" value="" name="poDisplayType[]"/>
                                </div>
                                <input data-show-types="hidden static" type="hidden" value="" name="poDisplayType[]"/>
                                <input data-show-types="hidden" type="hidden" value="" name="poDetails[]"/>

                                <div class="row" data-show-types="static">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <textarea rows="3" class="form-control staticfield" name="poDetails[]" data-value="poDetails"></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div data-show-types="select">
                                    <hr/>
                                    <div class="option-group-item-container"></div>
                                    <p><a href="#" data-action="add-option-item" class="btn btn-default btn-secondary"><?= t('Add Option') ?></a></p>
                                </div>
                            </div>
                            <input type="hidden" name="poID[]" data-value="poID">
                            <input type="hidden" name="poType[]" data-value="poType">
                            <input type="hidden" name="poSort[]" class="option-group-sort">
                        </div>
                    </template>
                    <script type="text/javascript">
                        function indexOptionGroups() {
                            document.querySelectorAll('#product-options-container .option-group').forEach(function (group, i) {
                                group.querySelectorAll('.option-group-sort').forEach(function (field) {
                                    field.value = i;
                                });
                                group.setAttribute('data-order', i);
                                group.querySelectorAll('.optGroupID').forEach(function (field) {
                                    field.setAttribute('name', 'optGroup' + i + '[]');
                                });
                            });
                        }

                        function showVariationChangeNotice() {
                            communityStoreDashboard.setHidden(document.getElementById('variationshider'), true);
                            communityStoreDashboard.setHidden(document.getElementById('changenotice'), false);
                        }

                        function deleteOptionGroup(group) {
                            var variationeffect = group.querySelector('select[name="poIncludeVariations[]"]');

                            if (variationeffect && variationeffect.value == 1) {
                                showVariationChangeNotice();
                            }

                            group.remove();

                            indexOptionGroups();
                        }

                        communityStoreDashboard.ready(function () {
                            document.addEventListener('change', function (e) {
                                if (e.target.matches('select[name="poIncludeVariations[]"]')) {
                                    showVariationChangeNotice();
                                    communityStoreDashboard.setHidden(document.getElementById('changewarning'), false);
                                }
                            });

                            //Define container and items
                            var optionsContainer = document.getElementById('product-options-container');

                            //Make items sortable. If we re-sort them, re-index them.
                            communityStoreDashboard.sortable(optionsContainer, {
                                handle: '.panel-heading',
                                onEnd: indexOptionGroups
                            });

                            var addOptionGroup = function (values) {
                                values = Object.assign({
                                    poDisplayType: 'select',
                                    poRequired: '0',
                                    poIncludeVariations: '0'
                                }, values);

                                var group = communityStoreDashboard.renderTemplate('option-group-template', values, values.poType);
                                group.setAttribute('data-order', optionsContainer.querySelectorAll('.option-group').length);
                                optionsContainer.appendChild(group);

                                var itemContainer = group.querySelector('.option-group-item-container');
                                if (itemContainer) {
                                    initOptionItemsSortable(itemContainer);
                                }

                                indexOptionGroups();

                                return group;
                            };

                            optionsContainer.addEventListener('click', function (e) {
                                var link = e.target.closest('[data-action="delete-option-group"], [data-action="add-option-item"]');
                                if (!link) {
                                    return;
                                }
                                e.preventDefault();
                                var group = link.closest('.option-group');
                                if (link.getAttribute('data-action') === 'delete-option-group') {
                                    deleteOptionGroup(group);
                                } else {
                                    addOptionItem(group);
                                }
                            });

                            //load up existing option groups
                            <?php

                            $labels = [];
                            $labels['select'] = t('Option List');
                            $labels['text'] = t('Text Input');
                            $labels['textarea'] = t('Text Area');
                            $labels['checkbox'] = t('Checkbox');
                            $labels['hidden'] = t('Hidden Value');
                            $labels['static'] = t('Content');

                            if (isset($options) && $options) {
                                foreach ($options as $option) {
                                    $type = $option->getType();

                                    if (!$type) {
                                        $type = 'select';
                                    }
                                    ?>
                            addOptionGroup({
                                poName: <?= json_encode($option->getName()) ?>,
                                poID: <?= json_encode($option->getID()) ?>,
                                poType: <?= json_encode($type) ?>,
                                poDisplayType: <?= json_encode($option->getDisplayType()) ?>,
                                poLabel: <?= json_encode($labels[$type]); ?>,
                                poHandle: <?= json_encode($option->getHandle()); ?>,
                                poDetails: <?= json_encode(str_replace('~~~', '', $option->getDetails())); ?>,
                                poRequired: '<?= $option->getRequired() ? 1 : 0; ?>',
                                poIncludeVariations: '<?= $option->getIncludeVariations() ? 1 : 0; ?>',
                            });
                                    <?php
                                }
                            }
                            ?>

                            var newOptionTypes = {
                                'btn-add-option-group': 'select',
                                'btn-add-text': 'text',
                                'btn-add-textarea': 'textarea',
                                'btn-add-checkbox': 'checkbox',
                                'btn-add-hidden': 'hidden',
                                'btn-add-static': 'static'
                            };
                            var newOptionLabels = <?= json_encode($labels); ?>;

                            Object.keys(newOptionTypes).forEach(function (buttonID) {
                                var type = newOptionTypes[buttonID];

                                document.getElementById(buttonID).addEventListener('click', function () {
                                    addOptionGroup({
                                        poType: type,
                                        poDisplayType: type === 'select' ? 'select' : '',
                                        poLabel: newOptionLabels[type]
                                    });

                                    if (type === 'static') {
                                        initOptionEditor('.staticfield');
                                        document.querySelectorAll('.staticfield').forEach(function (field) {
                                            field.classList.remove('staticfield');
                                        });
                                    }

                                    indexOptionGroups();
                                });
                            });

                            indexOptionGroups();
                        });
                    </script>
                    <!-- TEMPLATE FOR EACH OPTION ITEM ---->
                    <template id="option-item-template">
                        <div class="option-item clearfix form-horizontal">
                            <div class="form-group row">
                                <div class="col-sm-2 text-right">
                                    <label class="control-label grabme"><i class="fa fa-arrows-alt drag-handle pull-left float-start"></i> <?= t('Option') ?></label>
                                </div>
                                <div class="col-sm-9">
                                    <div class="input-group">
                                        <input type="text" name="poiName[]" class="form-control input-sm" data-value="poiName">
                                        <div class="input-group-addon input-group-text input-sm">
                                            <div class="form-check-inline">
                                                <input type="hidden" name="poiHidden[]" data-value="poiHidden"/>
                                                <label class="form-label form-check-label"><input type="checkbox" class="optionHiddenToggle form-check-input" name="poiHiddenToggle[]" value="1" data-checked="poiHidden" />
                                                    <?= t('Hide'); ?>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <br class="smallbreak">
                                    <input type="text" placeholder="<?= h(t('Selector Display Label - Optional'));?>" name="poiSelectorName[]" class="form-control input-sm" data-value="poiSelectorName">
                                    <br class="smallbreak">

                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="input-group">
                                                <div class="input-group-addon input-group-text input-sm">
                                                    <?= h(Config::get('community_store.symbol')); ?>
                                                </div>
                                                <input type="number" step="0.01" max="9999999.99" placeholder="<?= h(t('Price Adjustment'));?>" name="poiPriceAdjust[]" class="form-control input-sm" data-value="poiPriceAdjust">
                                            </div>
                                        </div>
                                        <div class="col-sm-6<?= $hideWeight ? ' hidden d-none' : '' ?>">
                                            <div class="input-group">
                                                <input type="number" step="0.01" max="9999999.99" placeholder="<?= h(t('Weight Adjustment'));?>" name="poiWeightAdjust[]" class="form-control input-sm" data-value="poiWeightAdjust">
                                                <div class="input-group-addon input-group-text input-sm"><?= h(Config::get('community_store.weightUnit')) ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <input type="hidden" name="poiID[]" class="form-control" data-value="poiID">
                                </div>
                                <div class="col-sm-1">
                                    <a href="#" data-action="delete-option-item" class="btn btn-danger btn-sm"><i class="fa fa-times"></i></a>
                                </div>
                            </div>
                            <input type="hidden" class="optGroupID" value="">
                            <input type="hidden" name="poiSort[]" class="option-item-sort" data-value="sort">
                        </div><!-- .option-item -->
                    </template>
                    <script type="text/javascript">
                        function deleteOptionItem(item) {
                            item.remove();
                            showVariationChangeNotice();
                        }

                        document.addEventListener('click', function (e) {
                            var link = e.target.closest('[data-action="delete-option-item"]');
                            if (link) {
                                e.preventDefault();
                                deleteOptionItem(link.closest('.option-item'));
                            }
                        });

                        function indexOptionItems() {
                            document.querySelectorAll('.option-group-item-container').forEach(function (container) {
                                container.querySelectorAll('.option-item').forEach(function (item, i) {
                                    item.querySelectorAll('.option-item-sort').forEach(function (field) {
                                        field.value = i;
                                    });
                                    item.setAttribute('data-order', i);
                                });
                            });
                        }

                        function initOptionItemsSortable(container) {
                            if (container.getAttribute('data-sortable')) {
                                return;
                            }
                            container.setAttribute('data-sortable', '1');

                            //Make items sortable. If we re-sort them, re-index them.
                            communityStoreDashboard.sortable(container, {
                                handle: '.grabme',
                                onEnd: indexOptionItems
                            });
                        }

                        function addOptionItem(group, values) {
                            if (typeof group !== 'object') {
                                group = document.querySelector(".option-group[data-order='" + group + "']");
                            }

                            var optItemsContainer = group ? group.querySelector('.option-group-item-container') : null;

                            if (!optItemsContainer) {
                                return;
                            }

                            var groupIndex = group.getAttribute('data-order');
                            var item = communityStoreDashboard.renderTemplate('option-item-template', Object.assign({
                                poiHidden: '0',
                                sort: optItemsContainer.querySelectorAll('.option-item').length
                            }, values || {}));

                            item.setAttribute('data-order', item.querySelector('.option-item-sort').value);
                            item.querySelector('.optGroupID').setAttribute('name', 'optGroup' + groupIndex + '[]');
                            optItemsContainer.appendChild(item);

                            if (!values) {
                                //Init Index
                                indexOptionItems();
                                showVariationChangeNotice();
                            }
                        }

                        // add handler for hide checkbox, to adjust hidden value when changed
                        document.addEventListener('change', function (e) {
                            if (e.target.matches('.optionHiddenToggle')) {
                                var hidden = e.target.closest('div.form-check-inline').querySelector('input[type=hidden]');
                                hidden.value = e.target.checked ? '1' : '0';
                            }
                        });

                        communityStoreDashboard.ready(function () {
                            //load up items
                            <?php
                            if (isset($options) && $options) {
                                $count = count($options);
                                for ($i = 0; $i < $count; $i++) {
                                    foreach ($options[$i]->getOptionItems() as $optionItem) {
                                        if ($optionItem->getOptionID() == $options[$i]->getID()) {
                                            ?>
                            addOptionItem(<?= $i ?>, {
                                poiName: <?= json_encode($optionItem->getName()) ?>,
                                poiSelectorName: <?= json_encode((string) $optionItem->getSelectorName()) ?>,
                                poiPriceAdjust: <?= json_encode($optionItem->getPriceAdjustment() != 0 ? (string) $optionItem->getPriceAdjustment() : ''); ?>,
                                poiWeightAdjust: <?= json_encode($optionItem->getWeightAdjustment() != 0 ? (string) $optionItem->getWeightAdjustment() : ''); ?>,
                                poiID: <?= json_encode($optionItem->getID()) ?>,
                                sort: <?= (int) $optionItem->getSort() ?>,
                                poiHidden: '<?= ($optionItem->isHidden() ? '1' : '0'); ?>'
                            });
                                            <?php
                                        }
                                    }
                                }
                            }
                            ?>
                        });
                    </script>


                    <script>
                        var initOptionEditor = <?php echo $editor->getEditorInitJSFunction(); ?>;

                        communityStoreDashboard.ready(function () {
                            if (document.querySelector('.staticfield')) {
                                initOptionEditor('.staticfield');
                                document.querySelectorAll('.staticfield').forEach(function (field) {
                                    field.classList.remove('staticfield');
                                });
                            }
                        });
                    </script>

                    <br/>
                    <div class="form-group">
                        <h4><?= t('Variants'); ?></h4>
                        <label class="control-label"><?= $form->checkbox('pVariations', '1', $product->hasVariations() ? '1' : '0') ?>
                            <?= t('Options have different prices, SKUs or stock levels'); ?></label>

                        <?php if (!$pID) { ?>
                            <p class="alert alert-info hidden d-none" id="variationnotice"><?= t('After creating options add the product to configure product variations.') ?></p>
                        <?php } ?>


                    </div>

                    <input type="hidden" name="variationJSON" id="variationJSON">
                    <?php if (!empty($comboOptions)) { ?>
                        <div id="variations" class="<?= ($product->hasVariations() ? '' : 'hidden d-none'); ?>">

                            <p class="alert alert-danger hidden d-none" id="changewarning"><?= t('Warning: Product options have changed that will create different variations - any existing variation data will be lost') ?></p>

                            <?php if ($pID) { ?>
                                <p class="alert alert-info hidden d-none" id="changenotice"><?= t('Product options have changed, update the product to configure updated variations') ?></p>
                            <?php } ?>

                            <div id="variationshider">

                                <?php
                                if ($product->hasVariations()) {
                                    $count = 0;

                                    if (count($comboOptions) >= (Config::get('community_store.variationMaxVariations') ?: 50)) { ?>
                                        <p class="alert alert-danger"><?= t('Maximum variations reached') ?></p>
                                    <?php }

                                    foreach ($comboOptions as $comboKey => $combinedOptions) {
                                        ?>
                                        <div class="panel panel-default card mb-3">
                                            <div class="panel-heading ms-3 me-3 mt-3">
                                                <span class="h5"><?= t('Options') . ':'; ?>
                                                <?php
                                                $comboIDs = [];

                                                foreach ($combinedOptions as $optionItemID) {
                                                    $comboIDs[] = $optionItemID;
                                                    sort($comboIDs);
                                                    $group = $optionLookup[$optionItemLookup[$optionItemID]->getOptionID()];
                                                    echo '<span class="label label-primary ' . $badgeClass .' bg-primary">' . ($group ? $group->getName() : '') . ': ' . $optionItemLookup[$optionItemID]->getName() . '</span> ';
                                                }

												if (isset($variationLookup[implode('_', $comboIDs)])) {
													$variation = $variationLookup[implode('_', $comboIDs)];
													$varid = $variation->getID();
												} else {
													$variation = null;
													$varid = '';
												} ?>

                                                </span>

                                                <div class="form-group pull-right mt-2">
													<?= $form->label('pvDisabled[' . $varid . ']', t('Disabled')); ?>
                                                    <?php
                                                    $newVariantDisable = Config::get("community_store::products.newVariantDisable");
                                                    ?>
													<?= $form->checkbox('pvDisabled[' . $varid . ']', 1, $variation ? $variation->getVariationDisabled() : $newVariantDisable, ['data-combokey'=>$comboKey, 'class'=>'optionDisabled']) ?>
                                                </div>

                                            </div>

                                            <div data-combokey="<?= $comboKey ?>" class="panel-body card-body"<?= ($variation && $variation->getVariationDisabled()) ? ' style="display:none"' :'' ?>">
                                                <input type="hidden" name="option_combo[]" value="<?= implode('_', $comboIDs); ?>"/>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Code / SKU')); ?>
                                                            <?= $form->text("pvSKU[" . $varid . "]", $variation ? $variation->getVariationSKU() : '', ['placeholder' => t('Base SKU')]); ?>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6<?= $hideBarcode ? ' hidden d-none' : '' ?>">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Barcode')); ?>
                                                            <?= $form->text("pvBarcode[" . $varid . "]", $variation ? $variation->getVariationBarcode() : '', ['placeholder' => t('Barcode')]); ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Stock Level')); ?>
                                                            <div class="input-group">
                                                                <?php
                                                                if ($variation) {
                                                                    echo $form->number("pvQty[" . $varid . "]", round($variation->getVariationQty(), 3), [($variation->isUnlimited(true) ? 'readonly' : '') => ($variation->isUnlimited(true) ? 'readonly' : ''), 'class' => 'cstore-qty-step', 'max'=>'99999999.999']);
                                                                } else {
                                                                    echo $form->number("pvQty[" . $varid . "]", '', ['readonly' => 'readonly', 'class' => 'cstore-qty-step', 'max'=>'99999999.999']);
                                                                }
                                                                ?>

                                                                <div class="input-group-addon input-group-text">
                                                                    <label class="control-label"><?= $form->checkbox('pvQtyUnlim[' . $varid . ']', '1', $variation ? $variation->isUnlimited(true) : true) ?> <?= t('Unlimited'); ?></label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <?= $form->label('pfID[]', t('Primary Image')); ?>
                                                        <?php
                                                        $pvfID = null;
                                                        $thumb = '';
                                                        $title = '';
                                                        if ($variation) {
                                                            $pvfID = $variation->getVariationImageID();

                                                            if ($pvfID) {
                                                                $file = File::getByID($pvfID);

                                                                if ($file) {
                                                                    $thumb = $file->getThumbnailURL('file_manager_listing');
                                                                    $title = $file->getTitle();
                                                                }
                                                            }
                                                        }
                                                        ?>

                                                      <div>
                                                        <img title="<?= h($title); ?>" id="pvfIDImage-<?= $varid; ?>" src="<?= $thumb; ?>" style="height: 40px" class="<?= (!$thumb ? 'hidden d-none' : ''); ?>" />
                                                        <button class="btn btn-primary btn-selectfile" data-pvfid="<?= $varid; ?>" ><?= t('Choose Image'); ?></button>
                                                        <button class="btn btn-danger btn-clearfile <?= (!$thumb ? 'hidden d-none' : ''); ?>"
                                                                data-pvfid="<?= $varid; ?>" ><i class="fa fa-times"></i></button>
                                                        <input type="hidden" id="pvfID-<?= $varid; ?>" name="pvfID[<?= $varid; ?>]" value="<?= $pvfID; ?>" />
                                                      </div>

                                                        <?php // $al->image('ccm-image' . $count++, 'pvfID[' . $varid . ']', t('Choose Image'), $pvfID ? File::getByID($pvfID) : null); ?>
                                                    </div>
                                                </div>


                                                <div class="row <?= ($hideVariationPrices ? 'hidden d-none' : ''); ?>">
                                                    <div class="col-md-4">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Price')); ?>
                                                            <div class="input-group">
                                                                <div class="input-group-addon input-group-text">
                                                                    <?= Config::get('community_store.symbol'); ?>
                                                                </div>
                                                                <?= $form->number("pvPrice[" . $varid . "]", $variation ? $variation->getVariationPrice() : '', ['step'=>'0.01', 'max'=>'9999999.99', 'placeholder' => t('Base Price')]); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4 <?= $hideWholesalePrice ? 'hidden d-none' : '' ?>">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Wholesale Price')); ?>
                                                            <div class="input-group">
                                                                <div class="input-group-addon input-group-text">
                                                                    <?= Config::get('community_store.symbol'); ?>
                                                                </div>
                                                                <?= $form->number("pvWholesalePrice[" . $varid . "]", $variation ? $variation->getVariationWholesalePrice() : '', ['step'=>'0.01', 'max'=>'9999999.99', 'placeholder' => t('Wholesale Price')]); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4 <?= $hideCostPrice ? 'hidden d-none' : '' ?>">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Cost Price')); ?>
                                                            <div class="input-group">
                                                                <div class="input-group-addon input-group-text">
                                                                    <?= Config::get('community_store.symbol'); ?>
                                                                </div>
                                                                <?= $form->number("pvCostPrice[" . $varid . "]", $variation ? $variation->getVariationCostPrice() : '', ['step'=>'0.01', 'max'=>'9999999.99', 'placeholder' => t('Cost Price')]); ?>
                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>

                                                <div class="row <?= ($hideVariationPrices || $hideSalePrice ? 'hidden d-none' : ''); ?>">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <?= $form->label("pvSalePrice[]", tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Sale Price')); ?>

                                                            <div class="input-group">
                                                                <div class="input-group-addon input-group-text">
                                                                    <?= Config::get('community_store.symbol'); ?>
                                                                </div>
                                                                <?= $form->number(
                                                                    "pvSalePrice[" . $varid . "]",
                                                                    $variation ? $variation->getVariationSalePrice() : '',
                                                                    [
                                                                        'step' => '0.01',
                                                                        'max' => '9999999.99',
                                                                        'placeholder' => tc(/* i18n: sale here means the act of discounting */ 'Discounting', 'Base Sale Price'),
                                                                    ]
                                                                ) ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">

                                                    </div>
                                                </div>

                                                <div class="row <?= ($hideVariationShippingFields ? 'hidden d-none' : ''); ?>">
                                                    <div class="col-md-6<?= $hideWeight ? ' hidden d-none' : '' ?>">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Weight')); ?>
                                                            <div class="input-group">
                                                                <?= $form->number('pvWeight[' . $varid . ']', $variation ? $variation->getVariationWeight() : '', ['step'=>'0.01', 'min'=>0, 'max'=>'9999999.99', 'placeholder' => t('Base Weight')]) ?>
                                                                <div class="input-group-addon input-group-text"><?= Config::get('community_store.weightUnit') ?></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6<?= $hideSize ? ' hidden d-none' : '' ?>">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Length')); ?>
                                                            <div class="input-group">
                                                                <?= $form->number('pvLength[' . $varid . ']', $variation ? $variation->getVariationLength() : '', ['step'=>'0.01', 'min'=>0, 'max'=>'9999999.99', 'placeholder' => t('Base Length')]) ?>
                                                                <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row <?= ($hideVariationShippingFields ? 'hidden d-none' : ''); ?>">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Number of Items')); ?>
                                                            <?= $form->number('pvNumberItems[' . $varid . ']', $variation ? $variation->getVariationNumberItems() : '', ['min'=>0, 'step' => 1, 'max' =>'2147483647', 'placeholder' => t('Base Number Of Items')]) ?>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6<?= $hideSize ? ' hidden d-none' : '' ?>">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Width')); ?>
                                                            <div class="input-group">
                                                                <?= $form->number('pvWidth[' . $varid . ']', $variation ? $variation->getVariationWidth() : '', ['step'=>'0.01','min'=>'0', 'max'=>'9999999.99', 'placeholder' => t('Base Width')]) ?>
                                                                <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row <?= ($hideVariationShippingFields || $hideSize ? 'hidden d-none' : ''); ?>">
                                                    <div class="col-md-6">

                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <?= $form->label("", t('Height')); ?>
                                                            <div class="input-group">
                                                                <?= $form->number('pvHeight[' . $varid . ']', $variation ? $variation->getVariationHeight() : '', ['step'=>'0.01', 'min'=>0, 'max'=>'9999999.99', 'placeholder' => t('Base Height')]) ?>
                                                                <div class="input-group-addon input-group-text"><?= Config::get('community_store.sizeUnit') ?></div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>

                                                <div class="row <?= ($hideVariationShippingFields ? 'hidden d-none' : ''); ?>">

                                                    <div class="col-md-12 <?= Config::get('community_store.multiplePackages') ? '' : 'hidden d-none'; ?>">
                                                        <div class="form-group">

                                                            <?= $form->label('pvPackageData[' . $varid . ']', t("Or, Package(s) Data")); ?>
                                                            <?= $form->textarea('pvPackageData[' . $varid . ']', $variation ? $variation->getVariationPackageData() : '', ['rows' => 4, 'placeholder' => t(/* i18n: %s is a weight unit */'%s LENGTHxWIDTHxHEIGHT', strtoupper(Config::get('community_store.weightUnit')))]) ?>

                                                        </div>
                                                    </div>
                                                </div>

                                            </div>

                                        </div>
                                    <?php } ?>

                                <?php } else { ?>
                                    <p class="alert alert-info"><?= t('Update the product to display variations') ?></p>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>

                </div><!-- #product-options -->

                <div class="store-pane" id="product-related">

                    <?= $form->label("", t("Related Products")); ?>

                    <ul class="list-group multi-select-list multi-select-sortable" id="related-products">
                        <?php
                        $relatedProducts = $product->getRelatedProducts();
                        if (!empty($relatedProducts)) {
                            foreach ($relatedProducts as $relatedProduct) {
                                echo '<li class="list-group-item">' . h($relatedProduct->getRelatedProduct()->getName()) . '<input type="hidden" name="pRelatedProducts[]" value="' . $relatedProduct->getRelatedProduct()->getID() . '" /><a><i class="float-end pull-right fa fa-minus-circle"></i></a></li>';
                            }
                        }
                        ?>
                    </ul>

                    <div class="form-group" id="product-search">
                        <input name="relatedpID" id="product-select" style="width: 100%" placeholder="<?= t('Search for a Product') ?>"/>
                    </div>

                    <script type="text/javascript">
                        communityStoreDashboard.ready(function () {
                            var relatedProducts = document.getElementById('related-products');

                            communityStoreDashboard.productSearch('#product-select', {
                                url: <?= json_encode((string) Url::to('/productfinder')); ?>,
                                onSelect: function (product) {
                                    relatedProducts.appendChild(communityStoreDashboard.listItem(product.text, 'pRelatedProducts[]', product.id));
                                }
                            });

                            communityStoreDashboard.removableList(relatedProducts);
                            communityStoreDashboard.sortable(relatedProducts);

                            document.querySelectorAll('.optionDisabled').forEach(function (checkbox) {
                                checkbox.addEventListener('change', function () {
                                    var comboKey = checkbox.getAttribute('data-combokey');
                                    document.querySelectorAll('.panel-body.card-body[data-combokey]').forEach(function (panelBody) {
                                        if (panelBody.getAttribute('data-combokey') === comboKey) {
                                            communityStoreDashboard.toggle(panelBody, !checkbox.checked);
                                        }
                                    });
                                });
                            });
                        });
                    </script>

                </div><!-- #product-related -->

                <div class="store-pane" id="product-attributes">
                    <div id="attributeList">
                    <?php
                    if ($productType) {

                        $outputAttributes = [];

                        foreach($productType->getLayoutSets() as $set) {

                            echo '<h4>' . $set->getLayoutSetName() . '</h4>';

                              $controls = $set->getLayoutSetControls();
                            foreach ($controls as $control) {

                                $ak = $control->getAttributeKey();
                                $akID = $ak->getAttributeKeyID();
                                if (!in_array($akID, $outputAttributes)) {
                                if (is_object($product)) {
                                    $caValue = $product->getAttributeValueObject($ak);
                                }
                                ?>

                                <div class="form-group">
                                    <?= $ak->render('label'); ?>
                                    <div class="input">
                                        <?= $ak->render(new \Concrete\Core\Attribute\Context\DashboardFormContext(), $caValue, true) ?>
                                        <?php $outputAttributes[] = $ak->getAttributeKeyID(); ?>
                                    </div>
                                </div>

                            <?php }
                            }
                        }
                    } else {

                        if (Config::get('community_store.attributesRequireType') ) { ?>
                            <p class="alert alert-info"><?= t('Attribute editing requires a product type to be selected') ?></p>
                        <?php } else {
                             $hasKeys = false;
                        $sets = $productAttributeCategory->getController()->getSetManager()->getAttributeSets();

                        foreach ($sets as $set) {
                            echo '<h4>' . $set->getAttributeSetDisplayName() . '</h4>';
                            foreach ($set->getAttributeKeys() as $key => $ak) {
                                $hasKeys = true;

                                if (is_object($product)) {
                                    $caValue = $product->getAttributeValueObject($ak);
                                }
                                ?>
                                <div class="form-group">
                                    <?= $ak->render('label'); ?>
                                    <div class="input">
                                        <?= $ak->render(new \Concrete\Core\Attribute\Context\DashboardFormContext(), $caValue, true) ?>
                                    </div>
                                </div>
                            <?php  }
                        }

                        $attributeKeys = $productAttributeCategory->getController()->getSetManager()->getUnassignedAttributeKeys();
                        if (count($attributeKeys) > 0) {
                            if (count($sets) > 0) {
                                echo '<h4>' . t('Other') . '</h4>';
                            }

                            foreach ($attributeKeys as $key => $ak) {
                                $hasKeys = true;

                                if (is_object($product)) {
                                    $caValue = $product->getAttributeValueObject($ak);
                                }
                                ?>
                                <div class="form-group">
                                    <?= $ak->render('label'); ?>
                                    <div class="input">
                                        <?= $ak->render(new \Concrete\Core\Attribute\Context\DashboardFormContext(), $caValue, true) ?>
                                    </div>
                                </div>
                         <?php   }
                        }

                        if (!$hasKeys) { ?>
                            <p><?= t('No product attributes defined') ?></p>
                        <?php }
                         }

                      } ?>
                    </div>
                    <p class="alert alert-info hidden d-none" id="attributeChangeNotice"><?= t('The Product Type has changed - save the product to view related attributes') ?></p>
                </div>

                <div class="store-pane" id="product-digital">
                    <?php
                    $files = $product->getDownloadFileObjects();
                    for ($i = 0; $i < 1; $i++) {
                        $file = false;
                        if (isset($files[$i])) {
                            $file = $files[$i];
                        }
                        ?>
                        <div class="form-group">
                            <?= $form->label("ddfID" . $i, t("File to download on purchase")); ?>
                            <?= $al->file('ddfID' . $i, 'ddfID[]', t('Choose File'), is_object($file) ? $file : null) ?>
                        </div>
                    <?php } ?>
                    <div class="form-group">
                        <?= $form->checkbox('pCreateUserAccount', '1', $product->createsLogin()) ?>
                        <?= $form->label('pCreateUserAccount', t('Create user account on purchase')) ?>
                        <span class="help-block"><?= t('When checked, if customer is guest, will create a user account on purchase'); ?></span>
                    </div>

                    <div class="form-group">
                        <?= $form->label("usergroups", t("On purchase add user to user groups")); ?>
                        <div class="ccm-search-field-content ccm-search-field-content-select2">
                            <select multiple="multiple" name="pUserGroups[]" id="groupselect" class="select2-select" style="width: 100%;" placeholder="<?= t('Select user groups'); ?>">
                                <?php
                                $selectedusergroups = $product->getUserGroupIDs();
                                foreach ($usergroups as $ugkey => $uglabel) { ?>
                                    <option value="<?= $ugkey; ?>" <?= (in_array($ugkey, $selectedusergroups) ? 'selected="selected"' : ''); ?>>  <?= h($uglabel); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>


                    <script type="text/javascript">
                        communityStoreDashboard.ready(function () {
                            document.querySelectorAll('select.select2-select').forEach(function (select) {
                                communityStoreDashboard.select(select);
                            });
                        });
                    </script>


                </div><!-- #product-digital -->

                <div class="store-pane" id="product-checkout">
                    <div class="form-group">
                        <?= $form->checkbox('pAutoCheckout', '1', $product->autoCheckout()) ?>
                        <?= $form->label('pAutoCheckout', t('Send customer directly to checkout when added to cart')) ?>
                    </div>


                    <div class="form-group">
                        <?= $form->label('pOrderCompleteCID', t('Order Complete Destination')); ?>
                        <?= $ps->selectPage('pOrderCompleteCID', $product->getOrderCompleteCID()); ?>
                    </div>

                    <div class="form-group">
                        <?= $form->checkbox('pExclusive', '1', $product->isExclusive()) ?>
                        <?= $form->label('pExclusive', t('Prevent this item from being in the cart with other items')) ?>
                    </div>

                    <div class="form-group">
                        <?= $form->label('pNotificationEmails', t('If order contains this product also send order notification to email(s)')); ?>
                        <?= $form->email('pNotificationEmails', $product->getNotificationEmails(), ['placeholder' => t('Email Address'), 'multiple'=>'multiple']); ?>
                        <span class="help-block"><?= t('separate multiple emails with commas'); ?></span>
                    </div>

                </div><!-- #checkout-digital -->

                <div class="store-pane" id="product-page">

                    <?php if ($page && !$page->isInTrash()) { ?>
                        <p><strong><?= t("Detail Page is set to: ") ?><a href="<?= $page->getCollectionLink() ?>" target="_blank"><?= $page->getCollectionName() ?></a></strong></p>
                        <?= $ps->selectPage('pageCID', $page->getCollectionID()); ?>
                    <?php } else { ?>

                        <?php if ($product->getID()) { ?>
                            <div class="alert alert-warning">
                                <?= t("This product is missing a corresponding page in the sitemap") ?>
                            </div>
                            <label for="pageCID"><?= t('Associate with an existing page'); ?></label>
                            <?= $ps->selectPage('pageCID', ''); ?>
                            <br/>
                            <label class="control-label"><?= t('Or, create a new product page'); ?></label><br /><br />
                        <?php } else { ?>
                            <div class="form-group">
                                <?= $form->checkbox('createPage', '1',  true) ?>
                                <?= $form->label('createPage', t('Create Product Page In Sitemap')) ?>
                            </div>
                        <?php } ?>

                        <?php if ($productPublishTarget) { ?>
                            <?php if ($pageTemplates && !empty($pageTemplates)) { ?>
                                <div class="form-group">
                                    <label class="control-label"><?= t("Page Template") ?></label>
                                    <?= $form->select('selectPageTemplate', $pageTemplates, $defaultTemplateID); ?>
                                </div>

                                <?php if ($product->getID()) { ?>
                                    <a data-confirm-message="<?= h(t('Any changes to the product will not be saved. Create product page?')); ?>" data-token="<?= h($token->generate('community_store')); ?>" href="<?= Url::to('/dashboard/store/products/generate/', $product->getID()) ?>" class="btn btn-primary" id="btn-generate-page"><?= t("Generate a Product Page") ?></a>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="alert alert-warning">
                                    <?= t("A Page Type with the handle store_product was not found") ?>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="alert alert-warning">
                                <?= t("No page is configured as the parent page for new products") ?>
                            </div>
                        <?php } ?>

                    <?php } ?>

                </div>
            </div>
        </div><!-- .row -->

        <div class="ccm-dashboard-form-actions-wrapper">
            <div class="ccm-dashboard-form-actions">
                <?php
                $qs = [];
                if (isset($keywordsSearch)) {
                    $qs[] = 'keywords=' . urlencode($keywordsSearch);
                }
                if (isset($featuredSearch)) {
                    $qs[] = 'featured=' . ($featuredSearch ? '1' : '0');
                }
                ?>
                <a href="<?= Url::to('/dashboard/store/products/'. (isset($groupSearch) ? $groupSearch : '') . ($qs === [] ? '' : ('?' . implode('&', $qs)))) ?>" class="btn btn-default btn-secondary pull-left float-start"><?= t("Cancel / View All Products") ?></a>
                <button class="float-end pull-right btn btn-primary" disabled="disabled" type="submit"><?= $actionDescription ?></button>
            </div>
        </div>

        <script>
            window.addEventListener('load', function () {
                setTimeout(function () {
                    document.querySelectorAll('.ccm-dashboard-form-actions .btn-primary').forEach(function (button) {
                        button.removeAttribute('disabled');
                    });
                }, 500);
            });

            communityStoreDashboard.ready(function () {
                document.querySelectorAll('.variationdisplaybutton').forEach(function (button) {
                    button.addEventListener('click', function (e) {
                        e.preventDefault();
                        var panel = button.closest('.panel');
                        if (panel) {
                            panel.querySelectorAll('.extrafields').forEach(function (fields) {
                                communityStoreDashboard.setHidden(fields, !fields.classList.contains('d-none'));
                            });
                        }
                    });
                });

                document.getElementById('productForm').addEventListener('submit', function () {
                    var variations = document.getElementById('variations');
                    if (variations) {
                        document.getElementById('variationJSON').value = JSON.stringify(communityStoreDashboard.serialize(variations));
                        variations.querySelectorAll('input, select, textarea, button').forEach(function (field) {
                            field.remove();
                        });
                    }
                });
            });
        </script>

    </form>


<?php } elseif (in_array($controller->getAction(), $listViews)) { ?>

    <div class="ccm-dashboard-header-buttons">
        <!--<a href="<?= Url::to('/dashboard/store/products/', 'attributes') ?>" class="btn btn-dark"><?= t("Manage Attributes") ?></a>-->
        <a href="<?= Url::to('/dashboard/store/products/', 'groups') ?>" class="btn btn-primary"><?= t("Manage Groups") ?></a>

        <div class="btn-group" >
            <a href="<?= Url::to('/dashboard/store/products/', 'add') ?>" class="btn btn-primary"><?= t("Add Product") ?></a>

            <?php if (count($typeList)) { ?>
            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <span class="caret"></span>
            </button>
            <ul class="dropdown-menu" role="menu" >
                <?php foreach($typeList as $type) { ?>
                    <li><a class="nav-link" href="<?= Url::to('/dashboard/store/products/add/', $type->getTypeID()) ?>"><?= $type->getTypeName() ?></a></li>
                <?php } ?>
            </ul>
            <?php } ?>
        </div>

    </div>

    <div class="cccm-dashboard-content-inner">

        <?php
        $version = $app->make('config')->get('concrete.version');
        if (version_compare($version, '9.0', '<')) { ?>

        <form role="form" class="form-inline">
            <div class="row">
                <div class="ccm-search-fields-submit col-sm-12 col-md-6">
                    <?= $form->search('keywords', $searchRequest['keywords'], ['placeholder' => t('Search by Name or SKU'), 'style'=>"min-width: 220px"]) ?>
                    <button class="btn btn-info" type="submit"><i class="fa fa-search"></i></button>
                </div>

                <div class="col-sm-12 col-md-6">
                    <?php if ($grouplist) {
                        $currentFilter = '';
                        ?>
                        <ul id="group-filters" class="nav nav-pills">

                            <li role="presentation" class="dropdown <?= ($gID ? 'active' : ''); ?> nav-item">
                                <?php
                                if ($gID) {
                                    foreach ($grouplist as $group) {
                                        if ($gID == $group->getGroupID()) {
                                            $currentFilter = $group->getGroupName();
                                        }
                                    }
                                } ?>

                                <a class="dropdown-toggle nav-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                                    <?= $currentFilter ? t('Product Group: %s', $currentFilter) : t('Product Group'); ?> <span class="caret"></span>
                                </a>

                                <ul class="dropdown-menu">
                                    <li class="nav-item <?= (!$gID ? 'active' : ''); ?>"><a class="nav-link" href="<?= Url::to('/dashboard/store/products/' . ($typeID ? '/0/' :'') . $typeID ) ?>"><?= t('All Groups') ?></a></li>
                                    <?php foreach ($grouplist as $group) { ?>
                                        <li class="nav-item <?= ($gID == $group->getGroupID() ? 'active' : ''); ?>"><a class="nav-link" href="<?= Url::to('/dashboard/store/products/', $group->getGroupID() .  ($typeID ? $typeID :'')) ?>"><?= $group->getGroupName() ?></a></li>
                                    <?php } ?>
                                </ul>
                            </li>

                            <li role="presentation" class="dropdown <?= ($typeID ? 'active' : ''); ?> nav-item">
                                <?php
                                if ($gID) {
                                    foreach ($grouplist as $group) {
                                        if ($gID == $group->getGroupID()) {
                                            $currentFilter = $group->getGroupName();
                                        }
                                    }
                                } ?>

                                <?php if ($typeList && count($typeList)) { ?>
                                <a class="dropdown-toggle nav-link" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false">
                                    <?= $currentFilter ? t('Product Type: %s', $currentTypeFilter) : t('Product Type'); ?> <span class="caret"></span>
                                </a>

                                <ul class="dropdown-menu">
                                    <li class="nav-item <?= (!$typeID ? 'active' : ''); ?>"><a class="nav-link" href="<?= Url::to('/dashboard/store/products/'. ($gID ? $gID : '0') ) ?>"><?= t('All Types') ?></a></li>
                                    <?php foreach($typeList as $type) { ?>
                                        <li class="nav-item <?= ($typeID == $type->getTypeID() ? 'active' : ''); ?>"><a class="nav-link" href="<?= Url::to('/dashboard/store/products/' . ($gID ? $gID : '0') . '/', $type->getTypeID()) ?>"><?= $type->getTypeName() ?></a></li>
                                    <?php } ?>
                                </ul>
                                <?php } ?>
                            </li>
                        </ul><br />
                    <?php } ?>
                </div>
            </div>
        </form>
        <?php } ?>

        <form method="post" id="product-actions" action="<?= Url::to('/dashboard/store/products/bulk') ?>">
            <?= $token->output('community_store'); ?>
            <input type="hidden" name="bulkAction" value="">
            <input type="hidden" name="gID" value="<?= (int) $gID ?>">
            <input type="hidden" name="typeID" value="<?= (int) $typeID ?>">
            <input type="hidden" name="groupID" value="">
            <input type="hidden" name="scope" value="">
            <input type="hidden" name="expectedCount" value="">
            <input type="hidden" name="returnQuery" value="<?= h($_SERVER['QUERY_STRING'] ?? '') ?>">
        </form>

        <script>
            communityStoreDashboard.ready(function () {
                var form = document.getElementById('product-actions');
                var bar = document.getElementById('product-bulk-actions');
                var selectAll = document.getElementById('product-select-all');
                var checkboxes = document.querySelectorAll('.product-select');
                var totalResults = <?= (int) $totalResults ?>;
                // whether the selection is every product matching the filters, rather than the checked products
                var allMatching = false;

                function submitAction(action, pIDs, matching) {
                    if (action === 'delete') {
                        var message = <?= json_encode(t('Are you sure you want to delete the selected products?')); ?>;
                        if (matching) {
                            message = <?= json_encode(t('Are you sure you want to delete all %s matching products? This cannot be undone.', $totalResults)); ?>;
                        } else if (pIDs.length === 1) {
                            message = <?= json_encode(t('Are you sure you want to delete this product?')); ?>;
                        }
                        if (!window.confirm(message)) {
                            return;
                        }
                    }

                    form.querySelectorAll('input[name="pIDs[]"]').forEach(function (input) {
                        input.remove();
                    });

                    if (!matching) {
                        pIDs.forEach(function (pID) {
                            var input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'pIDs[]';
                            input.value = pID;
                            form.appendChild(input);
                        });
                    }

                    form.elements.scope.value = matching ? 'all' : '';
                    form.elements.expectedCount.value = matching ? totalResults : '';
                    form.elements.bulkAction.value = action;
                    form.submit();
                }

                function selectedIDs() {
                    return Array.prototype.filter.call(checkboxes, function (checkbox) {
                        return checkbox.checked;
                    }).map(function (checkbox) {
                        return checkbox.value;
                    });
                }

                function updateBar() {
                    var count = selectedIDs().length;
                    var pageSelected = count > 0 && count === checkboxes.length;
                    if (!pageSelected) {
                        allMatching = false;
                    }

                    communityStoreDashboard.setHidden(bar, count === 0);
                    bar.querySelector('.product-selected-count').textContent = allMatching ? totalResults : count;

                    var matchingPrompt = bar.querySelector('.product-select-matching');
                    if (matchingPrompt) {
                        communityStoreDashboard.setHidden(matchingPrompt, !pageSelected);
                        communityStoreDashboard.setHidden(matchingPrompt.querySelector('.product-select-matching-page'), allMatching);
                        communityStoreDashboard.setHidden(matchingPrompt.querySelector('.product-select-matching-all'), !allMatching);
                    }

                    selectAll.checked = pageSelected;
                    selectAll.indeterminate = count > 0 && !pageSelected;
                }

                communityStoreDashboard.on(document, 'click', '[data-product-action]', function (e, button) {
                    e.preventDefault();
                    submitAction(button.getAttribute('data-product-action'), [button.getAttribute('data-product-id')], false);
                });

                communityStoreDashboard.on(document, 'click', '[data-bulk-action]', function (e, button) {
                    e.preventDefault();
                    var pIDs = selectedIDs();
                    if (pIDs.length) {
                        form.elements.groupID.value = button.getAttribute('data-group-id') || '';
                        submitAction(button.getAttribute('data-bulk-action'), pIDs, allMatching);
                    }
                });

                if (!bar) {
                    return;
                }

                checkboxes.forEach(function (checkbox) {
                    checkbox.addEventListener('change', updateBar);
                });

                selectAll.addEventListener('change', function () {
                    checkboxes.forEach(function (checkbox) {
                        checkbox.checked = selectAll.checked;
                    });
                    updateBar();
                });

                communityStoreDashboard.on(bar, 'click', '[data-select-matching]', function (e, link) {
                    e.preventDefault();
                    allMatching = link.getAttribute('data-select-matching') === 'all';
                    updateBar();
                });

                bar.querySelector('.product-clear-selection').addEventListener('click', function (e) {
                    e.preventDefault();
                    selectAll.checked = false;
                    selectAll.dispatchEvent(new Event('change'));
                });

                // browsers can restore checkbox state on back navigation
                updateBar();
            });
        </script>

        <?php if ($activeFilters) { ?>
            <div class="product-active-filters">
                <?php foreach ($activeFilters as $activeFilter) { ?>
                    <a class="product-active-filter" href="<?= h($activeFilter['removeURL']); ?>" title="<?= h(t('Remove filter')); ?>"><?= h($activeFilter['label']); ?> <span aria-hidden="true">&times;</span></a>
                <?php } ?>
                <?php if (count($activeFilters) > 1) { ?>
                    <a class="product-clear-filters" href="<?= Url::to('/dashboard/store/products'); ?>"><?= t('Clear all'); ?></a>
                <?php } ?>
            </div>
        <?php } ?>

        <div class="ccm-dashboard-content-full">
             <?php if (count($products) > 0) { ?>
            <div id="product-bulk-actions" class="product-bulk-actions hidden">
                <strong><?= t('%s selected', '<span class="product-selected-count">0</span>'); ?></strong>
                <button type="button" class="btn btn-sm btn-secondary" data-bulk-action="activate"><?= t('Set as Active'); ?></button>
                <button type="button" class="btn btn-sm btn-secondary" data-bulk-action="deactivate"><?= t('Set as Inactive'); ?></button>
                <button type="button" class="btn btn-sm btn-secondary" data-bulk-action="feature"><?= t('Set as Featured'); ?></button>
                <button type="button" class="btn btn-sm btn-secondary" data-bulk-action="unfeature"><?= t('Set as Not Featured'); ?></button>
                <?php if ($grouplist) { ?>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><?= t('Add to Group'); ?></button>
                        <ul class="dropdown-menu">
                            <?php foreach ($grouplist as $group) { ?>
                                <li><button type="button" class="dropdown-item" data-bulk-action="addgroup" data-group-id="<?= $group->getGroupID(); ?>"><?= h($group->getGroupName()); ?></button></li>
                            <?php } ?>
                        </ul>
                    </div>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><?= t('Remove from Group'); ?></button>
                        <ul class="dropdown-menu">
                            <?php foreach ($grouplist as $group) { ?>
                                <li><button type="button" class="dropdown-item" data-bulk-action="removegroup" data-group-id="<?= $group->getGroupID(); ?>"><?= h($group->getGroupName()); ?></button></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>
                <button type="button" class="btn btn-sm btn-danger" data-bulk-action="delete"><?= t('Delete'); ?></button>
                <a href="#" class="product-clear-selection"><?= t('Clear selection'); ?></a>
                <?php if ($totalResults > count($products)) { ?>
                    <div class="product-select-matching hidden">
                        <span class="product-select-matching-page">
                            <?= t('All %s products on this page are selected.', count($products)); ?>
                            <?php if ($totalResults <= $bulkLimit) { ?>
                                <a href="#" data-select-matching="all"><?= t('Select all %s products matching these filters', $totalResults); ?></a>
                            <?php } else { ?>
                                <?= t('To select more, narrow the list down to %s products or fewer.', $bulkLimit); ?>
                            <?php } ?>
                        </span>
                        <span class="product-select-matching-all hidden">
                            <?= t('All %s products matching these filters are selected.', $totalResults); ?>
                            <a href="#" data-select-matching="page"><?= t('Select only this page'); ?></a>
                        </span>
                    </div>
                <?php } ?>
            </div>
            <table class="ccm-search-results-table">
            <thead>
            <tr>
                <th class="product-select-column"><input type="checkbox" class="form-check-input" id="product-select-all" title="<?= h(t('Select all')); ?>" aria-label="<?= h(t('Select all')); ?>"></th>
                <th><a><?= t('Primary Image') ?></a></th>
                <th><a href="<?= $productList->getSortURL('alpha'); ?>"><?= t('Product Name') ?></a></th>
                <th><a href="<?= $productList->getSortURL('active'); ?>"><?= t('Active') ?></a></th>
                <th class="text-end"><a><?= t('Stock Level') ?></a></th>
                <th class="text-end"><a href="<?= $productList->getSortURL('price'); ?>"><?= t('Price') ?></a></th>
                <th><a><?= t('Featured') ?></a></th>
                <th><a>
                        <?= count($typeList) ? t('Type') . ' / ' : '' ;?>
                        <?= t('Groups') ?></a></th>
                <th><a><?= t('Actions') ?></a></th>
            </tr>
            </thead>
            <tbody>

            <?php if (count($products) > 0) {
                foreach ($products as $product) {
                    ?>
                    <tr>
                        <td class="product-select-column"><input type="checkbox" class="form-check-input product-select" value="<?= $product->getID() ?>" aria-label="<?= h(t('Select %s', $product->getName())); ?>"></td>
                        <td><?= $product->getImageThumb(); ?></td>
                        <td><strong><a href="<?= Url::to('/dashboard/store/products/edit/', $product->getID()) ?>"><?= h($product->getName());
                                    $sku = $product->getSKU();
                                    if ($sku) {
                                        echo ' (' . h($sku) . ')';
                                    }
                                    ?>
                                </a></strong></td>
                        <td>
                            <?php
                            if ($product->isActive()) {
                                echo "<span class='label label-success ". $badgeClass ." bg-success'>" . t('Active') . "</span>";
                            } else {
                                echo "<span class='label label-default ". $badgeClass ." bg-secondary'>" . t('Inactive') . "</span>";
                            }
                            ?>

                        </td>
                        <td class="text-end"><?php
                            if ($product->hasVariations()) {
                                $total = 0;
                                $allUnlimited = true;
                                $unlimitedOption = false;
                                $oneOption = false;
                                foreach($product->getVariations()  as $variation) {
                                    if (!$variation->getVariationDisabled()) {
                                        if (!$variation->isUnlimited()) {
                                            $total += ($variation->getStockLevel() + 0);
                                            $allUnlimited = false;
                                        } else {
                                            $unlimitedOption = true;
                                        }

                                        $oneOption = true;
                                    }
                                }

                                if ($oneOption) {
                                    if ($allUnlimited) {
                                        echo t('Unlimited');
                                    } else {
                                        echo $total;

                                        if ($unlimitedOption) {
                                            echo t(', with unlimited variants');
                                        }
                                    }
                                } else {
                                    echo 0;
                                }

                            } else {
                                echo($product->isUnlimited(true) ? '<span class="label label-default">' . t('Unlimited') . '</span>' : $product->getStockLevel() + 0);
                            } ?>

                            <?php
                            $startDate = $product->getDateAvailableStart();
                            $endDate = $product->getDateAvailableEnd();

                            if ($startDate || $endDate) {
                                echo '<br /><span class="label label-warning">' . t('Stock time limited') . '</span>';
                            }
                            ?>

                        </td>
                        <td class="text-end">
                            <?php
                            if ($product->hasVariations()) {
                                echo '<span class="label label-info">' . t('Multiple') . '</span><br />';
                                echo t('Base price') . ': ' . $product->getFormattedPrice();
                            } else {
                                echo $product->getFormattedPrice();
                            } ?></td>
                        <td>
                            <?php
                            if ($product->isFeatured()) {
                                echo "<span class='label label-success ". $badgeClass ." bg-success'>" . t('Featured') . "</span>";
                            } else {
                                echo "<span class='label label-default ". $badgeClass ." bg-secondary'>" . t('Not Featured') . "</span>";
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($productType = $product->getType()) { ?>
                               <?= $productType->getTypeName(); ?><br />
                            <?php } ?>


                            <?php $productgroups = $product->getGroups();
                            foreach ($productgroups as $pg) { ?>
                                <span class="label label-primary <?= $badgeClass; ?> badge-primary bg-primary"><?= h($pg->getGroup()->getGroupName()); ?></span>
                            <?php } ?>

                            <?php if (count($productgroups) === 0) { ?>
                                <em><?= t('None'); ?></em>
                            <?php } ?>
                        </td>
                        <td>
                            <div class="btn-group" style="width:100px">
                                <a class="btn btn-sm btn-primary" title="<?= t('Manage'); ?>"
                                   href="<?= Url::to('/dashboard/store/products/edit/', $product->getID()) ?>"><i class="fa fa-pencil-alt fa-pencil"></i></a>

                                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu" >
                                            <?php
                                            $page = $product->getProductPage();
                                            if ($page && !$page->isInTrash()) { ?>
                                                <li><a class="dropdown-item"  target="_blank" href="<?= $page->getCollectionLink() ?>"><?= t('View Product Page') ?></a></li>
                                            <?php } else { ?>
                                                <li><a class="dropdown-item"  style="pointer-events: none; cursor: none" disabled href=""><?= t('No product page'); ?></a></li>
                                            <?php } ?>
                                            <?php if ($multilingualEnabled) { ?>
                                            <li><a class="dropdown-item"  target="_blank" href="<?= Url::to('/dashboard/store/multilingual/products/translate/' . $product->getID()) ?>"><?= t("Translate") ?></a></li>
                                            <?php } ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <?php if ($product->isActive()) { ?>
                                                <li><button type="button" class="dropdown-item" data-product-action="deactivate" data-product-id="<?= $product->getID() ?>"><?= t('Set as Inactive') ?></button></li>
                                            <?php } else { ?>
                                                <li><button type="button" class="dropdown-item" data-product-action="activate" data-product-id="<?= $product->getID() ?>"><?= t('Set as Active') ?></button></li>
                                            <?php } ?>
                                            <?php if ($product->isFeatured()) { ?>
                                                <li><button type="button" class="dropdown-item" data-product-action="unfeature" data-product-id="<?= $product->getID() ?>"><?= t('Set as Not Featured') ?></button></li>
                                            <?php } else { ?>
                                                <li><button type="button" class="dropdown-item" data-product-action="feature" data-product-id="<?= $product->getID() ?>"><?= t('Set as Featured') ?></button></li>
                                            <?php } ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item" href="<?= Url::to('/dashboard/store/products/duplicate/', $product->getID()) ?>"><?= t('Duplicate Product') ?></a></li>
                                            <li><button type="button" class="dropdown-item text-danger" data-product-action="delete" data-product-id="<?= $product->getID() ?>"><?= t('Delete Product') ?></button></li>
                                        </ul>

                            </div>
                        </td>
                    </tr>
                <?php }
            } ?>
            </tbody>
        </table>
            <?php } else { ?>
                 <br/><p class="alert alert-info"><?= t('No Products Found'); ?></p>
            <?php } ?>
        </div>

        <?php if ($paginator->getTotalPages() > 1) { ?>
            <div class="ccm-search-results-pagination">
                <?= $pagination ?>
            </div>
        <?php } ?>

    </div>

<?php } ?>

<?php
if ($controller->getAction() == 'duplicate') {
    /**
     * @var string $newProductName
     */
    ?>
    <form method="post" action="<?= $view->action('duplicate', $product->getID()) ?>">
        <?= $token->output('community_store'); ?>
        <div class="form-group">
            <?= $form->label('newName', t("New Product Name")); ?>
            <?= $form->text('newName', $newProductName); ?>
        </div>

        <div class="form-group">
            <?= $form->label('newSKU', t("New Product SKU")); ?>
            <?= $form->text('newSKU', $product->getSKU()); ?>
        </div>

        <input type="submit" class="btn btn-primary" value="<?= t('Duplicate Product'); ?>">
    </form>

<?php } ?>


<style>
    @media (max-width: 992px) {
        div#ccm-dashboard-content div.ccm-dashboard-content-full {
            margin-left: -20px !important;
            margin-right: -20px !important;
        }
    }

    .smallbreak {
       height: 10px;
        display: block;
        content: '';
    }

    .product-bulk-actions:not(.hidden) {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        position: sticky;
        top: 48px;
        z-index: 10;
        padding: 10px 12px;
        margin-bottom: 10px;
        background: #f1f5fb;
        border: 1px solid #d6e2f3;
        border-radius: 4px;
    }

    .product-active-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-bottom: 12px;
    }

    .product-active-filter {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        background: #e9ecef;
        color: #212529;
        font-size: 0.875rem;
        text-decoration: none;
    }

    .product-active-filter:hover {
        background: #dee2e6;
        color: #212529;
    }

    .product-clear-filters {
        font-size: 0.875rem;
        margin-left: 4px;
    }

    .product-bulk-actions .product-select-matching {
        flex-basis: 100%;
        font-size: 0.875rem;
    }

    .product-bulk-actions .product-clear-selection {
        margin-left: auto;
    }

    .ccm-search-results-table .product-select-column {
        width: 1%;
        padding-right: 0;
    }
</style>

<script>
    communityStoreDashboard.ready(function () {
        document.querySelectorAll('.btn-selectfile').forEach(function (button) {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                var pvfid = button.getAttribute('data-pvfid');

                ConcreteFileManager.launchDialog(function (data) {
                    ConcreteFileManager.getFileDetails(data.fID, function (r) {
                        var template = document.createElement('template');
                        template.innerHTML = r.files[0].resultsThumbnailImg;

                        document.getElementById('pvfID-' + pvfid).value = data.fID;
                        var image = document.getElementById('pvfIDImage-' + pvfid);
                        image.src = template.content.firstChild.src;
                        image.title = r.files[0].title;
                        communityStoreDashboard.setHidden(image, false);
                        communityStoreDashboard.setHidden(button.nextElementSibling, false);
                    });
                }, {
                    filters: [{"field": "type", "type": 1}]
                });
            });
        });

        document.querySelectorAll('.btn-clearfile').forEach(function (button) {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                var pvfid = button.getAttribute('data-pvfid');

                document.getElementById('pvfID-' + pvfid).value = '';
                var image = document.getElementById('pvfIDImage-' + pvfid);
                image.src = '';
                communityStoreDashboard.setHidden(image, true);
                communityStoreDashboard.setHidden(button, true);
            });
        });
    });
</script>

<style>
    #ccm-dashboard-content-regular .nav-pills.nav-stacked .active a {
        font-weight: bold
    }

    .cke_editable {
        min-height: 0;
    }
</style>
