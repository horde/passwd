<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @category   Horde
 * @copyright  2026 The Horde Project
 * @license    http://www.horde.org/licenses/gpl GPL
 * @package    Passwd
 * @subpackage UnitTests
 */

namespace Horde\Passwd\Test\Unit\Config;

use DOMDocument;
use DOMElement;
use DOMText;
use Horde\Core\Config\Metadata\FieldType;
use Horde\Core\Config\Metadata\PropertyMetadata;
use Horde\Core\Config\Schema\ConfigSchema;
use Horde\Passwd\Config\PasswdConfigSchema;
use PHPUnit\Framework\TestCase;

/**
 * The configuration schema has to describe the same settings as
 * config/conf.xml, which stays the source of the legacy generator.
 *
 * @covers \Horde\Passwd\Config\PasswdConfigSchema
 */
class PasswdConfigSchemaTest extends TestCase
{
    private const TYPES = [
        'configboolean' => FieldType::BOOLEAN,
        'configenum' => FieldType::ENUM,
        'configlist' => FieldType::STRING_LIST,
    ];

    private PasswdConfigSchema $schema;

    protected function setUp(): void
    {
        $this->schema = new PasswdConfigSchema();
    }

    public function testSchemaHasTheNameTheActivatorLooksFor(): void
    {
        // Horde\Core\Config\SchemaConfigActivator resolves
        // Horde\<App>\Config\<App>ConfigSchema.
        $this->assertSame('Horde\Passwd\Config\PasswdConfigSchema', PasswdConfigSchema::class);
        $this->assertInstanceOf(ConfigSchema::class, $this->schema);
        $this->assertSame('passwd', $this->schema->name);
    }

    public function testDefaultConfigIsWhatTheLegacyGeneratorWrites(): void
    {
        $defaults = $this->schema->getDefaultConfig();

        $this->assertEquals(
            [
                'backend' => ['backend_list' => 'hidden'],
                'user' => [
                    'change' => true,
                    'refused' => explode(
                        ',',
                        'root,bin,daemon,adm,lp,shutdown,halt,uucp,ftp,anonymous,nobody,httpd,operator,guest,'
                        . 'diginext,bind,cyrus,courier,games,kmem,mailnull,man,mysql,news,postfix,sshd,tty,www'
                    ),
                ],
                'password' => ['strengthtests' => true],
            ],
            $defaults
        );
        $this->assertSame([], $this->schema->validate($defaults)->getErrors());
    }

    public function testEverySettingOfConfXmlHasAMatchingField(): void
    {
        $settings = $this->confXmlSettings();
        $this->assertNotEmpty($settings);

        foreach ($settings as $path => $setting) {
            $field = $this->field($path);
            $this->assertNotNull($field, "conf.xml setting {$path} is missing from the schema");
            $this->assertSame(self::TYPES[$setting['tag']], $field->type, "type of {$path}");
            $this->assertSame($setting['required'], $field->required, "required flag of {$path}");
            $this->assertSame($setting['default'], $field->default, "default of {$path}");
            if ($setting['options'] !== null) {
                $this->assertSame($setting['options'], array_keys($field->options), "options of {$path}");
            }
        }
        $this->assertSame(
            array_keys($settings),
            $this->schemaPaths(),
            'the schema describes settings that conf.xml does not have'
        );
    }

    public function testBackendListAcceptsOnlyTheValuesOfConfXml(): void
    {
        $this->assertTrue($this->schema->validate(['backend' => ['backend_list' => 'shown']])->isValid());
        $this->assertFalse($this->schema->validate(['backend' => ['backend_list' => 'sometimes']])->isValid());
    }

    public function testSwitchesHaveToBeBoolean(): void
    {
        $this->assertTrue($this->schema->validate(['user' => ['change' => false]])->isValid());
        $this->assertFalse($this->schema->validate(['user' => ['change' => 'maybe']])->isValid());
        $this->assertFalse($this->schema->validate(['password' => ['strengthtests' => 'maybe']])->isValid());
    }

    public function testBackendsAreNotPartOfTheSchema(): void
    {
        // config/backends.php is loaded by Passwd_Factory_Driver and is not
        // described by conf.xml.
        $this->assertNull($this->schema->getSection('backends'));
        $this->assertArrayNotHasKey('backends', $this->schema->getDefaultConfig());
    }

    /**
     * Resolves a dotted path, descending into object fields.
     */
    private function field(string $path): ?PropertyMetadata
    {
        $parts = explode('.', $path);
        $section = $this->schema->getSection(array_shift($parts));
        $fields = $section === null ? [] : $section->getFields();
        $found = null;
        foreach ($parts as $part) {
            $found = null;
            foreach ($fields as $candidate) {
                if ($candidate->name === $part) {
                    $found = $candidate;
                    break;
                }
            }
            if ($found === null) {
                return null;
            }
            $fields = $found->objectFields;
        }
        return $found;
    }

    /**
     * @return list<string>
     */
    private function schemaPaths(): array
    {
        $paths = [];
        $collect = function (array $fields, string $prefix) use (&$collect, &$paths): void {
            foreach ($fields as $field) {
                if ($field->type === FieldType::OBJECT) {
                    $collect($field->objectFields, $prefix . $field->name . '.');
                } else {
                    $paths[] = $prefix . $field->name;
                }
            }
        };
        foreach ($this->schema->getSections() as $section) {
            $collect($section->getFields(), $section->name . '.');
        }
        return $paths;
    }

    /**
     * Reads the settings of config/conf.xml.
     *
     * @return array<string, array{tag: string, required: bool, default: mixed, options: ?list<string>}>
     */
    private function confXmlSettings(): array
    {
        $document = new DOMDocument();
        $this->assertTrue($document->load(dirname(__DIR__, 3) . '/config/conf.xml'));

        $settings = [];
        $walk = function (DOMElement $parent, array $path) use (&$walk, &$settings): void {
            foreach ($parent->childNodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                $name = implode('.', [...$path, $node->getAttribute('name')]);
                $text = '';
                foreach ($node->childNodes as $child) {
                    if ($child instanceof DOMText) {
                        $text .= $child->nodeValue;
                    }
                }
                $text = trim($text);
                $setting = [
                    'tag' => $node->tagName,
                    'required' => $node->getAttribute('required') !== 'false',
                    'default' => $text,
                    'options' => null,
                ];
                switch ($node->tagName) {
                    case 'configheader':
                    case 'configdescription':
                        break;
                    case 'configsection':
                        $walk($node, [...$path, $node->getAttribute('name')]);
                        break;
                    case 'case':
                        $walk($node, $path);
                        break;
                    case 'configenum':
                        $setting['options'] = [];
                        foreach ($node->getElementsByTagName('value') as $value) {
                            $setting['options'][] = trim($value->nodeValue);
                        }
                        $settings[$name] = $setting;
                        break;
                    case 'configlist':
                        $setting['default'] = array_map('trim', explode(',', $text));
                        $settings[$name] = $setting;
                        break;
                    case 'configboolean':
                        $setting['default'] = $text === 'true';
                        $settings[$name] = $setting;
                        break;
                    default:
                        $this->fail("conf.xml element <{$node->tagName}> is not covered by this test");
                }
            }
        };
        $walk($document->documentElement, []);

        return $settings;
    }
}
