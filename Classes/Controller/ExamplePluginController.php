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


/**
 * Creates a forum/board in tree style
 *
 * @author	Kasper Skårhøj <kasperYYYY@typo3.com>
 * @author	Franz Holzinger <franz@ttproducts.de>
 */

use Psr\Http\Message\ServerRequestInterface;

use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

use JambageCom\Div2007\Utility\ConfigUtility;


class ExamplePluginController
{
    protected ?ContentObjectRenderer $cObj = null;

    /**
     * @var string
     */
    public $prefixId = 'exfunc';

    /**
     * This is the incoming array by name $this->prefixId merged between POST and GET, POST taking precedence.
     * Eg. if the class name is 'tx_myext'
     * then the content of this array will be whatever comes into &tx_myext[...]=...
     *
     * @var array
     */
    public $piVars = [
        'pointer' => '',
        // Used as a pointer for lists
        'mode' => '',
        // List mode
        'sword' => '',
        // Search word
        'sort' => '',
    ];

    /**
     * Should normally be set in the main function with the TypoScript content passed to the method.
     *
     * $conf['LOCAL_LANG'][_key_] is reserved for Local Language overrides.
     * $conf['CODE.']['10.']['userFunc'] reserved for setting up the USER / USER_INT object. See TSref where CODE is the code of the plugin
     *
     * @var array
     */
    public $conf = [];
    public $extensionKey = 'example_userfunc';

    /**
     * This setter is called when the plugin is called from UserContentObject (USER)
     * via ContentObjectRenderer->callUserFunction().
     */
    public function setContentObjectRenderer(ContentObjectRenderer $cObj): void
    {
        $this->cObj = $cObj;
    }

    /**
     * Returns the global arrays $_GET and $_POST merged with $_POST taking precedence.
     *
     * @param string $parameter Key (variable name) from GET or POST vars
     * @return array Returns the GET vars merged recursively onto the POST vars.
     */
    private static function getRequestPostOverGetParameterWithPrefix(
        $parameter,
        ServerRequestInterface $request,
    )
    {
        $postParameter = $request->getParsedBody()[$parameter] ?? [];
        $postParameter = is_array($postParameter) ? $postParameter : [];
        $getParameter = $request->getQueryParams()[$parameter] ?? [];
        $getParameter = is_array($getParameter) ? $getParameter : [];
        $mergedParameters = $getParameter;
        ArrayUtility::mergeRecursiveWithOverrule($mergedParameters, $postParameter);
        return $mergedParameters;
    }

    /**
    * Main board function. Call this from TypoScript
    */
    #[AsAllowedCallable]
    public function main(
        string $content,
        array $conf,
        ServerRequestInterface $request,
    ) : string {
        $this->conf = $conf;
        // Setting piVars:
        if ($this->prefixId) {
            $this->piVars =
                self::getRequestPostOverGetParameterWithPrefix(
                    $this->prefixId,
                    $request
                );
        }
        $codeArray = $this->getCodeArray($conf);
        $allowCaching = !empty($conf['allowCaching']) ? 1 : 0;
        foreach ($codeArray as $k => $theCode) {
            $theCode = (string) strtoupper(trim($theCode));

            if (
                !isset($conf['userFunc.']) ||
                !isset($conf['userFunc.'][$theCode])
            ) {
                continue;
            }
            $setupCode = $conf['userFunc.'][$theCode];
            $setup = $conf['userFunc.'][$theCode . '.'];
            $newConf = $conf;

            ArrayUtility::mergeRecursiveWithOverrule(
                $newConf,
                $setup['10.']
            );
            unset($newConf['userFunc.']);
            $contentObjectType = $setup['10'];

            if (
                !$allowCaching &&
                !strpos($contentObjectType, '_INT')
            ) {
                $contentObjectType .= '_INT';
            }

            $newSetup = [];
            $newSetup['10'] = $contentObjectType;
            $newSetup['10.'] = $newConf;
            $content .=
                $this->cObj->cObjGetSingle(
                    $setupCode,
                    $newSetup
                );
        }

        $content .= 'HALLO von der Example UserFunc';
        return $content;
    }

    #[AsAllowedCallable]
    public function init(
        string &$content,
        array $conf,
        ServerRequestInterface $request,
    ) : Composite {
        $initialization = GeneralUtility::makeInstance(
            InitializationController::class
        );
        $composite = null;
        $initialization->init(
            $composite,
            $content,
            $request,
            $this->cObj,
            $conf,
            $this->extensionKey,
            $this->piVars['uid'] ?? '',
            $this->prefixId
        );

        return $composite;
    }

    #[AsAllowedCallable]
    public function processCode(
        $theCode,
        &$content,
        ServerRequestInterface $request,
    ): void {
        $action = GeneralUtility::makeInstance(
            ActionController::class
        );

        $action->processCode(
            $this->cObj,
            $theCode,
            $content,
            $request
        );
    }

    #[AsAllowedCallable]
    public function getCodeArray($conf)
    {
        $config = [];
        $codeArray = [];

        if (isset($this->cObj->data['pi_flexform'])) {
            $this->cObj->data['pi_flexform'] =
                GeneralUtility::xml2array($this->cObj->data['pi_flexform']);

            $config['code'] = ConfigUtility::getSetupOrFFvalue(
                $this->cObj,
                $conf['code'] ?? '',
                $conf['code.'] ?? '',
                $conf['defaultCode'] ?? '',
                $this->cObj->data['pi_flexform'],
                'display_mode',
                true
            );

            $codeArray = GeneralUtility::trimExplode(
                ',',
                $config['code'],
                true
            );
        }

        if (!count($codeArray)) {
            $codeArray = [''];
        }
        return ($codeArray);
    }

    #[AsAllowedCallable]
    public function help(
        string $content,
        array $conf,
        ServerRequestInterface $request,
    ) : string {
        $this->processCode('HELP', $content, $request);
        return $content;
    }

}
