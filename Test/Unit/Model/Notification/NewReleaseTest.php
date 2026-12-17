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

namespace Payone\Core\Test\Unit\Model\Notification;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Notification\MessageInterface;
use Payone\Core\Model\Notification\NewRelease as ClassToTest;
use Payone\Core\Model\UpdateCheck;
use Payone\Core\Test\Unit\BaseTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;

#[AllowMockObjectsWithoutExpectations]
class NewReleaseTest extends BaseTestCase
{
    /**
     * @var UpdateCheck|\PHPUnit\Framework\MockObject\MockObject
     */
    private $updateCheck;

    /**
     * @var AuthorizationInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $authorization;

    /**
     * @var ClassToTest
     */
    private $classToTest;

    protected function setUp(): void
    {
        $this->updateCheck = $this->getMockBuilder(UpdateCheck::class)->disableOriginalConstructor()->getMock();
        $this->updateCheck->method('getInstalledVersion')->willReturn('3.18.2');
        $this->authorization = $this->getMockBuilder(AuthorizationInterface::class)->getMock();

        $this->classToTest = new ClassToTest($this->updateCheck, $this->authorization);
    }

    public function testDisplayedWithUpdate()
    {
        $this->authorization->method('isAllowed')->willReturn(true);
        $this->updateCheck->method('getAvailableUpdate')->willReturn('3.19.0');

        $this->assertTrue($this->classToTest->isDisplayed());
        $this->assertSame('payone_new_release_3.19.0', $this->classToTest->getIdentity());
        $this->assertStringContainsString('3.19.0', $this->classToTest->getText());
        $this->assertStringContainsString('3.18.2', $this->classToTest->getText());
        $this->assertStringContainsString(UpdateCheck::RELEASES_PAGE_URL, $this->classToTest->getText());
        $this->assertSame(MessageInterface::SEVERITY_MAJOR, $this->classToTest->getSeverity());
    }

    public function testNotDisplayedWithoutUpdate()
    {
        $this->authorization->method('isAllowed')->willReturn(true);
        $this->updateCheck->method('getAvailableUpdate')->willReturn('');

        $this->assertFalse($this->classToTest->isDisplayed());
    }

    public function testNotDisplayedWithoutPermission()
    {
        $this->authorization->method('isAllowed')->willReturn(false);
        $this->updateCheck->expects($this->never())->method('getAvailableUpdate');

        $this->assertFalse($this->classToTest->isDisplayed());
    }
}
