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
 * @copyright 2003 - 2017 Payone GmbH
 * @license   <http://www.gnu.org/licenses/> GNU Lesser General Public License
 * @link      http://www.payone.de
 */

namespace Payone\Core\Test\Unit\Controller\Onepage;

use Magento\Quote\Model\Quote;
use Payone\Core\Controller\Onepage\Returned as ClassToTest;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Magento\Sales\Model\Order as OrderCore;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Store\App\Response\Redirect as RedirectResponse;
use Magento\Framework\App\Console\Response;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\UrlInterface;
use Payone\Core\Test\Unit\BaseTestCase;
use Payone\Core\Test\Unit\PayoneObjectManager;
use Magento\Quote\Model\QuoteRepository;
use Magento\Sales\Model\OrderRepository;
use Magento\Sales\Model\Order\Payment;
use Payone\Core\Helper\Database;
use Payone\Core\Helper\Toolkit;
use Payone\Core\Model\Handler\SubstituteOrder;
use Payone\Core\Model\Entities\TransactionStatusFactory;
use Payone\Core\Model\Entities\TransactionStatus;
use Magento\Framework\App\Request\Http;

#[AllowMockObjectsWithoutExpectations]
class ReturnedTest extends BaseTestCase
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
     * @var Session|\PHPUnit_Framework_MockObject_MockObject
     */
    private $checkoutSession;

    /**
     * @var Database|\PHPUnit_Framework_MockObject_MockObject
     */
    private $databaseHelper;

    /**
     * @var Toolkit|\PHPUnit_Framework_MockObject_MockObject
     */
    private $toolkitHelper;

    private $substituteOrder;

    protected function setUp(): void
    {
        $this->objectManager = $this->getObjectManager();

        $redirectResponse = $this->getMockBuilder(Response::class)->disableOriginalConstructor()->getMock();

        $redirect = $this->getMockBuilder(RedirectResponse::class)->disableOriginalConstructor()->getMock();
        $redirect->method('redirect')->willReturn($redirectResponse);

        $request = $this->getMockBuilder(Http::class)->disableOriginalConstructor()->getMock();
        $request->method('getParam')->willReturn('test');
        $request->method('isPost')->willReturn(true);

        $response = $this->getMockBuilder(ResponseInterface::class)->disableOriginalConstructor()->getMock();

        $url = $this->getMockBuilder(UrlInterface::class)->disableOriginalConstructor()->getMock();

        $context = $this->getMockBuilder(Context::class)->disableOriginalConstructor()->getMock();
        $context->method('getRedirect')->willReturn($redirect);
        $context->method('getRequest')->willReturn($request);
        $context->method('getResponse')->willReturn($response);
        $context->method('getUrl')->willReturn($url);

        $this->checkoutSession = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods([
                'getLastRealOrder',
                'getQuote',
                '__call',
            ])
            ->getMock();

        $quote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->getMock();

        $quoteRepository = $this->getMockBuilder(QuoteRepository::class)->disableOriginalConstructor()->getMock();
        $quoteRepository->method('get')->willReturn($quote);

        $payment = $this->getMockBuilder(Payment::class)->disableOriginalConstructor()->getMock();
        $payment->method('getId')->willReturn(123);

        $order = $this->getMockBuilder(OrderCore::class)->disableOriginalConstructor()->getMock();
        $order->method('getPayment')->willReturn($payment);

        $orderRepository = $this->getMockBuilder(OrderRepository::class)->disableOriginalConstructor()->getMock();
        $orderRepository->method('get')->willReturn($order);

        $this->databaseHelper = $this->getMockBuilder(Database::class)->disableOriginalConstructor()->getMock();
        $this->databaseHelper->method('getNotHandledTransactionsByOrderId')->willReturn([['id' => 5]]);

        $status = $this->getMockBuilder(TransactionStatus::class)->disableOriginalConstructor()->getMock();

        $statusFactory = $this->getMockBuilder(TransactionStatusFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $statusFactory->method('create')->willReturn($status);

        $this->toolkitHelper = $this->getMockBuilder(Toolkit::class)->disableOriginalConstructor()->getMock();
        $this->substituteOrder = $this->createMock(SubstituteOrder::class);

        $this->classToTest = $this->objectManager->getObject(ClassToTest::class, [
            'context' => $context,
            'checkoutSession' => $this->checkoutSession,
            'substituteOrder' => $this->substituteOrder,
            'quoteRepository' => $quoteRepository,
            'orderRepository' => $orderRepository,
            'databaseHelper' => $this->databaseHelper,
            'statusFactory' => $statusFactory,
            'toolkitHelper' => $this->toolkitHelper
        ]);
    }

    public function testCanceledStatusAloneDoesNotCreateSubstituteOrder()
    {
        $order = $this->getMockBuilder(OrderCore::class)->disableOriginalConstructor()->getMock();
        $order->method('getId')->willReturn(null);
        $order->method('getStatus')->willReturn('canceled');
        $order->method('isCanceled')->willReturn(false);
        $this->substituteOrder->expects($this->never())->method('createSubstituteOrder');

        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);

        $result = $this->classToTest->execute();
        $this->assertNull($result);
    }

    public function testCanceledStateWithCustomStatusCreatesSubstituteOrder()
    {
        $order = $this->getMockBuilder(OrderCore::class)->disableOriginalConstructor()->getMock();
        $order->method('getId')->willReturn('12345');
        $order->method('getStatus')->willReturn('custom_canceled');
        $order->method('isCanceled')->willReturn(true);
        $this->substituteOrder->expects($this->once())->method('createSubstituteOrder')->with($order);

        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);

        $result = $this->classToTest->execute();
        $this->assertNull($result);
    }

    public function testExecuteSubstitute()
    {
        $order = $this->getMockBuilder(OrderCore::class)->disableOriginalConstructor()->getMock();
        $order->method('getId')->willReturn(null);
        $order->method('isCanceled')->willReturn(true);
        $order->method('getQuoteId')->willReturn('123');
        $order->method('getData')->willReturn(['payone_txid' => '12345']);

        $quote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->getMock();
        $quote->method('setIsActive')->willReturn($quote);

        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);
        $this->checkoutSession->method('getQuote')->willReturn($quote);

        $this->databaseHelper->method('getSubstituteOrderIncrementId')->willReturn('12345');

        $this->toolkitHelper->method('isSignatureValid')->willReturn(true);

        $result = $this->classToTest->execute();
        $this->assertNull($result);
    }

    public function testExecuteInvalidHash()
    {
        $order = $this->getMockBuilder(OrderCore::class)->disableOriginalConstructor()->getMock();
        $order->method('getId')->willReturn(null);
        $order->expects($this->never())->method('loadByIncrementId');

        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);

        $this->databaseHelper->expects($this->never())->method('getSubstituteOrderIncrementId');

        $this->toolkitHelper->method('isSignatureValid')->willReturn(false);

        $result = $this->classToTest->execute();
        $this->assertNull($result);
    }
}
