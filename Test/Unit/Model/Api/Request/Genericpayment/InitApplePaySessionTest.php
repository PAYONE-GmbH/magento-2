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

namespace Payone\Core\Test\Unit\Model\Api\Request\Genericpayment;

use Payone\Core\Model\Api\Request\Genericpayment\InitApplePaySession as ClassToTest;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Payone\Core\Helper\Api;
use Payone\Core\Helper\Shop;
use Payone\Core\Model\Methods\ApplePay;
use Payone\Core\Test\Unit\BaseTestCase;

#[AllowMockObjectsWithoutExpectations]
class InitApplePaySessionTest extends BaseTestCase
{
    /**
     * @var ClassToTest
     */
    private $classToTest;

    /**
     * @var Api|\PHPUnit\Framework\MockObject\MockObject
     */
    private $apiHelper;

    protected function setUp(): void
    {
        $objectManager = $this->getObjectManager();

        $this->apiHelper = $this->getMockBuilder(Api::class)->disableOriginalConstructor()->getMock();
        $shopHelper = $this->getMockBuilder(Shop::class)->disableOriginalConstructor()->getMock();
        $shopHelper->method('getConfigParam')->willReturn('12345');

        $this->classToTest = $objectManager->getObject(ClassToTest::class, [
            'shopHelper' => $shopHelper,
            'apiHelper' => $this->apiHelper
        ]);
    }

    public function testSendRequest()
    {
        $payment = $this->getMockBuilder(ApplePay::class)->disableOriginalConstructor()->getMock();
        $payment->method('getOperationMode')->willReturn('test');
        $payment->method('getClearingtype')->willReturn('wlt');
        $payment->method('getWallettype')->willReturn('APL');

        $response = ['status' => 'OK', 'add_paydata[applepay_payment_session]' => 'abc'];
        $this->apiHelper->method('sendApiRequest')->willReturn($response);

        $result = $this->classToTest->sendRequest($payment, 'www.testshop.net', 'Test Store', 'EUR');
        $this->assertEquals($response, $result);

        $this->assertEquals('genericpayment', $this->classToTest->getParameter('request'));
        $this->assertEquals('init_applepay_session', $this->classToTest->getParameter('add_paydata[action]'));
        $this->assertEquals('wlt', $this->classToTest->getParameter('clearingtype'));
        $this->assertEquals('APL', $this->classToTest->getParameter('wallettype'));
        $this->assertEquals('EUR', $this->classToTest->getParameter('currency'));
        $this->assertEquals('www.testshop.net', $this->classToTest->getParameter('add_paydata[domain_name]'));
        $this->assertEquals('Test Store', $this->classToTest->getParameter('add_paydata[display_name]'));
    }
}
