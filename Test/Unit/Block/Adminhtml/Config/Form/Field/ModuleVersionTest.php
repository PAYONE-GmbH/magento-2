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

namespace Payone\Core\Test\Unit\Block\Adminhtml\Config\Form\Field;

use Payone\Core\Block\Adminhtml\Config\Form\Field\ModuleVersion as ClassToTest;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Payone\Core\Test\Unit\BaseTestCase;
use Payone\Core\Test\Unit\PayoneObjectManager;
use Payone\Core\Model\UpdateCheck;

#[AllowMockObjectsWithoutExpectations]
class ModuleVersionTest extends BaseTestCase
{
    /**
     * @var ClassToTest
     */
    private $classToTest;

    /**
     * @var UpdateCheck|\PHPUnit\Framework\MockObject\MockObject
     */
    private $updateCheck;

    /**
     * @var ObjectManager|PayoneObjectManager
     */
    private $objectManager;

    /**
     * @var bool
     */
    protected $needsObjectManagerMock = true;

    protected function setUp(): void
    {
        $this->objectManager = $this->getObjectManager();

        $this->updateCheck = $this->getMockBuilder(UpdateCheck::class)->disableOriginalConstructor()->getMock();
        $this->updateCheck->method('getInstalledVersion')->willReturn('3.18.2');

        $context = $this->objectManager->getObject(\Magento\Backend\Block\Template\Context::class, [
            'escaper' => $this->objectManager->getObject(\Magento\Framework\Escaper::class)
        ]);

        $this->classToTest = $this->objectManager->getObject(ClassToTest::class, [
            'context' => $context,
            'updateCheck' => $this->updateCheck
        ]);
    }

    protected function getElementMock()
    {
        $element = $this->getMockBuilder(AbstractElement::class)
            ->setConstructorArgs([
                $this->objectManager->getObject(\Magento\Framework\Data\Form\Element\Factory::class),
                $this->objectManager->getObject(\Magento\Framework\Data\Form\Element\CollectionFactory::class),
                $this->objectManager->getObject(\Magento\Framework\Escaper::class),
                []
            ])
            ->onlyMethods([
                'getHtmlId',
                'getName',
            ])
            ->getMock();

        $element->setData([
            'label' => 'Module version',
            'original_data' => [
                'path' => 'payone_general/global'
            ],
            'scope' => true,
            'can_use_website_value' => true,
            'can_use_default_value' => true,
        ]);

        $element->method('getHtmlId')->willReturn('payone_general_global_module_version');
        $element->method('getName')->willReturn('module_version');

        return $element;
    }

    public function testRenderWithUpdate()
    {
        $this->updateCheck->method('getAvailableUpdate')->willReturn('3.19.0');

        $result = $this->classToTest->render($this->getElementMock());
        $this->assertStringContainsString('3.18.2', $result);
        $this->assertStringContainsString('3.19.0', $result);
        $this->assertStringContainsString(UpdateCheck::RELEASES_PAGE_URL, $result);
    }

    public function testRenderWithoutUpdate()
    {
        $this->updateCheck->method('getAvailableUpdate')->willReturn('');

        $result = $this->classToTest->render($this->getElementMock());
        $this->assertStringContainsString('3.18.2', $result);
        $this->assertStringNotContainsString(UpdateCheck::RELEASES_PAGE_URL, $result);
    }
}
