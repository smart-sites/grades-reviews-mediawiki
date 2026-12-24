<?php

/**
 * Plain PHP checks of the tag output, with stand-ins for the MediaWiki parser: php tests/HooksTest.php
 */

namespace MediaWiki {
    /** Stand-in for the MediaWiki service container: only the main config is used. */
    class MediaWikiServices
    {
        /** @var array<string, string> */
        public static $settings = [];

        public static function getInstance()
        {
            return new self();
        }

        public function getMainConfig()
        {
            return new class {
                public function get($name)
                {
                    return MediaWikiServices::$settings[$name] ?? '';
                }
            };
        }
    }
}

namespace {
    require __DIR__ . '/../src/WidgetCode.php';
    require __DIR__ . '/../src/Hooks.php';

    use GradesCom\GradesReviewsMediaWiki\Hooks;
    use MediaWiki\MediaWikiServices;

    /** Stand-in for Parser and ParserOutput: records tag hooks and head items. */
    class GradesTestParser
    {
        public $hooks = [];
        public $headItems = [];

        public function setHook($tag, $callback)
        {
            $this->hooks[$tag] = $callback;
        }

        public function getOutput()
        {
            return $this;
        }

        public function addHeadItem($item, $tag = false)
        {
            $this->headItems[$tag] = $item;
        }
    }

    $failures = 0;
    $check = static function (string $name, bool $ok) use (&$failures): void {
        echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
        $failures += $ok ? 0 : 1;
    };
    $loader = '<script src="https://app.grades.com/embed/widget.js" defer></script>';

    $manifest = json_decode(file_get_contents(__DIR__ . '/../extension.json'), true);
    $check('extension.json is valid', \is_array($manifest) && $manifest['manifest_version'] === 2 && $manifest['type'] === 'parserhook');
    $check('hook handler exists', \is_callable($manifest['Hooks']['ParserFirstCallInit']));
    $messages = json_decode(file_get_contents(__DIR__ . '/../i18n/en.json'), true);
    $check('description message exists', isset($messages[$manifest['descriptionmsg']]));

    $parser = new GradesTestParser();
    Hooks::onParserFirstCallInit($parser);
    $check('tag is registered', isset($parser->hooks['gradeswidget']) && \is_callable($parser->hooks['gradeswidget']));

    $check('nothing printed without settings', Hooks::renderTag(null, [], $parser, null) === '' && $parser->headItems === []);

    $out = Hooks::renderTag(null, ['type' => 'carousel', 'key' => 'abc', 'theme' => 'dark'], $parser, null);
    $check('tag with layout and key', $out === ['<div class="grades-widget" data-grades-widget="carousel" data-key="abc" data-theme="dark"></div>', 'markerType' => 'nowiki']);
    $check('loader is a head item, once', $parser->headItems === ['grades-reviews-loader' => $loader]);

    MediaWikiServices::$settings = ['GradesReviewsWidgetType' => 'grid', 'GradesReviewsWidgetKey' => 'demo'];
    $check('default widget from type and key', Hooks::renderTag(null, [], $parser, null)[0] === '<div class="grades-widget" data-grades-widget="grid" data-key="demo"></div>');
    $check('type alone uses the configured key', Hooks::renderTag(null, ['type' => 'pill'], $parser, null)[0] === '<span class="grades-widget" data-grades-widget="pill" data-key="demo"></span>');

    MediaWikiServices::$settings = ['GradesReviewsWidgetCode' => '<div data-grades-widget="list" data-key="k" onclick="x()"></div><script src="https://example.com/evil.js"></script>'];
    $check('default widget from code drops scripts', Hooks::renderTag(null, [], $parser, null)[0] === '<div class="grades-widget" data-grades-widget="list" data-key="k"></div>');
    $check('hostile values are escaped', strpos(Hooks::renderTag(null, ['type' => 'list', 'key' => 'k', 'label' => '"><script>alert(1)</script>'], $parser, null)[0], '<script>alert') === false);
    $check('bad key prints nothing', Hooks::renderTag(null, ['type' => 'list', 'key' => 'a b'], $parser, null) === '');

    echo $failures ? "$failures failed" . PHP_EOL : 'All passed' . PHP_EOL;
    exit($failures ? 1 : 0);
}
