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

namespace Payone\Core\Test\Unit\Controller\ApplePay;

use Payone\Core\Controller\ApplePay\DomainAssociation as ClassToTest;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Payone\Core\Helper\ApplePay;
use Payone\Core\Test\Unit\BaseTestCase;

#[AllowMockObjectsWithoutExpectations]
class DomainAssociationTest extends BaseTestCase
{
    /**
     * @var ClassToTest
     */
    private $classToTest;

    /**
     * @var ApplePay|\PHPUnit\Framework\MockObject\MockObject
     */
    private $applePayHelper;

    /**
     * @var Raw|\PHPUnit\Framework\MockObject\MockObject
     */
    private $result;

    protected function setUp(): void
    {
        $objectManager = $this->getObjectManager();

        $this->result = $this->getMockBuilder(Raw::class)->disableOriginalConstructor()->getMock();
        $this->result->method('setHeader')->willReturnSelf();
        $this->result->method('setContents')->willReturnSelf();
        $this->result->method('setHttpResponseCode')->willReturnSelf();

        $resultFactory = $this->getMockBuilder(ResultFactory::class)->disableOriginalConstructor()->getMock();
        $resultFactory->method('create')->willReturn($this->result);

        $context = $this->getMockBuilder(Context::class)->disableOriginalConstructor()->getMock();
        $context->method('getResultFactory')->willReturn($resultFactory);

        $this->applePayHelper = $this->getMockBuilder(ApplePay::class)->disableOriginalConstructor()->getMock();

        $this->classToTest = $objectManager->getObject(ClassToTest::class, [
            'context' => $context,
            'applePayHelper' => $this->applePayHelper,
        ]);
    }

    public function testExecute()
    {
        $this->applePayHelper->method('getDomainAssociation')->willReturn('7B227073704964223A2246');

        $this->result->expects($this->once())->method('setContents')->with('7B227073704964223A2246')->willReturnSelf();
        $this->result->expects($this->never())->method('setHttpResponseCode');

        $this->assertSame($this->result, $this->classToTest->execute());
    }

    public function testExecuteNotConfigured()
    {
        $this->applePayHelper->method('getDomainAssociation')->willReturn(null);

        $this->result->expects($this->once())->method('setHttpResponseCode')->with(404)->willReturnSelf();

        $this->assertSame($this->result, $this->classToTest->execute());
    }
}
