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
 * @copyright 2003 - 2024 Payone GmbH
 * @license   <http://www.gnu.org/licenses/> GNU Lesser General Public License
 * @link      http://www.payone.de
 */

namespace Payone\Core\Model\Methods;

use Payone\Core\Model\PayoneConfig;
use Magento\Sales\Model\Order;

/**
 * Model for PayPalV2 payment method
 */
class PaypalV2 extends PayoneMethod
{
    /**
     * Payment method code
     *
     * @var string
     */
    protected $_code = PayoneConfig::METHOD_PAYPALV2;

    /**
     * Clearingtype for PAYONE authorization request
     *
     * @var string
     */
    protected $sClearingtype = 'wlt';

    /**
     * Wallettype for PAYONE requests
     *
     * @var string|bool
     */
    protected $sWallettype = 'PAL';

    /**
     * Determines if the redirect-parameters have to be added
     * to the authorization-request
     *
     * @var bool
     */
    protected $blNeedsRedirectUrls = true;

    /**
     * Determines if the transaction_param-parameter has to be added to the authorization-request
     *
     * @var bool
     */
    protected $blNeedsTransactionParam = true;

    /**
     * Return success url for redirect payment types
     *
     * @param  Order $oOrder
     * @return string
     */
    public function getSuccessUrl(?Order $oOrder = null)
    {
        if ($this->checkoutSession->getIsPayonePayPalExpress() === true) {
            return $this->getReturnedUrl();
        }
        return parent::getSuccessUrl($oOrder);
    }

    /**
     * @return string
     */
    public function getReturnedUrl()
    {
        return $this->url->getUrl('payone/paypal/returned');
    }

    /**
     * Returns if the current payment process is a express payment
     *
     * @return false
     */
    public function isExpressPayment()
    {
        return $this->isPayPalExpress();
    }

    /**
     * @return bool
     */
    protected function isPayPalExpress()
    {
        if ($this->checkoutSession->getIsPayonePayPalExpress() === true) {
            return true;
        }
        return false;
    }

    /**
     * Return if invoice data has to be added to the request
     * Invoice data is only mandatory for PayPal Express, for the normal PayPal flow it is optional
     *
     * @return bool
     */
    public function needsProductInfo()
    {
        if ($this->isPayPalExpress() === true) {
            return true;
        }

        $oOrder = null;
        try {
            $oOrder = $this->getInfoInstance()->getOrder(); // using getInfoInstance when it is not set will throw an exception
        } catch (\Exception $exc) {
            // do nothing
        }

        // The checkout session is not available for captures and debits in the admin area, so the order is checked instead
        if ($oOrder instanceof Order && $oOrder->getPayoneExpressType() == $this->getCode()) {
            return true;
        }
        return false;
    }

    /**
     * Return parameters specific to this payment type
     *
     * @param  Order $oOrder
     * @return array
     */
    public function getPaymentSpecificParameters(Order $oOrder)
    {
        $aParams = [
            'wallettype' => $this->getWallettype(),
        ];

        if ($this->isPayPalExpress() === true) {
            $sWorkorderId = $this->checkoutSession->getPayoneWorkorderId();
            if ($sWorkorderId) {
                $aParams['workorderid'] = $sWorkorderId;
            }
        }
        return $aParams;
    }
}
