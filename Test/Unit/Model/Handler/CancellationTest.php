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

use Magento\Checkout\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Api\Data\OrderStatusHistoryInterface;
use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\OrderRepositoryInterfaceFactory;
use Magento\Sales\Api\OrderStatusHistoryRepositoryInterface;
use Magento\Sales\Model\Order;
use Payone\Core\Model\Handler\Cancellation;
use Payone\Core\Model\ResourceModel\TransactionStatus;
use Payone\Core\Test\Unit\BaseTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Psr\Log\LoggerInterface;

#[AllowMockObjectsWithoutExpectations]
class CancellationTest extends BaseTestCase
{
    private $handler;
    private $order;
    private $savedOrder;
    private $orderManagement;
    private $transactionStatus;
    private $quoteRepository;
    private $currentQuote;
    private $history;
    private $historyRepository;
    private $logger;
    private $sessionData;

    protected function setUp(): void
    {
        $this->sessionData = [
            'getPayoneCustomerIsRedirected' => true,
            'getLastOrderId' => 123,
            'getLastQuoteId' => 321,
        ];
        $session = $this->createMock(Session::class);
        $session->method('__call')->willReturnCallback(function ($method) use ($session) {
            if ($method === 'unsPayoneCustomerIsRedirected') {
                $this->sessionData['getPayoneCustomerIsRedirected'] = false;
            }
            return $this->sessionData[$method] ?? $session;
        });
        $this->currentQuote = $this->createMock(Quote::class);
        $session->method('getQuote')->willReturn($this->currentQuote);
        $this->quoteRepository = $this->createMock(CartRepositoryInterface::class);

        $this->order = $this->createMock(Order::class);
        $this->order->expects($this->never())->method('addStatusToHistory');
        $this->order->expects($this->never())->method('save');
        $this->savedOrder = $this->createMock(Order::class);
        $this->savedOrder->method('getEntityId')->willReturn(123);
        $this->savedOrder->expects($this->never())->method('addStatusToHistory');
        $this->savedOrder->expects($this->never())->method('save');
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->with(123)->willReturn($this->order);
        $afterCancel = $this->createMock(OrderRepositoryInterface::class);
        $afterCancel->method('get')->with(123)->willReturn($this->savedOrder);
        $repositoryFactory = $this->createMock(OrderRepositoryInterfaceFactory::class);
        $repositoryFactory->method('create')->willReturn($orderRepository, $afterCancel);
        $this->orderManagement = $this->createMock(OrderManagementInterface::class);
        $this->transactionStatus = $this->createMock(TransactionStatus::class);
        $this->history = $this->createMock(OrderStatusHistoryInterface::class);
        $historyFactory = $this->createMock(OrderStatusHistoryInterfaceFactory::class);
        $historyFactory->method('create')->willReturn($this->history);
        $this->historyRepository = $this->createMock(OrderStatusHistoryRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->handler = new Cancellation(
            $session,
            $repositoryFactory,
            $this->quoteRepository,
            $this->transactionStatus,
            $this->orderManagement,
            $historyFactory,
            $this->historyRepository,
            $this->logger
        );
    }

    private function expectCartRecovery()
    {
        $oldQuote = $this->createMock(Quote::class);
        $oldQuote->method('getId')->willReturn(321);
        $this->quoteRepository->expects($this->once())->method('get')->with(321)->willReturn($oldQuote);
        $this->currentQuote->expects($this->once())->method('merge')->with($oldQuote);
        $this->currentQuote->expects($this->once())->method('collectTotals');
        $this->quoteRepository->expects($this->once())->method('save')->with($this->currentQuote);
    }

    private function expectNoRecovery()
    {
        $this->historyRepository->expects($this->never())->method('save');
        $this->quoteRepository->expects($this->never())->method('get');
        $this->quoteRepository->expects($this->never())->method('save');
        $this->currentQuote->expects($this->never())->method('merge');
    }

    public function testSuccessfulCancellationPreservesConfiguredStatusAndRestoresCartOnce()
    {
        $this->orderManagement->expects($this->once())->method('cancel')->with(123)->willReturn(true);
        $this->savedOrder->method('getState')->willReturn(Order::STATE_CANCELED);
        $this->savedOrder->method('getStatus')->willReturn('custom_canceled');
        $this->history->expects($this->once())->method('setParentId')->with(123);
        $this->history->expects($this->once())->method('setStatus')->with('custom_canceled');
        $this->history->expects($this->once())->method('setIsCustomerNotified')->with(false);
        $this->history->expects($this->once())->method('setIsVisibleOnFront')->with(false);
        $this->historyRepository->expects($this->once())->method('save')->with($this->history);
        $this->expectCartRecovery();

        $this->handler->handle();
        $this->handler->handle();
    }

    public function testMagentoDeclinesCancellation()
    {
        $this->orderManagement->expects($this->once())->method('cancel')->with(123)->willReturn(false);
        $this->order->method('getState')->willReturn(Order::STATE_NEW);
        $this->logger->expects($this->once())->method('warning');
        $this->expectNoRecovery();

        $this->handler->handle();
    }

    public function testSuccessWithoutCanceledStateDoesNotRestoreCart()
    {
        $this->orderManagement->expects($this->once())->method('cancel')->willReturn(true);
        $this->savedOrder->method('getState')->willReturn(Order::STATE_NEW);
        $this->savedOrder->method('getStatus')->willReturn('canceled');
        $this->logger->expects($this->once())->method('warning');
        $this->expectNoRecovery();

        $this->handler->handle();
    }

    public function testOrderWithInvoiceIsSkipped()
    {
        $this->order->method('hasInvoices')->willReturn(true);
        $this->orderManagement->expects($this->never())->method('cancel');
        $this->expectNoRecovery();

        $this->handler->handle();
    }

    public function testAppointedOrderIsSkipped()
    {
        $this->transactionStatus->method('getAppointedIdByTxid')->willReturn('12345');
        $this->orderManagement->expects($this->never())->method('cancel');
        $this->expectNoRecovery();

        $this->handler->handle();
    }

    public function testAlreadyCanceledOrderIsSkipped()
    {
        $this->order->method('isCanceled')->willReturn(true);
        $this->orderManagement->expects($this->never())->method('cancel');
        $this->expectNoRecovery();

        $this->handler->handle();
    }

    public function testCancellationExceptionIsLoggedAndNotRetried()
    {
        $this->orderManagement->expects($this->once())->method('cancel')
            ->willThrowException(new LocalizedException(__('Cancellation failed')));
        $this->logger->expects($this->once())->method('error');
        $this->expectNoRecovery();

        $this->handler->handle();
        $this->handler->handle();
    }

    public function testCommentFailureDoesNotPreventCartRecovery()
    {
        $this->orderManagement->expects($this->once())->method('cancel')->willReturn(true);
        $this->savedOrder->method('getState')->willReturn(Order::STATE_CANCELED);
        $this->historyRepository->expects($this->once())->method('save')->willThrowException(new \Exception());
        $this->logger->expects($this->once())->method('error');
        $this->expectCartRecovery();

        $this->handler->handle();
    }
}
