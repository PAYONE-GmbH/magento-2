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

namespace Payone\Core\Block\Adminhtml\Config\Form\Field;

use Payone\Core\Model\UpdateCheck;

/**
 * Admin-block showing the installed module version and, if available, the newer release
 */
class ModuleVersion extends \Magento\Config\Block\System\Config\Form\Field
{
    /**
     * @var UpdateCheck
     */
    protected $updateCheck;

    /**
     * Constructor
     *
     * @param \Magento\Backend\Block\Template\Context $context
     * @param UpdateCheck                             $updateCheck
     * @param array                                   $data
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        UpdateCheck $updateCheck,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->updateCheck = $updateCheck;
    }

    /**
     * Remove scope label and inheritance checkbox
     *
     * @param \Magento\Framework\Data\Form\Element\AbstractElement $element
     * @return string
     */
    public function render(\Magento\Framework\Data\Form\Element\AbstractElement $element)
    {
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();
        return parent::render($element);
    }

    /**
     * Returns the version and the update notice instead of an input field
     *
     * @param \Magento\Framework\Data\Form\Element\AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(\Magento\Framework\Data\Form\Element\AbstractElement $element)
    {
        $sHtml = '<strong>'.$this->escapeHtml($this->updateCheck->getInstalledVersion()).'</strong>';

        $sUpdate = $this->updateCheck->getAvailableUpdate();
        if ($sUpdate !== '') {
            $sHtml .= '<div class="message message-warning" style="margin-top: 10px;">';
            $sHtml .= $this->escapeHtml((string)__('A new release is available: %1', $sUpdate)).' ';
            $sHtml .= '<a href="'.$this->escapeHtmlAttr(UpdateCheck::RELEASES_PAGE_URL, false).'" target="_blank" rel="noopener noreferrer">';
            $sHtml .= $this->escapeHtml((string)__('View release')).'</a>';
            $sHtml .= '</div>';
        }

        return $sHtml;
    }
}
