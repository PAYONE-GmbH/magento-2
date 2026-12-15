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

namespace Payone\Core\Test\Unit\Model\Methods;

use Magento\Checkout\Model\Session;
use Payone\Core\Model\Methods\PaypalV2 as ClassToTest;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use Magento\Framework\Url;
use Payone\Core\Test\Unit\BaseTestCase;
use Payone\Core\Test\Unit\PayoneObjectManager;

#[AllowMockObjectsWithoutExpectations]
class PaypalV2Test extends BaseTestCase
{
    /**
     * @var ClassToTest
     */
    private $classToTest;

    /**
     * @var ObjectManager|PayoneObjectManager
     */
    private $objectManager;

    /**
     * @var Session
     */
    private $checkoutSession;

    /**
     * Return values for the magic getters of the checkout session
     *
     * @var array
     */
    private $checkoutSessionData = [];

    protected function setUp(): void
    {
        $this->objectManager = $this->getObjectManager();

        $this->checkoutSession = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call'])
            ->getMock();
        $this->checkoutSessionData = [
            'getPayoneWorkorderId' => '12345',
            'getIsPayonePayPalExpress' => true,
        ];
        $this->checkoutSession->method('__call')->willReturnCallback(function ($method) {
            if (array_key_exists($method, $this->checkoutSessionData)) {
                return $this->checkoutSessionData[$method];
            }


            return strpos($method, 'get') === 0 ? null : $this->checkoutSession;
        });

        $url = $this->getMockBuilder(Url::class)->disableOriginalConstructor()->getMock();
        $url->method('getUrl')->willReturn('http://testdomain.org');

        $this->classToTest = $this->objectManager->getObject(ClassToTest::class, [
            'checkoutSession' => $this->checkoutSession,
            'url' => $url
        ]);
    }

    public function testGetPaymentSpecificParameters()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = true;
        $order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->getMock();

        $result = $this->classToTest->getPaymentSpecificParameters($order);
        $expected = ['wallettype' => 'PAL', 'workorderid' => '12345'];
        $this->assertEquals($expected, $result);
    }

    public function testNeedsTransactionParam()
    {
        $result = $this->classToTest->needsTransactionParam();
        $this->assertTrue($result);
    }

    public function testGetSuccessUrl()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = true;
        $expected = 'http://testdomain.org';

        $result = $this->classToTest->getSuccessUrl();
        $this->assertEquals($expected, $result);
    }

    public function testGetSuccessUrlParent()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = false;
        $expected = 'http://testdomain.org?incrementId=12345&hash=';

        $order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->getMock();
        $order->method('getIncrementId')->willReturn('12345');

        $result = $this->classToTest->getSuccessUrl($order);
        $this->assertEquals($expected, $result);
    }

    public function testNeedsProductInfoExpress()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = true;

        $result = $this->classToTest->needsProductInfo();
        $this->assertTrue($result);
    }

    public function testNeedsProductInfoNoInfoInstance()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = false;

        $result = $this->classToTest->needsProductInfo();
        $this->assertFalse($result);
    }

    public function testNeedsProductInfoExpressOrder()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = false;
        $this->classToTest->setInfoInstance($this->getPaymentInfoWithOrder('payone_paypalv2'));

        $result = $this->classToTest->needsProductInfo();
        $this->assertTrue($result);
    }

    public function testNeedsProductInfoNormalOrder()
    {
        $this->checkoutSessionData['getIsPayonePayPalExpress'] = false;
        $this->classToTest->setInfoInstance($this->getPaymentInfoWithOrder(null));

        $result = $this->classToTest->needsProductInfo();
        $this->assertFalse($result);
    }

    /**
     * @param  string|null $sExpressType
     * @return Payment
     */
    private function getPaymentInfoWithOrder($sExpressType)
    {
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['__call'])
            ->getMock();
        $order->method('__call')->willReturnCallback(function ($method) use ($sExpressType) {
            return $method == 'getPayoneExpressType' ? $sExpressType : null;
        });

        $payment = $this->getMockBuilder(Payment::class)->disableOriginalConstructor()->getMock();
        $payment->method('getOrder')->willReturn($order);
        return $payment;
    }

    public function testGetReturnedUrl()
    {
        $expected = 'http://testdomain.org';

        $result = $this->classToTest->getCancelUrl();
        $this->assertEquals($expected, $result);
    }
}
