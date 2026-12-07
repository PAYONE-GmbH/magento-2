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

namespace Payone\Core\Model\Api\Request\Genericpayment;

use Payone\Core\Model\Methods\PayoneMethod;

/**
 * Class for the PAYONE Server API request genericpayment - "init_applepay_session"
 * Apple Pay mass enablement: PAYONE is registered with Apple for the merchant and creates the Apple Pay payment session
 */
class InitApplePaySession extends Base
{
    /**
     * Send request to PAYONE Server-API with request-type "genericpayment" and action "init_applepay_session"
     *
     * @param  PayoneMethod $oPayment     payment object
     * @param  string       $sDomainName  shop domain the Apple Pay session is requested for
     * @param  string       $sDisplayName name shown in the Apple Pay payment sheet
     * @param  string       $sCurrency
     * @return array
     */
    public function sendRequest(PayoneMethod $oPayment, $sDomainName, $sDisplayName, $sCurrency)
    {
        $this->addParameter('request', 'genericpayment');
        $this->addParameter('add_paydata[action]', 'init_applepay_session');

        $this->addParameter('mode', $oPayment->getOperationMode());
        $this->addParameter('aid', $this->shopHelper->getConfigParam('aid')); // ID of PayOne Sub-Account
        $this->addParameter('api_version', '3.11');

        $this->addParameter('clearingtype', $oPayment->getClearingtype());
        $this->addParameter('wallettype', $oPayment->getWallettype());
        $this->addParameter('currency', $sCurrency);

        $this->addParameter('add_paydata[display_name]', $sDisplayName);
        $this->addParameter('add_paydata[domain_name]', $sDomainName);

        return $this->send($oPayment);
    }
}
