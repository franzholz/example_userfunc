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

use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Resource\FilePathSanitizer;

use JambageCom\Div2007\Utility\ViewUtility;


class ActionController implements SingletonInterface
{
    /**
    * Returns a message, formatted
    */
    public static function outMessage($string, $content = '')
    {
        $msg = '
        <hr>
        <h3>' . $string . '</h3>
        ' . $content . '
        <hr>
        ';

        return $msg;
    }

    public function processCode(
        ContentObjectRenderer $cObj,
        $theCode,
        &$content,
        ServerRequestInterface $request,
    ): bool {
        switch($theCode) {
            case 'HELP':
                $newContent = ' HILFE ';
                break;
            default:
                $newContent = 'error';
                break;
        }	// Switch

        $content .= $newContent;
        return true;
    }
}
