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

namespace Payone\Core\Test\Unit\Model\Handler;

use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Payone\Core\Model\Handler\Cancellation as ClassToTest;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Payone\Core\Test\Unit\BaseTestCase;
use Payone\Core\Test\Unit\PayoneObjectManager;
use Magento\Checkout\Model\Session;
use Magento\Sales\Model\OrderFactory;
use Magento\Quote\Model\QuoteRepository;
use Magento\Framework\Exception\LocalizedException;
use Payone\Core\Model\ResourceModel\TransactionStatus;

#[AllowMockObjectsWithoutExpectations]
class CancellationTest extends BaseTestCase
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
     * @var Order|\PHPUnit_Framework_MockObject_MockObject
     */
    private $order;

    /** @var Quote|\PHPUnit\Framework\MockObject\MockObject */
    private $currentQuote;

    /**
     * @var TransactionStatus|\PHPUnit\Framework\MockObject\MockObject
     */
    private $transactionStatus;

    protected function setUp(): void
    {
        $this->objectManager = $this->getObjectManager();

        $this->currentQuote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->getMock();
        $this->currentQuote->method('getId')->willReturn(123);

        $oldQuote = $this->getMockBuilder(Quote::class)->disableOriginalConstructor()->getMock();
        $oldQuote->method('getId')->willReturn(321);

        $checkoutSession = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote', '__call'])
            ->getMock();
        $checkoutSessionData = [
            'getPayoneCustomerIsRedirected' => true,
            'getLastOrderId' => 123,
            'getLastQuoteId' => 123,
        ];
        $checkoutSession->method('__call')->willReturnCallback(function ($method) use (&$checkoutSession, &$checkoutSessionData) {
            if (array_key_exists($method, $checkoutSessionData)) {
                return $checkoutSessionData[$method];
            }
            return strpos($method, 'get') === 0 ? null : $checkoutSession;
        });
        $checkoutSession->method('getQuote')->willReturn($this->currentQuote);

        $this->order = $this->getMockBuilder(Order::class)->disableOriginalConstructor()->getMock();
        $this->order->method('load')->willReturn($this->order);
        $this->order->method('getIncrementId')->willReturn(123);

        $orderFactory = $this->getMockBuilder(OrderFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $orderFactory->method('create')->willReturn($this->order);

        $quoteRepository = $this->getMockBuilder(QuoteRepository::class)->disableOriginalConstructor()->getMock();
        $quoteRepository->method('get')->willReturn($oldQuote);

        $this->transactionStatus = $this->getMockBuilder(TransactionStatus::class)->disableOriginalConstructor()->getMock();

        $this->classToTest = $this->objectManager->getObject(ClassToTest::class, [
            'checkoutSession' => $checkoutSession,
            'orderFactory' => $orderFactory,
            'quoteRepository' => $quoteRepository,
            'transactionStatus' => $this->transactionStatus
        ]);
    }

    public function testHandle()
    {
        $this->transactionStatus->method('getAppointedIdByTxid')->willReturn(null);
        $this->order->method('canCancel')->willReturn(true);
        $this->order->expects($this->once())->method('cancel')->willReturnSelf();
        $this->order->method('isCanceled')->willReturn(true);
        $this->order->method('getStatus')->willReturn('custom_canceled');
        $this->order->expects($this->once())->method('addStatusToHistory')->with('custom_canceled');
        $this->order->expects($this->once())->method('save');
        $this->currentQuote->expects($this->once())->method('merge');

        $result = $this->classToTest->handle();
        $this->assertNull($result);
    }

    public function testMagentoDisallowsCancellation()
    {
        $this->order->method('canCancel')->willReturn(false);
        $this->order->method('isCanceled')->willReturn(false);
        $this->order->expects($this->never())->method('cancel');
        $this->order->expects($this->never())->method('addStatusToHistory');
        $this->order->expects($this->never())->method('save');
        $this->currentQuote->expects($this->never())->method('merge');

        $this->classToTest->handle();
    }

    public function testAlreadyCanceledOrderRecoversCartWithoutAnotherHistoryEntry()
    {
        $this->order->method('canCancel')->willReturn(false);
        $this->order->method('isCanceled')->willReturn(true);
        $this->order->expects($this->never())->method('cancel');
        $this->order->expects($this->never())->method('addStatusToHistory');
        $this->order->expects($this->never())->method('save');
        $this->currentQuote->expects($this->once())->method('merge');

        $this->classToTest->handle();
    }

    public function testUnsuccessfulCancellationDoesNotChangeStatusOrRestoreCart()
    {
        $this->order->method('canCancel')->willReturn(true);
        $this->order->expects($this->once())->method('cancel')->willReturnSelf();
        $this->order->method('isCanceled')->willReturn(false);
        $this->order->expects($this->never())->method('addStatusToHistory');
        $this->order->expects($this->never())->method('save');
        $this->currentQuote->expects($this->never())->method('merge');

        $this->classToTest->handle();
    }

    public function testHandleHasInvoice()
    {
        $this->transactionStatus->method('getAppointedIdByTxid')->willReturn(null);
        $this->order->method('hasInvoices')->willReturn(true);
        $this->order->expects($this->never())->method('canCancel');
        $this->order->expects($this->never())->method('cancel');

        $result = $this->classToTest->handle();
        $this->assertNull($result);
    }

    public function testHandleHasAppointed()
    {
        $this->transactionStatus->method('getAppointedIdByTxid')->willReturn('12345');
        $this->order->expects($this->never())->method('canCancel');
        $this->order->expects($this->never())->method('cancel');

        $result = $this->classToTest->handle();
        $this->assertNull($result);
    }

    public function testExecuteException()
    {
        $this->transactionStatus->method('getAppointedIdByTxid')->willReturn(null);

        $exception = new \Exception();
        $this->order->method('canCancel')->willReturn(true);
        $this->order->expects($this->once())->method('cancel')->willThrowException($exception);

        $result = $this->classToTest->handle();
        $this->assertNull($result);
    }

    public function testExecuteLocalizedException()
    {
        $this->transactionStatus->method('getAppointedIdByTxid')->willReturn(null);

        $exception = new LocalizedException(__('An error occured'));
        $this->order->method('canCancel')->willReturn(true);
        $this->order->expects($this->once())->method('cancel')->willThrowException($exception);

        $result = $this->classToTest->handle();
        $this->assertNull($result);
    }
}
