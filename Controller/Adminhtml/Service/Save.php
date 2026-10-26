<?php
/**
 * SMCstylus_CspManager – Save a service.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Controller\Adminhtml\Service;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\CspManager\Model\HostList;
use SMCstylus\CspManager\Model\PresetLibrary;
use SMCstylus\CspManager\Model\ResourceModel\Service as ServiceResource;
use SMCstylus\CspManager\Model\Service;
use SMCstylus\CspManager\Model\ServiceFactory;
use SMCstylus\CspManager\Model\ServiceWriter;
use SMCstylus\MainCore\Logger\LoggerManager;

class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_CspManager::services';

    private const MAX_NAME = 128;
    private const MAX_TEXT = 2000;

    /** @var ServiceWriter */
    private ServiceWriter $writer;

    /** @var HostList */
    private HostList $hostList;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var LoggerManager */
    private LoggerManager $loggerManager;

    /** @var ServiceFactory */
    private ServiceFactory $serviceFactory;

    /** @var ServiceResource */
    private ServiceResource $serviceResource;

    /**
     * @param Context $context
     * @param ServiceFactory $serviceFactory
     * @param ServiceResource $serviceResource
     * @param ServiceWriter $writer
     * @param HostList $hostList
     * @param StoreManagerInterface $storeManager
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        Context $context,
        ServiceFactory $serviceFactory,
        ServiceResource $serviceResource,
        ServiceWriter $writer,
        HostList $hostList,
        StoreManagerInterface $storeManager,
        LoggerManager $loggerManager
    ) {
        parent::__construct($context);
        $this->serviceFactory = $serviceFactory;
        $this->serviceResource = $serviceResource;
        $this->writer = $writer;
        $this->hostList = $hostList;
        $this->storeManager = $storeManager;
        $this->loggerManager = $loggerManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create();
        $data = (array)$this->getRequest()->getPostValue();
        if (!$data) {
            return $redirect->setPath('*/*/');
        }
        $id = (int)($data['service_id'] ?? 0);

        try {
            $service = $id ? $this->loadById($id) : $this->serviceFactory->create();
            $isPreset = (bool)$service->getData('is_preset');

            $hosts = $this->hostList->fromText((string)($data['hosts_text'] ?? ''));
            $values = [
                'is_enabled' => (int)(bool)($data['is_enabled'] ?? 0),
                'hosts' => $this->hostList->encode($hosts),
                'store_ids' => implode(',', $this->storeIds($data['store_ids'] ?? [])),
                'areas' => implode(',', $this->areas($data['areas'] ?? [])),
            ];
            if (!$isPreset) {
                // the library owns a preset's name, category and texts
                $name = trim((string)($data['name'] ?? ''));
                if ($name === '' || mb_strlen($name) > self::MAX_NAME) {
                    throw new LocalizedException(__('Give the service a name of at most %1 characters.', self::MAX_NAME));
                }
                $category = (string)($data['category'] ?? 'custom');
                $values += [
                    'name' => $name,
                    'category' => isset(PresetLibrary::CATEGORIES[$category]) ? $category : 'custom',
                    'description' => mb_substr(trim((string)($data['description'] ?? '')), 0, self::MAX_TEXT),
                    'docs_url' => $this->url((string)($data['docs_url'] ?? '')),
                    'is_preset' => 0,
                ];
                if (!$service->getId()) {
                    $values['code'] = $this->newCode($name);
                }
            }
            if ($values['is_enabled'] && !$hosts) {
                throw new LocalizedException(__('An enabled service needs at least one host.'));
            }
            $service->addData($values);
            if ($isPreset && $service->getData('hosts') === $service->getData('default_hosts')) {
                $service->setData('update_available', 0);
            }
            $this->writer->save($service);
            $this->messageManager->addSuccessMessage(__('"%1" has been saved.', $service->getData('name')));
            if ($this->getRequest()->getParam('back')) {
                return $redirect->setPath('*/*/edit', ['service_id' => $service->getId()]);
            }

            return $redirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('The service could not be saved. The error was written to the module log.'));
            $this->loggerManager->getForModule('SMCstylus_CspManager')
                ->error('Service save failed', ['service_id' => $id, 'error' => $e->getMessage()]);
        }
        $this->_getSession()->setFormData($data);

        return $id ? $redirect->setPath('*/*/edit', ['service_id' => $id]) : $redirect->setPath('*/*/new');
    }

    /**
     * @param int $id
     * @return Service
     * @throws LocalizedException
     */
    private function loadById(int $id): Service
    {
        $service = $this->serviceFactory->create();
        $this->serviceResource->load($service, $id);
        if (!$service->getId()) {
            throw new LocalizedException(__('This service no longer exists.'));
        }

        return $service;
    }

    /**
     * @param mixed $posted
     * @return int[]
     */
    private function storeIds($posted): array
    {
        $valid = array_map('intval', array_keys($this->storeManager->getStores()));
        $ids = array_map('intval', is_array($posted) ? $posted : []);

        return array_values(array_intersect($ids, $valid));
    }

    /**
     * @param mixed $posted
     * @return string[]
     */
    private function areas($posted): array
    {
        $areas = array_intersect(is_array($posted) ? $posted : [], [Service::AREA_FRONTEND, Service::AREA_ADMIN]);

        return array_values($areas) ?: [Service::AREA_FRONTEND];
    }

    /**
     * @param string $url
     * @return string
     * @throws LocalizedException
     */
    private function url(string $url): string
    {
        $url = trim($url);
        if ($url !== '' && !preg_match('~^https?://~i', $url)) {
            throw new LocalizedException(__('The documentation link must start with http:// or https://.'));
        }

        return mb_substr($url, 0, 512);
    }

    /**
     * A unique code for a new custom service.
     *
     * @param string $name
     * @return string
     */
    private function newCode(string $name): string
    {
        $slug = trim((string)preg_replace('/[^a-z0-9]+/', '_', strtolower($name)), '_') ?: 'service';
        $code = 'custom_' . substr($slug, 0, 40);
        for ($i = 2; $this->writer->load($code)->getId(); $i++) {
            $code = 'custom_' . substr($slug, 0, 40) . '_' . $i;
        }

        return $code;
    }
}
