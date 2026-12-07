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
 * @copyright 2003 - 2021 Payone GmbH
 * @license   <http://www.gnu.org/licenses/> GNU Lesser General Public License
 * @link      http://www.payone.de
 */

namespace Payone\Core\Helper;

use Payone\Core\Model\PayoneConfig;
use Magento\Framework\App\Filesystem\DirectoryList;

/**
 * Helper class for sending emails
 */
class ApplePay extends \Payone\Core\Helper\Base
{
    /**
     * Maximum length of the domain verification file content
     *
     * @var int
     */
    const DOMAIN_ASSOCIATION_MAX_LENGTH = 65536;

    /**
     * @var \Magento\Framework\Filesystem
     */
    protected $filesystem;

    /**
     * Constructor
     *
     * @param \Magento\Framework\App\Helper\Context      $context
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Payone\Core\Helper\Shop                   $shopHelper
     * @param \Magento\Framework\App\State               $state
     * @param \Magento\Framework\Filesystem              $filesystem
     */
    public function __construct(
        \Magento\Framework\App\Helper\Context $context,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Payone\Core\Helper\Shop $shopHelper,
        \Magento\Framework\App\State $state,
        \Magento\Framework\Filesystem $filesystem
    ) {
        parent::__construct($context, $storeManager, $shopHelper, $state);
        $this->storeManager = $storeManager;
        $this->shopHelper = $shopHelper;
        $this->state = $state;
        $this->filesystem = $filesystem;
    }

    /**
     * Returns ApplePay file upload path
     *
     * @param  bool $blForceOldPath
     * @return string
     */
    public function getApplePayUploadPath($blForceOldPath = false)
    {
        $sNewPath = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR)->getAbsolutePath('payone-gmbh/ApplePay/');
        if($blForceOldPath === false && file_exists($sNewPath)) { // file upload path was refactored to work for Magento cloud too
            return $sNewPath;
        }
        return __DIR__.DIRECTORY_SEPARATOR."..".DIRECTORY_SEPARATOR."ApplePay".DIRECTORY_SEPARATOR;
    }

    /**
     * Checks if all needed configuration fields are correctly configured
     *
     * @return bool
     */
    public function isConfigurationComplete()
    {
        if ($this->hasCardTypes() === false) {
            return false;
        }
        if ($this->isMassEnablementActive() === true) {
            return true;
        }
        if ($this->hasMerchantId() && $this->hasCertificateFile() && $this->hasPrivateKeyFile()) {
            return true;
        }
        return false;
    }

    /**
     * Returns if Apple Pay mass enablement is active
     * The Apple Pay session is requested from PAYONE then, no own Apple developer account (merchant id, certificate) is needed
     *
     * @return bool
     */
    public function isMassEnablementActive()
    {
        return (string)$this->getConfigParam("mass_enablement", PayoneConfig::METHOD_APPLEPAY, "payment") === "1";
    }

    /**
     * Check if at least one card type is configured
     * Without supported networks Apple Pay can not be started in the browser
     *
     * @return bool
     */
    public function hasCardTypes()
    {
        $sTypes = (string)$this->getConfigParam("types", PayoneConfig::METHOD_APPLEPAY, "payone_payment");
        return !empty(array_filter(explode(",", $sTypes)));
    }

    /**
     * Returns the content of the Apple Pay domain verification file configured in the settings
     * Returns null if nothing usable is configured
     *
     * @return string|null
     */
    public function getDomainAssociation()
    {
        $sContent = $this->getConfigParam("domain_association", PayoneConfig::METHOD_APPLEPAY, "payment");
        if (!is_string($sContent)) {
            return null;
        }

        $sContent = trim($sContent);
        if ($sContent === '' || strlen($sContent) > self::DOMAIN_ASSOCIATION_MAX_LENGTH || preg_match('/[^\x20-\x7E\r\n\t]/', $sContent) === 1) {
            return null;
        }
        return $sContent;
    }

    /**
     * Check if merchant id configured
     *
     * @return bool
     */
    public function hasMerchantId()
    {
        if (!empty($this->getMerchantId())) {
            return true;
        }
        return false;
    }

    /**
     * @return string
     */
    public function getMerchantId()
    {
        return (string)$this->getConfigParam("merchant_id", PayoneConfig::METHOD_APPLEPAY, "payment");
    }

    /**
     * Check if file exists in ApplePay upload directory
     *
     * @param  string $sFile
     * @return bool
     */
    protected function isFileExisting($sFile)
    {
        if (empty($sFile)) {
            return false;
        }

        if (file_exists($this->getApplePayUploadPath().$sFile) || file_exists($this->getApplePayUploadPath(true).$sFile)) {
            return true;
        }
        return false;
    }

    /**
     * Check if certificate file is configured and exists
     *
     * @return bool
     */
    public function hasCertificateFile()
    {
        $sCertificateFile = $this->getConfigParam("certificate_file", PayoneConfig::METHOD_APPLEPAY, "payment");
        if ($this->isFileExisting($sCertificateFile) === true) {
            return true;
        }
        return false;
    }

    /**
     * Check if private key file is configured and exists
     *
     * @return bool
     */
    public function hasPrivateKeyFile()
    {
        $sPrivateKeyFile = $this->getConfigParam("private_key_file", PayoneConfig::METHOD_APPLEPAY, "payment");
        if ($this->isFileExisting($sPrivateKeyFile) === true) {
            return true;
        }
        return false;
    }
}
