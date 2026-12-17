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

namespace Payone\Core\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\Client\CurlFactory;

/**
 * Checks on GitHub whether a newer version of the module has been released
 *
 * The request target is fixed, only HTTPS is used and redirects are not followed.
 * The result is cached for one day (six hours after a failed request),
 * so the admin area never waits for GitHub on every page load.
 */
class UpdateCheck
{
    const RELEASE_API_URL = 'https://api.github.com/repos/PAYONE-GmbH/magento-2/releases/latest';
    const TAGS_API_URL = 'https://api.github.com/repos/PAYONE-GmbH/magento-2/tags?per_page=100';
    const RELEASES_PAGE_URL = 'https://github.com/PAYONE-GmbH/magento-2/releases';
    const CONFIG_PATH_ENABLED = 'payone_general/global/update_check';
    const CACHE_ID = 'payone_core_update_check';
    const CACHE_LIFETIME = 86400;
    const CACHE_LIFETIME_FAILURE = 21600;
    const REQUEST_TIMEOUT = 3;
    const MAX_RESPONSE_SIZE = 1048576;

    /**
     * @var CurlFactory
     */
    protected $curlFactory;

    /**
     * @var CacheInterface
     */
    protected $cache;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * Result of this request, so GitHub and the cache are asked only once per request
     *
     * @var string|null|false
     */
    protected $latestVersion = false;

    /**
     * Constructor
     *
     * @param CurlFactory          $curlFactory
     * @param CacheInterface       $cache
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        CurlFactory $curlFactory,
        CacheInterface $cache,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->curlFactory = $curlFactory;
        $this->cache = $cache;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Returns the version of the installed module
     *
     * @return string
     */
    public function getInstalledVersion()
    {
        return PayoneConfig::MODULE_VERSION;
    }

    /**
     * Returns if the check is switched on in the configuration
     *
     * @return bool
     */
    public function isEnabled()
    {
        return (bool)$this->scopeConfig->getValue(self::CONFIG_PATH_ENABLED);
    }

    /**
     * Returns the newer version if one is available, otherwise an empty string
     *
     * @return string
     */
    public function getAvailableUpdate()
    {
        if ($this->isEnabled() === false) {
            return '';
        }

        $sInstalled = self::normalizeVersion($this->getInstalledVersion());
        $sLatest = $this->getLatestVersion();
        if ($sInstalled === null || $sLatest === null) {
            return '';
        }

        return version_compare($sLatest, $sInstalled, '>') ? $sLatest : '';
    }

    /**
     * Returns the latest released version, from the cache if it is recent enough
     *
     * @return string|null
     */
    public function getLatestVersion()
    {
        if ($this->latestVersion !== false) {
            return $this->latestVersion;
        }

        $mCached = $this->cache->load(self::CACHE_ID);
        if (is_string($mCached) && $mCached !== '') {
            $aCached = json_decode($mCached, true);
            if (is_array($aCached) && array_key_exists('version', $aCached)) {
                $this->latestVersion = self::normalizeVersion($aCached['version']);
                return $this->latestVersion;
            }
        }

        try {
            $sVersion = $this->fetchLatestVersion();
        } catch (\Throwable $exc) {
            $sVersion = null;
        }

        try {
            $this->cache->save(
                json_encode(['version' => $sVersion]),
                self::CACHE_ID,
                [],
                $sVersion !== null ? self::CACHE_LIFETIME : self::CACHE_LIFETIME_FAILURE
            );
        } catch (\Throwable $exc) {
            // the check is repeated on the next request
        }

        $this->latestVersion = $sVersion;
        return $this->latestVersion;
    }

    /**
     * Turns a tag name like "v3.18.2" or "3.18.2" into "3.18.2", anything else into null
     *
     * @param mixed $mTag
     * @return string|null
     */
    public static function normalizeVersion($mTag)
    {
        if (!is_string($mTag)) {
            return null;
        }

        return preg_match('/^v?(\d{1,4}\.\d{1,4}\.\d{1,4})$/', trim($mTag), $aMatches) ? $aMatches[1] : null;
    }

    /**
     * Requests the latest release, falls back to the highest tag if no release is published
     *
     * @return string|null
     */
    protected function fetchLatestVersion()
    {
        $aRelease = $this->requestJson(self::RELEASE_API_URL);
        if (is_array($aRelease) && empty($aRelease['draft']) && empty($aRelease['prerelease'])) {
            $sVersion = self::normalizeVersion(isset($aRelease['tag_name']) ? $aRelease['tag_name'] : null);
            if ($sVersion !== null) {
                return $sVersion;
            }
        }

        $aTags = $this->requestJson(self::TAGS_API_URL);
        if (!is_array($aTags)) {
            return null;
        }

        $sHighest = null;
        foreach ($aTags as $aTag) {
            $sVersion = self::normalizeVersion(is_array($aTag) && isset($aTag['name']) ? $aTag['name'] : null);
            if ($sVersion !== null && ($sHighest === null || version_compare($sVersion, $sHighest, '>'))) {
                $sHighest = $sVersion;
            }
        }

        return $sHighest;
    }

    /**
     * Performs a GET request to one of the fixed GitHub API urls
     *
     * @param string $sUrl
     * @return array|null
     */
    protected function requestJson($sUrl)
    {
        if (!in_array($sUrl, [self::RELEASE_API_URL, self::TAGS_API_URL], true)) {
            return null;
        }

        $oCurl = $this->curlFactory->create();
        $oCurl->setTimeout(self::REQUEST_TIMEOUT);
        $oCurl->setOption(CURLOPT_CONNECTTIMEOUT, self::REQUEST_TIMEOUT);
        $oCurl->setOption(CURLOPT_FOLLOWLOCATION, false);
        $oCurl->setOption(CURLOPT_SSL_VERIFYPEER, true);
        $oCurl->setOption(CURLOPT_SSL_VERIFYHOST, 2);
        $oCurl->setOption(CURLOPT_MAXFILESIZE, self::MAX_RESPONSE_SIZE);
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            $oCurl->setOption(CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        $oCurl->addHeader('Accept', 'application/vnd.github+json');
        $oCurl->addHeader('User-Agent', 'payone-magento-2-update-check');

        // throws an exception on curl errors, handled by the caller
        $oCurl->get($sUrl);

        $sBody = $oCurl->getBody();
        if ((int)$oCurl->getStatus() !== 200 || !is_string($sBody) || strlen($sBody) > self::MAX_RESPONSE_SIZE) {
            return null;
        }

        $mData = json_decode($sBody, true);
        return is_array($mData) ? $mData : null;
    }
}
