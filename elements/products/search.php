<?php

defined('C5_EXECUTE') or die("Access Denied.");

use Concrete\Core\Support\Facade\Url;

/**
 * @var string $headerSearchAction
 * @var Concrete\Core\Form\Service\Form $form
 * @var string|null $keywords
 * @var array $filters
 * @var int $filterCount
 * @var int[] $perPageOptions
 * @var Concrete\Package\CommunityStore\Src\CommunityStore\Group\Group[]|null $groupList
 * @var Concrete\Package\CommunityStore\Src\CommunityStore\Product\ProductType\ProductType[]|null $typeList
 */
?>

<div class="ccm-header-search-form ccm-ui" data-header="file-manager">
    <form method="get" class="row row-cols-auto g-0 align-items-center" action="<?= $headerSearchAction ?>">
        <div class="ccm-header-search-form-input input-group">
            <input type="search" id="keywords" name="keywords" value="<?= h($keywords); ?>" style="min-width: 220px" placeholder="<?= t('Search by Name or SKU') ?>" class="form-control border-end-0" autocomplete="off">
            <button type="submit" class="input-group-icon" title="<?= h(t('Search')); ?>">
                <svg width="16" height="16">
                    <use xlink:href="#icon-search"></use>
                </svg>
            </button>

            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                <?= t('Filters'); ?>
                <?php if ($filterCount) { ?>
                    <span class="badge bg-primary ms-1"><?= $filterCount; ?></span>
                <?php } ?>
            </button>

            <div class="dropdown-menu dropdown-menu-end cs-product-filters">
                <?php if ($groupList) { ?>
                    <div class="mb-3">
                        <label class="form-label" for="cs-filter-group"><?= t('Product Group'); ?></label>
                        <select class="form-select form-select-sm" id="cs-filter-group" name="group">
                            <option value=""><?= t('All Groups'); ?></option>
                            <?php foreach ($groupList as $group) { ?>
                                <option value="<?= $group->getGroupID(); ?>"<?= $filters['group'] == $group->getGroupID() ? ' selected' : ''; ?>><?= h($group->getGroupName()); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>

                <?php if ($typeList) { ?>
                    <div class="mb-3">
                        <label class="form-label" for="cs-filter-type"><?= t('Product Type'); ?></label>
                        <select class="form-select form-select-sm" id="cs-filter-type" name="type">
                            <option value=""><?= t('All Types'); ?></option>
                            <?php foreach ($typeList as $type) { ?>
                                <option value="<?= $type->getTypeID(); ?>"<?= $filters['type'] == $type->getTypeID() ? ' selected' : ''; ?>><?= h($type->getTypeName()); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>

                <div class="mb-3">
                    <label class="form-label" for="cs-filter-active"><?= t('Status'); ?></label>
                    <select class="form-select form-select-sm" id="cs-filter-active" name="active">
                        <option value=""><?= tc('Products', 'Active and inactive'); ?></option>
                        <option value="1"<?= $filters['active'] === '1' ? ' selected' : ''; ?>><?= tc('Products', 'Only active'); ?></option>
                        <option value="0"<?= $filters['active'] === '0' ? ' selected' : ''; ?>><?= tc('Products', 'Only inactive'); ?></option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="cs-filter-featured"><?= t('Featured'); ?></label>
                    <select class="form-select form-select-sm" id="cs-filter-featured" name="featured">
                        <option value=""><?= tc('Products', 'Featured and not featured'); ?></option>
                        <option value="1"<?= $filters['featured'] === '1' ? ' selected' : ''; ?>><?= tc('Products', 'Only featured'); ?></option>
                        <option value="0"<?= $filters['featured'] === '0' ? ' selected' : ''; ?>><?= tc('Products', 'Only not featured'); ?></option>
                    </select>
                </div>

                <?php if ($perPageOptions) { ?>
                    <div class="mb-3">
                        <label class="form-label" for="cs-filter-per-page"><?= t('Products per page'); ?></label>
                        <select class="form-select form-select-sm" id="cs-filter-per-page" name="perPage">
                            <?php foreach ($perPageOptions as $option) { ?>
                                <option value="<?= $option; ?>"<?= $filters['perPage'] == $option ? ' selected' : ''; ?>><?= $option; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= Url::to('/dashboard/store/products'); ?>"><?= t('Reset'); ?></a>
                    <button type="submit" class="btn btn-primary btn-sm"><?= t('Apply'); ?></button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.querySelectorAll('.cs-product-filters').forEach(function (filters) {
    // leave filters set to "all" out of the URL
    filters.closest('form').addEventListener('submit', function () {
        filters.querySelectorAll('select').forEach(function (select) {
            select.disabled = select.value === '';
        });
    });
});
</script>

<style>
    .cs-product-filters {
        width: 260px;
        padding: 16px;
    }

    .cs-product-filters .form-label {
        font-weight: bold;
        margin-bottom: 4px;
    }
</style>
