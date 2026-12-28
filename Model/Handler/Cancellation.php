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
 * @copyright 2003 - 2018 Payone GmbH
 * @license   <http://www.gnu.org/licenses/> GNU Lesser General Public License
 * @link      http://www.payone.de
 */

namespace Payone\Core\Model\Handler;

use Magento\Checkout\Model\Session;
use Magento\Quote\Api\CartRepositoryInterface as QuoteRepo;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderStatusHistoryInterfaceFactory;
use Magento\Sales\Api\OrderManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterfaceFactory;
use Magento\Sales\Api\OrderStatusHistoryRepositoryInterface;
use Magento\Sales\Model\Order;
use Payone\Core\Model\ResourceModel\TransactionStatus;
use Psr\Log\LoggerInterface;

class Cancellation
{
    /**
     * Checkout session
     *
     * @var \Magento\Checkout\Model\Session
     */
    protected $checkoutSession;

    /** @var OrderRepositoryInterfaceFactory */
    private $orderRepositoryFactory;

    /** @var OrderManagementInterface */
    private $orderManagement;

    /** @var OrderStatusHistoryInterfaceFactory */
    private $historyFactory;

    /** @var OrderStatusHistoryRepositoryInterface */
    private $historyRepository;

    /** @var LoggerInterface */
    private $logger;

    /**
     * Quote repository
     *
     * @var QuoteRepo
     */
    protected $quoteRepository;

    /**
     * TransactionStatus resource model
     *
     * @var TransactionStatus
     */
    protected $transactionStatus;

    public function __construct(
        Session $checkoutSession,
        OrderRepositoryInterfaceFactory $orderRepositoryFactory,
        QuoteRepo $quoteRepository,
        TransactionStatus $transactionStatus,
        OrderManagementInterface $orderManagement,
        OrderStatusHistoryInterfaceFactory $historyFactory,
        OrderStatusHistoryRepositoryInterface $historyRepository,
        LoggerInterface $logger
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->orderRepositoryFactory = $orderRepositoryFactory;
        $this->quoteRepository = $quoteRepository;
        $this->transactionStatus = $transactionStatus;
        $this->orderManagement = $orderManagement;
        $this->historyFactory = $historyFactory;
        $this->historyRepository = $historyRepository;
        $this->logger = $logger;
    }

    /**
     * Determines if order should be canceled
     *
     * @param  Order $order
     * @return bool
     */
    protected function canCancelOrder(Order $order)
    {
        if ($this->hasReceivedAppointedStatus($order) === true) {
            return false;
        }

        if ($order->hasInvoices() === true) {
            return false;
        }

        return true;
    }

    /**
     * Checks if an appointed status was sent for this order
     *
     * @param  Order $order
     * @return bool
     */
    protected function hasReceivedAppointedStatus(Order $order)
    {
        $AppointedId = $this->transactionStatus->getAppointedIdByTxid($order->getPayoneTxid());
        if (!empty($AppointedId)) {
            return true;
        }
        return false;
    }

    /**
     * Return the order only when this request successfully canceled it.
     *
     * @param int $orderId
     * @return OrderInterface|null
     */
    public function cancelOrder($orderId)
    {
        // Keep the pre-check out of the shared repository cache used by Magento's cancel operation.
        /** @var Order $order */
        $order = $this->orderRepositoryFactory->create()->get($orderId);
        if ($order->isCanceled() || !$this->canCancelOrder($order)) {
            return null;
        }

        if ($this->orderManagement->cancel($orderId)) {
            // Read the persisted state independently of the object modified during cancellation.
            $order = $this->orderRepositoryFactory->create()->get($orderId);
            if ($order->getState() === Order::STATE_CANCELED) {
                return $order;
            }
        }

        $this->logger->warning('Magento did not cancel PAYONE redirect order {order_id}.', [
            'order_id' => $orderId,
            'state' => $order->getState(),
            'status' => $order->getStatus(),
        ]);
        return null;
    }

    /**
     * Persist only the comment. Magento has already saved the order and its configured status.
     */
    private function addCancellationComment(OrderInterface $order)
    {
        try {
            $history = $this->historyFactory->create();
            $history->setParentId($order->getEntityId());
            $history->setEntityName(Order::ENTITY);
            $history->setStatus($order->getStatus());
            $history->setComment((string)__('The Payone transaction has been canceled.'));
            $history->setIsCustomerNotified(false);
            $history->setIsVisibleOnFront(false);
            $this->historyRepository->save($history);
        } catch (\Exception $e) {
            // A comment failure must not prevent recovery of a successfully canceled cart.
            $this->logger->error('Could not save PAYONE cancellation comment for order {order_id}.', [
                'order_id' => $order->getEntityId(),
                'exception' => $e,
            ]);
        }
    }

    /**
     * @return void
     */
    public function handle()
    {
        if (!$this->checkoutSession->getPayoneCustomerIsRedirected()) {
            return;
        }

        $this->checkoutSession->unsPayoneCustomerIsRedirected();
        $this->checkoutSession->setIsPayoneRedirectCancellation(true);
        $orderId = $this->checkoutSession->getLastOrderId();
        if (!$orderId) {
            return;
        }

        try {
            $order = $this->cancelOrder($orderId);
            if ($order) {
                $this->addCancellationComment($order);
                $currentQuote = $this->checkoutSession->getQuote();
                $oldQuote = $this->quoteRepository->get($this->checkoutSession->getLastQuoteId());
                if ($oldQuote && $oldQuote->getId()) {
                    $currentQuote->merge($oldQuote);
                    $currentQuote->collectTotals();
                    $this->quoteRepository->save($currentQuote);
                }
            }

            $this->checkoutSession
                ->unsLastQuoteId()
                ->unsLastSuccessQuoteId()
                ->unsLastOrderId()
                ->unsLastRealOrderId();
        } catch (\Exception $e) {
            $this->logger->error('Could not process PAYONE redirect cancellation for order {order_id}.', [
                'order_id' => $orderId,
                'exception' => $e,
            ]);
        }
    }
}
