<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

$cantoFilePermissions = [
    'canto_file_permission_read' => 'Canto Files: Read',
    'canto_file_permission_write' => 'Canto Files: Write',
    'canto_file_permission_add' => 'Canto Files: Add',
    'canto_file_permission_rename' => 'Canto Files: Rename',
    //'canto_file_permission_replace' => 'Canto Files: Replace', //@TODO append replace function to cantodriver
    //'canto_file_permission_move' => 'Canto Files: Move', //@TODO append move function to cantodriver
    //'canto_file_permission_copy' => 'Canto Files: Copy', //@TODO append copy function to cantodriver
    'canto_file_permission_delete' => 'Canto Files: Delete',
    'canto_file_permission_editmeta' => 'Canto Files: Edit Meta Data',
];

if (\TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Information\Typo3Version::class)->getMajorVersion() > 11) {
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
        'label' => 'Canto Files',
        'value' => '--div--',
    ];
} else {
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
        0 => 'Canto Files',
        1 => '--div--',
    ];
}

// Durchlauf der Rechte
foreach ($cantoFilePermissions as $permissionKey => $label) {
    // columns
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['columns'][$permissionKey] = [
        'label' => $label,
        'config' => [
            'type' => 'check',
            'default' => 0,
        ],
    ];

    // columnsOverrides
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['columnsOverrides'][$permissionKey] = [
        'label' => $label,
    ];
    if (\TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Information\Typo3Version::class)->getMajorVersion() > 11) {
        // items
        $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
            'label' => $label,
            'value' => $permissionKey,
            'icon' => 'mimetypes-other-other',
        ];
    } else {
        $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
            0 => $label,
            1 => $permissionKey,
            2 => 'mimetypes-other-other',
        ];
    }
}

//---------------------------------------------------------------------------------
// Folder
//---------------------------------------------------------------------------------

$cantoFolderPermissions = [
    'canto_folder_permission_read' => 'Canto Folder: Read',
    'canto_folder_permission_write' => 'Canto Folder: Write',
    'canto_folder_permission_add' => 'Canto Folder: Add',
    //'canto_folder_permission_rename' => 'Canto Folder: Rename', //@TODO Rename folder implement function
    //'canto_folder_permission_move' => 'Canto Folder: Move', //@TODO append move function to cantodriver
    //'canto_folder_permission_copy' => 'Canto Folder: Copy', //@TODO append copy function to cantodriver
    'canto_folder_permission_delete' => 'Canto Folder: Delete',
    'canto_folder_permission_recursive' => 'Canto Folder: Recursive Delete',
];
if (\TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Information\Typo3Version::class)->getMajorVersion() > 11) {
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
        'label' => 'Canto Folder',
        'value' => '--div--',
    ];
} else {
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
        0 => 'Canto Folder',
        1 => '--div--',
    ];
}

// Berechtigungen hinzufügen
foreach ($cantoFolderPermissions as $permissionKey => $label) {
    // columns
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['columns'][$permissionKey] = [
        'label' => $label,
        'config' => [
            'type' => 'check',
            'default' => 0,
        ],
    ];

    // columnsOverrides
    $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['columnsOverrides'][$permissionKey] = [
        'label' => $label,
    ];
    if (\TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Information\Typo3Version::class)->getMajorVersion() > 11) {
        // items
        $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
            'label' => $label,
            'value' => $permissionKey,
            'icon' => 'apps-filetree-folder-default',
        ];
    } else {
        $GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items'][] = [
            0 => $label,
            1 => $permissionKey,
            2 => 'apps-filetree-folder-default',
        ];
    }
}

$count = count($GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['items']);
$GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['maxitems'] = $count;
$GLOBALS['TCA']['be_groups']['columns']['file_permissions']['config']['sizes'] = $count;
