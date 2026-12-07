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

namespace Payone\Core\Model\ApplePay;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Payone\Core\Controller\ApplePay\DomainAssociation;

/**
 * Routes /.well-known/apple-developer-merchantid-domain-association to the controller serving the
 * Apple Pay domain verification file from the plugin settings
 * The frontName ".well-known" can not be registered in routes.xml, so a router is needed
 */
class DomainAssociationRouter implements RouterInterface
{
    /**
     * Path Apple fetches the domain verification file from
     *
     * @var string
     */
    const PATH = '.well-known/apple-developer-merchantid-domain-association';

    /**
     * @var ActionFactory
     */
    protected $actionFactory;

    /**
     * Constructor
     *
     * @param ActionFactory $actionFactory
     */
    public function __construct(ActionFactory $actionFactory)
    {
        $this->actionFactory = $actionFactory;
    }

    /**
     * Returns the controller serving the domain verification file if the path matches
     *
     * @param  RequestInterface $request
     * @return ActionInterface|null
     */
    public function match(RequestInterface $request)
    {
        $sPath = trim((string)$request->getPathInfo(), '/');
        if ($sPath !== self::PATH && $sPath !== self::PATH.'.txt') {
            return null;
        }

        // names are used for the full action name (events, logging)
        $request->setModuleName('payone')
            ->setControllerName('applepay')
            ->setActionName('domainassociation');

        return $this->actionFactory->create(DomainAssociation::class);
    }
}
