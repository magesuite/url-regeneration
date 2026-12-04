<?php

declare(strict_types=1);

namespace MageSuite\UrlRegeneration\Controller\Adminhtml\Category;

class Regenerate extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Catalog::categories';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\UrlRegeneration\Service\Category\UrlGenerator $categoryUrlGenerator
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\App\ResponseInterface
    {
        $categoryId = (int)$this->_request->getParam('category_id');
        $withSubcategories = (bool)$this->_request->getParam('with_subcategories');
        $storeId = (int)$this->_request->getParam('store_id');
        $selectedStores = $storeId ? [$storeId] : null;

        try {
            $this->categoryUrlGenerator->regenerate($categoryId, $withSubcategories, $selectedStores);
            $this->messageManager->addSuccessMessage(__('URLs were regenerated successfully'));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->_redirect('catalog/category/edit', ['id' => $categoryId]);
    }
}
