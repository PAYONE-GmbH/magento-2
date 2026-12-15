<?php

/**
 * PAYONE Magento 2 Connector is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * PAYONE Magento 2 Connector is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with PAYONE Magento 2 Connector. If not, see <http://www.gnu.org/licenses/>.
 *
 * PHP version 5
 *
 * @category  Payone
 * @package   Payone_Magento2_Plugin
 * @author    FATCHIP GmbH <support@fatchip.de>
 * @copyright 2003 - 2026 Payone GmbH
 * @license   <http://www.gnu.org/licenses/> GNU Lesser General Public License
 * @link      http://www.payone.de
 */

namespace Payone\Core\Controller\ApplePay;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Serves the Apple Pay domain verification file. The merchant pastes the content of the file downloaded
 * from the Apple Developer portal into the Apple Pay settings, Apple fetches it from
 * /.well-known/apple-developer-merchantid-domain-association (see Model\ApplePay\DomainAssociationRouter)
 * A physical file at the same path is still served by the web server first.
 */
class DomainAssociation extends \Magento\Framework\App\Action\Action implements HttpGetActionInterface
{
    /**
     * @var \Payone\Core\Helper\ApplePay
     */
    protected $applePayHelper;

    /**
     * Constructor
     *
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Payone\Core\Helper\ApplePay          $applePayHelper
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Payone\Core\Helper\ApplePay $applePayHelper
    ) {
        parent::__construct($context);
        $this->applePayHelper = $applePayHelper;
    }

    /**
     * Returns the configured domain verification file, 404 if none is configured
     *
     * @return \Magento\Framework\Controller\Result\Raw
     */
    public function execute()
    {
        /** @var \Magento\Framework\Controller\Result\Raw $oResult */
        $oResult = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $oResult->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        $oResult->setHeader('X-Content-Type-Options', 'nosniff', true);
        $oResult->setHeader('Cache-Control', 'no-store', true);

        $sContent = $this->applePayHelper->getDomainAssociation();
        if ($sContent === null) {
            $oResult->setHttpResponseCode(404);
            $oResult->setContents('');
            return $oResult;
        }

        $oResult->setContents($sContent);
        return $oResult;
    }
}
