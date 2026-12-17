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

namespace Payone\Core\Model\Notification;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Notification\MessageInterface;
use Payone\Core\Model\UpdateCheck;

/**
 * Admin system message shown when a newer module release is available on GitHub
 */
class NewRelease implements MessageInterface
{
    /**
     * @var UpdateCheck
     */
    protected $updateCheck;

    /**
     * @var AuthorizationInterface
     */
    protected $authorization;

    /**
     * Constructor
     *
     * @param UpdateCheck            $updateCheck
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        UpdateCheck $updateCheck,
        AuthorizationInterface $authorization
    ) {
        $this->updateCheck = $updateCheck;
        $this->authorization = $authorization;
    }

    /**
     * Retrieve unique message identity, changes with every new release
     *
     * @return string
     */
    public function getIdentity()
    {
        return 'payone_new_release_'.$this->updateCheck->getAvailableUpdate();
    }

    /**
     * Shown only to admin users who may change the PAYONE configuration
     *
     * @return bool
     */
    public function isDisplayed()
    {
        if ($this->authorization->isAllowed('Payone_Core::payone_configuration') === false) {
            return false;
        }
        return $this->updateCheck->getAvailableUpdate() !== '';
    }

    /**
     * Retrieve message text
     *
     * @return string
     */
    public function getText()
    {
        return (string)__(
            'A new PAYONE module release is available: %1 (installed: %2). <a href="%3" target="_blank" rel="noopener noreferrer">View release</a>',
            $this->updateCheck->getAvailableUpdate(),
            $this->updateCheck->getInstalledVersion(),
            UpdateCheck::RELEASES_PAGE_URL
        );
    }

    /**
     * Retrieve message severity
     *
     * @return int
     */
    public function getSeverity()
    {
        return self::SEVERITY_MAJOR;
    }
}
