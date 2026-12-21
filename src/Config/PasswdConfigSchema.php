<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @category  Horde
 * @copyright 2026 The Horde Project
 * @license   http://www.horde.org/licenses/gpl GPL
 * @package   Passwd
 */

namespace Horde\Passwd\Config;

use Horde\Core\Config\Metadata\FieldType;
use Horde\Core\Config\Metadata\PropertyMetadata;
use Horde\Core\Config\Schema\ConfigSchema;
use Horde\Core\Config\Schema\ConfigSection;

/**
 * Configuration schema of Passwd, the object counterpart of config/conf.xml.
 *
 * Sections, field names and defaults follow conf.xml, so that the default
 * configuration is the one the legacy generator writes.
 *
 * The password backends are not part of this schema. They are defined in
 * config/backends.php and backends.local.php, which Passwd loads through
 * Horde_Registry::loadConfigFile() and which conf.xml does not describe.
 */
final class PasswdConfigSchema extends ConfigSchema
{
    public function __construct()
    {
        parent::__construct(
            'passwd',
            'Passwd password changing application configuration',
            [
                new ConfigSection('backend', 'Backend Settings', [
                    new PropertyMetadata(
                        name: 'backend_list',
                        type: FieldType::ENUM,
                        description: 'Should we display a list of backends (defined in config/backends.php) for users to choose from?',
                        required: true,
                        default: 'hidden',
                        options: [
                            'shown' => 'Shown',
                            'hidden' => 'Hidden',
                        ],
                    ),
                ]),
                new ConfigSection('user', 'User settings', [
                    new PropertyMetadata(
                        name: 'change',
                        type: FieldType::BOOLEAN,
                        description: 'Should we allow the user to specify the username?',
                        required: false,
                        default: true,
                    ),
                    new PropertyMetadata(
                        name: 'refused',
                        type: FieldType::STRING_LIST,
                        description: 'Usernames for which we will refuse to change passwords',
                        required: false,
                        default: [
                            'root',
                            'bin',
                            'daemon',
                            'adm',
                            'lp',
                            'shutdown',
                            'halt',
                            'uucp',
                            'ftp',
                            'anonymous',
                            'nobody',
                            'httpd',
                            'operator',
                            'guest',
                            'diginext',
                            'bind',
                            'cyrus',
                            'courier',
                            'games',
                            'kmem',
                            'mailnull',
                            'man',
                            'mysql',
                            'news',
                            'postfix',
                            'sshd',
                            'tty',
                            'www',
                        ],
                    ),
                ]),
                new ConfigSection('password', 'Password settings', [
                    new PropertyMetadata(
                        name: 'strengthtests',
                        type: FieldType::BOOLEAN,
                        description: 'Should strength tests be done on the new password?',
                        required: false,
                        default: true,
                    ),
                ]),
            ]
        );
    }
}
