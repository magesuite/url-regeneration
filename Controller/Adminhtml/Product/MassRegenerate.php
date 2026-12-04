<?php

declare(strict_types=1);

namespace MageSuite\UrlRegeneration\Controller\Adminhtml\Product;

class MassRegenerate extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Catalog::products';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \Magento\Ui\Component\MassAction\Filter $filter,
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\UrlRegeneration\Service\Product\UrlGenerator $productUrlGenerator
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\App\ResponseInterface
    {
        try {
            $productIds = $this->getSelectedProductIds();
            $this->productUrlGenerator->regenerate($productIds);
            $this->messageManager->addSuccessMessage(__('URLs were regenerated successfully'));
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->_redirect($this->_redirect->getRefererUrl());
    }

    protected function getSelectedProductIds(): array
    {
        $productCollection = $this->filter->getCollection($this->productCollectionFactory->create());
        $productIds = $productCollection->getAllIds();

        if (empty($productIds)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Please select products to regenerate URLs for.'));
        }

        return $productIds;
    }
}
