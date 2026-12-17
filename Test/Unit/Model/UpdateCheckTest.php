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

namespace Payone\Core\Test\Unit\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Payone\Core\Model\UpdateCheck as ClassToTest;
use Payone\Core\Test\Unit\BaseTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;

#[AllowMockObjectsWithoutExpectations]
class UpdateCheckTest extends BaseTestCase
{
    /**
     * @var CurlFactory|\PHPUnit\Framework\MockObject\MockObject
     */
    private $curlFactory;

    /**
     * @var CacheInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $cache;

    /**
     * @var ScopeConfigInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    private $scopeConfig;

    protected function setUp(): void
    {
        $this->curlFactory = $this->getMockBuilder(CurlFactory::class)->disableOriginalConstructor()->onlyMethods(['create'])->getMock();
        $this->cache = $this->getMockBuilder(CacheInterface::class)->getMock();
        $this->scopeConfig = $this->getMockBuilder(ScopeConfigInterface::class)->getMock();
        $this->scopeConfig->method('getValue')->willReturn('1');
    }

    private function getClassToTest()
    {
        return new ClassToTest($this->curlFactory, $this->cache, $this->scopeConfig);
    }

    /**
     * Returns a curl mock answering the given urls with [status, body]
     *
     * @param array $aResponses
     * @return Curl|\PHPUnit\Framework\MockObject\MockObject
     */
    private function getCurlMock(array $aResponses)
    {
        $curl = $this->getMockBuilder(Curl::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setTimeout', 'setOption', 'addHeader', 'get', 'getStatus', 'getBody'])
            ->getMock();

        $sCurrentUrl = null;
        $curl->method('get')->willReturnCallback(function ($sUrl) use (&$sCurrentUrl) {
            $sCurrentUrl = $sUrl;
        });
        $curl->method('getStatus')->willReturnCallback(function () use (&$sCurrentUrl, $aResponses) {
            return isset($aResponses[$sCurrentUrl]) ? $aResponses[$sCurrentUrl][0] : 404;
        });
        $curl->method('getBody')->willReturnCallback(function () use (&$sCurrentUrl, $aResponses) {
            return isset($aResponses[$sCurrentUrl]) ? $aResponses[$sCurrentUrl][1] : '';
        });

        return $curl;
    }

    public function testNormalizeVersion()
    {
        $this->assertSame('3.18.2', ClassToTest::normalizeVersion('v3.18.2'));
        $this->assertSame('3.18.2', ClassToTest::normalizeVersion('3.18.2'));
        $this->assertNull(ClassToTest::normalizeVersion('v3.18.2-rc1'));
        $this->assertNull(ClassToTest::normalizeVersion('3182'));
        $this->assertNull(ClassToTest::normalizeVersion(null));
        $this->assertNull(ClassToTest::normalizeVersion(['v3.18.2']));
    }

    public function testDisabledDoesNotRequest()
    {
        $this->scopeConfig = $this->getMockBuilder(ScopeConfigInterface::class)->getMock();
        $this->scopeConfig->method('getValue')->willReturn('0');
        $this->curlFactory->expects($this->never())->method('create');
        $this->cache->expects($this->never())->method('load');

        $this->assertSame('', $this->getClassToTest()->getAvailableUpdate());
    }

    public function testNewerVersionFromCache()
    {
        $this->cache->method('load')->willReturn(json_encode(['version' => '99.0.0']));
        $this->curlFactory->expects($this->never())->method('create');

        $this->assertSame('99.0.0', $this->getClassToTest()->getAvailableUpdate());
    }

    public function testSameOrOlderVersionFromCache()
    {
        $this->cache->method('load')->willReturn(json_encode(['version' => '1.0.0']));
        $this->assertSame('', $this->getClassToTest()->getAvailableUpdate());
    }

    public function testCachedFailureIsNotRequestedAgain()
    {
        $this->cache->method('load')->willReturn(json_encode(['version' => null]));
        $this->curlFactory->expects($this->never())->method('create');

        $this->assertSame('', $this->getClassToTest()->getAvailableUpdate());
    }

    public function testLatestReleaseIsFetchedAndCachedForOneDay()
    {
        $this->cache->method('load')->willReturn(false);
        $this->curlFactory->expects($this->once())->method('create')->willReturn($this->getCurlMock([
            ClassToTest::RELEASE_API_URL => [200, json_encode(['tag_name' => 'v99.1.0', 'draft' => false, 'prerelease' => false])],
        ]));
        $this->cache->expects($this->once())->method('save')
            ->with(json_encode(['version' => '99.1.0']), ClassToTest::CACHE_ID, [], ClassToTest::CACHE_LIFETIME);

        $classToTest = $this->getClassToTest();
        $this->assertSame('99.1.0', $classToTest->getAvailableUpdate());
        // second call in the same request uses the stored result
        $this->assertSame('99.1.0', $classToTest->getAvailableUpdate());
    }

    public function testPrereleaseFallsBackToHighestTag()
    {
        $this->cache->method('load')->willReturn(false);
        $this->curlFactory->method('create')->willReturnCallback(function () {
            return $this->getCurlMock([
                ClassToTest::RELEASE_API_URL => [200, json_encode(['tag_name' => 'v99.2.0-beta', 'prerelease' => true])],
                ClassToTest::TAGS_API_URL => [200, json_encode([
                    ['name' => 'v3.18.2'],
                    ['name' => 'v99.0.1'],
                    ['name' => 'v99.2.0-beta'],
                    ['name' => 'v10.0.0'],
                ])],
            ]);
        });

        $this->assertSame('99.0.1', $this->getClassToTest()->getAvailableUpdate());
    }

    public function testErrorIsCachedShorter()
    {
        $this->cache->method('load')->willReturn(false);
        $curl = $this->getMockBuilder(Curl::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setTimeout', 'setOption', 'addHeader', 'get', 'getStatus', 'getBody'])
            ->getMock();
        $curl->method('get')->willThrowException(new \Exception('Could not resolve host'));
        $this->curlFactory->method('create')->willReturn($curl);
        $this->cache->expects($this->once())->method('save')
            ->with(json_encode(['version' => null]), ClassToTest::CACHE_ID, [], ClassToTest::CACHE_LIFETIME_FAILURE);

        $this->assertSame('', $this->getClassToTest()->getAvailableUpdate());
    }

    public function testNon200AnswerGivesNoUpdate()
    {
        $this->cache->method('load')->willReturn(false);
        $this->curlFactory->method('create')->willReturnCallback(function () {
            return $this->getCurlMock([
                ClassToTest::RELEASE_API_URL => [403, '{"message":"API rate limit exceeded"}'],
                ClassToTest::TAGS_API_URL => [403, '{"message":"API rate limit exceeded"}'],
            ]);
        });

        $this->assertSame('', $this->getClassToTest()->getAvailableUpdate());
    }
}
