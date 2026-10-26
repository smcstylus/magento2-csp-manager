<?php
/**
 * SMCstylus_CspManager – Report URI for the storefront.
 *
 * Points the browsers' CSP reports at this module's endpoint on the current
 * store view, when collecting is on and no report URI is configured in
 * Magento's own CSP settings (which is then left alone).
 *
 * The URI is a path, resolved by the browser against the page: reports stay
 * on the host the page came from (www or not, a second domain), with no
 * cross-origin preflight that a server-wide CORS header could break.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Plugin;

use Magento\Csp\Api\Data\ModeConfiguredInterface;
use Magento\Csp\Model\Mode\ConfigManager;
use Magento\Csp\Model\Mode\Data\ModeConfigured;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\CspManager\Model\Config;

class ReportUri
{
    public const PATH = 'smccspmanager/report/index';

    /** @var Config */
    private Config $config;

    /** @var State */
    private State $state;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * @param Config $config
     * @param State $state
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Config $config, State $state, StoreManagerInterface $storeManager)
    {
        $this->config = $config;
        $this->state = $state;
        $this->storeManager = $storeManager;
    }

    /**
     * @param ConfigManager $subject
     * @param ModeConfiguredInterface $result
     * @return ModeConfiguredInterface
     */
    public function afterGetConfigured(ConfigManager $subject, ModeConfiguredInterface $result): ModeConfiguredInterface
    {
        if ($result->getReportUri() || !$this->config->isReportingEnabled()) {
            return $result;
        }
        try {
            if ($this->state->getAreaCode() !== Area::AREA_FRONTEND) {
                return $result;
            }
            $base = (string)parse_url($this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_LINK, true), PHP_URL_PATH);
            $url = rtrim($base, '/') . '/' . self::PATH;
        } catch (\Throwable $e) {
            return $result;
        }

        return new ModeConfigured($result->isReportOnly(), $url);
    }
}
