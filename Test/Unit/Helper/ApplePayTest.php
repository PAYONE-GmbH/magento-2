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
 * @copyright 2003 - 2020 Payone GmbH
 * @license   <http://www.gnu.org/licenses/> GNU Lesser General Public License
 * @link      http://www.payone.de
 */

namespace Payone\Core\Test\Unit\Helper;

use Payone\Core\Helper\ApplePay as ClassToTest;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Payone\Core\Test\Unit\BaseTestCase;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Helper\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\Read;

#[AllowMockObjectsWithoutExpectations]
class ApplePayTest extends BaseTestCase
{
    /**
     * @var ClassToTest
     */
    private $classToTest;

    /**
     * @var ScopeConfigInterface|\PHPUnit_Framework_MockObject_MockObject
     */
    private $scopeConfig;

    protected function setUp(): void
    {
        $objectManager = $this->getObjectManager();

        $this->scopeConfig = $this->getMockBuilder(ScopeConfigInterface::class)->disableOriginalConstructor()->getMock();
        $context = $objectManager->getObject(Context::class, ['scopeConfig' => $this->scopeConfig]);

        $store = $this->getMockBuilder(StoreInterface::class)->disableOriginalConstructor()->getMock();
        $store->method('getCode')->willReturn('test');

        $storeManager = $this->getMockBuilder(StoreManagerInterface::class)->disableOriginalConstructor()->getMock();
        $storeManager->method('getStore')->willReturn($store);

        $read = $this->getMockBuilder(Read::class)->disableOriginalConstructor()->getMock();
        $read->method('getAbsolutePath')->willReturn("Upload Path");

        $filesystem = $this->getMockBuilder(Filesystem::class)->disableOriginalConstructor()->getMock();
        $filesystem->method('getDirectoryRead')->willReturn($read);

        $this->classToTest = $objectManager->getObject(ClassToTest::class, [
            'context' => $context,
            'storeManager' => $storeManager,
            'filesystem' => $filesystem,
        ]);
    }

    public function testGetApplePayUploadPath()
    {
        $result = $this->classToTest->getApplePayUploadPath();

        $this->assertNotEmpty($result);
    }

    public function testHasMerchantId()
    {
        $this->scopeConfig->method('getValue')->willReturn("merchantId");

        $result = $this->classToTest->hasMerchantId();
        $this->assertTrue($result);
    }

    public function testHasMerchantIdFalse()
    {
        $this->scopeConfig->method('getValue')->willReturn(null);

        $result = $this->classToTest->hasMerchantId();
        $this->assertFalse($result);

        $result = $this->classToTest->isConfigurationComplete();
        $this->assertFalse($result);
    }

    public function testHasFiles()
    {
        $testFile = "unit.test";
        $this->scopeConfig->method('getValue')->willReturn($testFile);

        $uploadPath = $this->classToTest->getApplePayUploadPath();
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath);
        }

        $path = $this->classToTest->getApplePayUploadPath().$testFile;
        file_put_contents($path, "test");

        $result = $this->classToTest->hasCertificateFile();
        $this->assertTrue($result);

        $result = $this->classToTest->hasPrivateKeyFile();
        $this->assertTrue($result);

        $result = $this->classToTest->isConfigurationComplete();
        $this->assertTrue($result);

        unlink($path);
    }

    public function testHasPrivateKeyFileFalse()
    {
        $this->scopeConfig->method('getValue')->willReturn(null);

        $result = $this->classToTest->hasPrivateKeyFile();
        $this->assertFalse($result);
    }

    /**
     * Returns a value map callback for the scope config mock
     *
     * @param  array $aValues config key => value
     * @return \Closure
     */
    private function getConfigCallback($aValues)
    {
        return function ($sPath) use ($aValues) {
            $aParts = explode('/', $sPath);
            $sKey = end($aParts);
            return $aValues[$sKey] ?? null;
        };
    }

    public function testIsMassEnablementActive()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback(['mass_enablement' => '1']));

        $this->assertTrue($this->classToTest->isMassEnablementActive());
    }

    public function testIsMassEnablementActiveFalse()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback(['mass_enablement' => '0']));

        $this->assertFalse($this->classToTest->isMassEnablementActive());
    }

    public function testIsConfigurationCompleteMassEnablement()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback([
            'mass_enablement' => '1',
            'types' => 'visa,masterCard',
        ]));

        $this->assertTrue($this->classToTest->isConfigurationComplete());
    }

    public function testIsConfigurationCompleteWithoutCardTypes()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback([
            'mass_enablement' => '1',
            'types' => '',
        ]));

        $this->assertFalse($this->classToTest->hasCardTypes());
        $this->assertFalse($this->classToTest->isConfigurationComplete());
    }

    public function testGetDomainAssociation()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback(['domain_association' => "  7B227073704964223A2246  \n"]));

        $this->assertEquals('7B227073704964223A2246', $this->classToTest->getDomainAssociation());
    }

    public function testGetDomainAssociationEmpty()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback(['domain_association' => '   ']));

        $this->assertNull($this->classToTest->getDomainAssociation());
    }

    public function testGetDomainAssociationInvalidCharacters()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback(['domain_association' => "abc\x00def"]));

        $this->assertNull($this->classToTest->getDomainAssociation());
    }

    public function testGetDomainAssociationTooLong()
    {
        $this->scopeConfig->method('getValue')->willReturnCallback($this->getConfigCallback(['domain_association' => str_repeat('A', 65537)]));

        $this->assertNull($this->classToTest->getDomainAssociation());
    }

    public function testIsConfigurationComplete()
    {
        $this->scopeConfig->method('getValue')->willReturn("not.existing");

        $result = $this->classToTest->isConfigurationComplete();
        $this->assertFalse($result);
    }
}
