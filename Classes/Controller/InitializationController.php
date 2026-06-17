<?php
declare(strict_types=1);

namespace JambageCom\ExampleUserfunc\Controller;


/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

use Psr\Http\Message\ServerRequestInterface;

use TYPO3\CMS\Core\Service\MarkerBasedTemplateService;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;


class InitializationController implements SingletonInterface
{
    /**
    * does the initialization stuff
    *
    * @param		Composite	  A composite object will be returned.
    * @param		string		  content string
    * @param		string		  configuration array
    * @return	  boolean  false in error case, true if successfull
    */
    public function init(
        &$composite,
        &$content,
        ServerRequestInterface $request,
        ContentObjectRenderer $cObj,
        array $conf,
        $extensionKey,
        $uid,
        $prefixId
    ) {
        if (!ExtensionManagementUtility::isLoaded('div2007')) {
            $content = 'Error in Board Extension (' . $extensionKey . '): Extension div2007 has not been loaded.';
            return false;
        }

        $tt_board_uid = 0;
        $config = [];
        $pageArguments = $request->getAttribute('routing');
        $pageId = $pageArguments->getPageId();
        $composite = GeneralUtility::makeInstance(Composite::class);

        // *************************************
        // *** setting configuration values:
        // *************************************
        $composite->setConf($conf);
        $composite->setExtensionKey($extensionKey);
        $composite->setCObj($cObj);
        $composite->setPrefixId($prefixId);
        $composite->setRequest($request);
        $ttboardParams =
            $request->getParsedBody()[$prefixId] ?? $request->getQueryParams()[$prefixId] ?? null;

        if (
            isset($ttboardParams) &&
            is_array($ttboardParams) &&
            isset($ttboardParams['uid']) &&
            $ttboardParams['uid'] != ''
        ) {
            $tt_board_uid = intval($ttboardParams['uid']);
        }

        if ($uid) {
            $tt_board_uid = $uid;
        }

        $alternativeLayouts = !empty($conf['alternatingLayouts']) ? intval($conf['alternatingLayouts']) : 2;
        $composite->setAlternativeLayouts($alternativeLayouts);
        $pid_list = '';

        if (isset($conf['pid_list'])) {
            $pid_list =
                trim($cObj->stdWrap(
                        $conf['pid_list'],
                        $conf['pid_list.'] ?? ''
                    )
                );
        }
        $config['pid_list'] = $pid_list;
        $pid_list = ($pid_list ?: $pageId);

        // pid_list is the pid/list of pids from where to fetch the forum items.

        $composite->setPidList($pid_list);
        $composite->setPid($pageId);

        // page where to go usually
        $pid = ($conf['PIDforum'] ?: $pageId);

        $composite->setPidForum($pid);
        $allowCaching = !empty($conf['allowCaching']) ? 1 : 0;
        $composite->setAllowCaching($allowCaching);
        $languageObj = GeneralUtility::makeInstance(Localization::class);
        $languageObj->init(
            $extensionKey,
            $conf['_LOCAL_LANG.'] ?? '',
            $request
        );

        $languageObj->loadLocalLang(
            'EXT:' . $extensionKey . DIV2007_LANGUAGE_SUBPATH . 'locallang.xlf',
            false
        );
        $composite->setLanguageObj($languageObj);
        $markerObj = GeneralUtility::makeInstance(Marker::class);
        $markerObj->init($conf);
        $composite->setMarkerObj($markerObj);
        $modelObj = GeneralUtility::makeInstance(TtBoard::class);
        $modelObj->init();
        $composite->setModelObj($modelObj);
        $globalMarkerArray = $markerObj->getGlobalMarkers($cObj, $extensionKey);
        // template is read.
        $absoluteFileName = GeneralUtility::getFileAbsFileName($conf['templateFile']);
        $orig_templateCode = file_get_contents($absoluteFileName);
        $templateService = GeneralUtility::makeInstance(MarkerBasedTemplateService::class);
        // Substitute Global Marker Array
        $orig_templateCode =
            $templateService->substituteMarkerArray(
                $orig_templateCode,
                $globalMarkerArray
            );
        $composite->setOrigTemplateCode($orig_templateCode);

        // TypoLink.
        $typolink_conf = $conf['typolink.'] ?? [];
        $typolink_conf['parameter.']['current'] = 1;
        if (isset($conf['linkParams']) && is_array($conf['linkParams'])) {
            $additionalParams = $typolink_conf['additionalParams'];
            $linkParamArray = [];
            foreach ($conf['linkParams'] as $k => $v) {
                $linkParamArray[] = $k . '=' . $v;
            }
            $additionalParams = ($additionalParams != '' ? $additionalParams . '&' : '&') . implode('&', $linkParamArray);
            $typolink_conf['additionalParams'] = $additionalParams;
        }
        $typolink_conf['additionalParams'] = $cObj->stdWrap(
            $typolink_conf['additionalParams'] ?? '',
            $typolink_conf['additionalParams.'] ?? ''
        );
        unset($typolink_conf['additionalParams.']);
        $composite->setTypolinkConf($typolink_conf);

        // *************************************
        // *** doing the things...:
        // *************************************

        // If the current record should be displayed.
        $config['displayCurrentRecord'] = $conf['displayCurrentRecord'] ?? '';
        if ($config['displayCurrentRecord']) {
            $config['code'] = 'FORUM';
            $tt_board_uid = $cObj->data['uid'];
        }
        $composite->setConfig($config);
        $composite->setTtBoardUid($tt_board_uid);
    }
}
