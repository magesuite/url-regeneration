<?php

declare(strict_types=1);

namespace MageSuite\UrlRegeneration\Block\Adminhtml\Category\Edit;

class RegenerateUrl extends \Magento\Catalog\Block\Adminhtml\Category\AbstractCategory implements \Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface
{
    protected const POST_ACTION_SCRIPT = "require(['jquery', 'mage/dataPost'], function ($) { $(document).dataPost('postData', {action: '%s', data: {form_key: '%s'}}); });";

    public function getButtonData(): array
    {
        return [
            'label' => __('Regenerate URLs'),
            'class' => 'regenerate',
            'sort_order' => 10,
            'class_name' => \MageSuite\UrlRegeneration\Block\Widget\Button\SecondarySplitButton::class,
            'options' => $this->getOptions(),
        ];
    }

    protected function getOptions(): array
    {
        $categoryId = (int)$this->getCategoryId();

        $splitButtonOptions = [
            [
                'label' => __('Only this category'),
                'onclick' => $this->getPostActionScript($categoryId, false),
                'default' => true,
            ],
            [
                'label' => __('This category and subcategories'),
                'onclick' => $this->getPostActionScript($categoryId, true),
                'default' => false,
            ],
        ];

        $storeId = $this->getStoreId();

        if (!$storeId) {
            return $splitButtonOptions;
        }

        $splitButtonOptions[] = [
            'label' => __('This category for current store'),
            'onclick' => $this->getPostActionScript($categoryId, false, $storeId),
            'default' => false,
        ];
        $splitButtonOptions[] = [
            'label' => __('This category and subcategories for current store'),
            'onclick' => $this->getPostActionScript($categoryId, true, $storeId),
            'default' => false,
        ];

        return $splitButtonOptions;
    }

    protected function getStoreId(): int
    {
        return (int)$this->getRequest()->getParam('store');
    }

    protected function getPostActionScript(int $categoryId, bool $withSubcategories, ?int $storeId = null): string
    {
        $actionUrl = $this->getActionUrl($categoryId, $withSubcategories, $storeId);

        return sprintf(self::POST_ACTION_SCRIPT, $this->_escaper->escapeJs($actionUrl), $this->_escaper->escapeJs($this->getFormKey()));
    }

    protected function getActionUrl(int $categoryId, bool $withSubcategories = false, ?int $storeId = null): string
    {
        $params = [
            'category_id' => $categoryId,
            'with_subcategories' => (int)$withSubcategories,
        ];

        if ($storeId !== null) {
            $params['store_id'] = $storeId;
        }

        return $this->getUrl('urlregeneration/category/regenerate', $params);
    }
}
