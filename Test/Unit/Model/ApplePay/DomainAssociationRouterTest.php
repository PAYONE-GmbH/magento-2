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

namespace Payone\Core\Test\Unit\Model\ApplePay;

use Payone\Core\Model\ApplePay\DomainAssociationRouter as ClassToTest;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Request\Http;
use Payone\Core\Controller\ApplePay\DomainAssociation;
use Payone\Core\Test\Unit\BaseTestCase;

#[AllowMockObjectsWithoutExpectations]
class DomainAssociationRouterTest extends BaseTestCase
{
    /**
     * @var ClassToTest
     */
    private $classToTest;

    /**
     * @var ActionFactory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $actionFactory;

    protected function setUp(): void
    {
        $objectManager = $this->getObjectManager();

        $this->actionFactory = $this->getMockBuilder(ActionFactory::class)->disableOriginalConstructor()->getMock();

        $this->classToTest = $objectManager->getObject(ClassToTest::class, [
            'actionFactory' => $this->actionFactory,
        ]);
    }

    /**
     * @param  string $sPathInfo
     * @return Http|\PHPUnit\Framework\MockObject\MockObject
     */
    private function getRequest($sPathInfo)
    {
        $request = $this->getMockBuilder(Http::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getPathInfo', 'setModuleName', 'setControllerName', 'setActionName'])
            ->getMock();
        $request->method('getPathInfo')->willReturn($sPathInfo);
        $request->method('setModuleName')->willReturnSelf();
        $request->method('setControllerName')->willReturnSelf();
        $request->method('setActionName')->willReturnSelf();
        return $request;
    }

    public function testMatch()
    {
        $action = $this->getMockBuilder(DomainAssociation::class)->disableOriginalConstructor()->getMock();
        $this->actionFactory->expects($this->once())->method('create')->with(DomainAssociation::class)->willReturn($action);

        $request = $this->getRequest('/.well-known/apple-developer-merchantid-domain-association');
        $request->expects($this->once())->method('setModuleName')->with('payone')->willReturnSelf();

        $result = $this->classToTest->match($request);
        $this->assertSame($action, $result);
    }

    public function testMatchTxt()
    {
        $action = $this->getMockBuilder(DomainAssociation::class)->disableOriginalConstructor()->getMock();
        $this->actionFactory->method('create')->willReturn($action);

        $result = $this->classToTest->match($this->getRequest('/.well-known/apple-developer-merchantid-domain-association.txt'));
        $this->assertSame($action, $result);
    }

    public function testNoMatch()
    {
        $this->actionFactory->expects($this->never())->method('create');

        $this->assertNull($this->classToTest->match($this->getRequest('/checkout/cart/')));
        $this->assertNull($this->classToTest->match($this->getRequest('/.well-known/other-file')));
    }
}
