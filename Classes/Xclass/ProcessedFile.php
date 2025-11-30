<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Xclass;

use TYPO3\CMS\Core\Resource\ProcessedFile as CoreProcessedFile;

class ProcessedFile extends CoreProcessedFile
{
    public function getForLocalProcessing($writable = false): string
    {
        if ($this->hasProperty('local_temp_file') &&
            $this->getProperty('local_temp_file') &&
            file_exists($this->getProperty('local_temp_file'))) {
            return $this->getProperty('local_temp_file');
        }

        if ($this->hasProperty('processing_url') && $this->getProperty('processing_url')) {
            try {
                $url = $this->getProperty('processing_url');
                $tempDir = \TYPO3\CMS\Core\Core\Environment::getVarPath() . '/transient/';
                if (!is_dir($tempDir)) {
                    \TYPO3\CMS\Core\Utility\GeneralUtility::mkdir_deep($tempDir);
                }

                $tempFile = $tempDir . 'canto_' . md5($url) . '.' . $this->getExtension();

                if (!file_exists($tempFile)) {
                    $content = \TYPO3\CMS\Core\Utility\GeneralUtility::getUrl($url);
                    if ($content !== false) {
                        \TYPO3\CMS\Core\Utility\GeneralUtility::writeFile($tempFile, $content);

                        $this->updateProperties(['local_temp_file' => $tempFile]);
                    }
                }

                if (file_exists($tempFile)) {
                    return $tempFile;
                }
            } catch (\Exception $e) {
            }
        }

        return parent::getForLocalProcessing($writable);
    }
}
