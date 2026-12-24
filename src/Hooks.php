<?php

namespace GradesCom\GradesReviewsMediaWiki;

use MediaWiki\MediaWikiServices;

/**
 * Adds the <gradeswidget /> parser tag.
 *
 *   <gradeswidget />                                         the default widget from LocalSettings.php
 *   <gradeswidget type="carousel" key="YOUR_WIDGET_KEY" />   a widget from its layout and key
 *   <gradeswidget type="grid" key="YOUR_WIDGET_KEY" theme="dark" />
 *
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */
class Hooks
{
    /**
     * @param \Parser $parser
     */
    public static function onParserFirstCallInit($parser)
    {
        $parser->setHook('gradeswidget', [self::class, 'renderTag']);
        $parser->setHook('grades-widget', [self::class, 'renderTag']);

        return true;
    }

    /**
     * @param string|null $input Text between the tags (not used).
     * @param array<string, string> $args Tag attributes.
     * @param \Parser $parser
     * @param \PPFrame $frame
     *
     * @return string|array<int|string, string>
     */
    public static function renderTag($input, array $args, $parser, $frame)
    {
        $config = MediaWikiServices::getInstance()->getMainConfig();
        $html = self::html($args, [
            'type' => (string) $config->get('GradesReviewsWidgetType'),
            'key' => (string) $config->get('GradesReviewsWidgetKey'),
            'code' => (string) $config->get('GradesReviewsWidgetCode'),
        ]);

        if ($html === '') {
            return '';
        }

        // One loader per page, however many widgets it has.
        $parser->getOutput()->addHeadItem(WidgetCode::loaderTag(), 'grades-reviews-loader');

        return [$html, 'markerType' => 'nowiki'];
    }

    /**
     * The widget element for tag attributes and the configured default widget.
     *
     * @param array<string, mixed> $args Tag attributes.
     * @param array<string, string> $config The values of the three configuration settings.
     */
    public static function html(array $args, array $config): string
    {
        $defaults = trim($config['code'] ?? '') !== ''
            ? WidgetCode::parse($config['code'])
            : WidgetCode::fromParams(['type' => $config['type'] ?? '', 'key' => $config['key'] ?? '']);

        $params = [];

        foreach ($args as $name => $value) {
            if (\is_string($name) && is_scalar($value)) {
                $params[strtolower($name)] = (string) $value;
            }
        }

        if (!isset($params['type']) && !isset($params['layout']) && !isset($params['key'])) {
            return WidgetCode::render($defaults);
        }

        // A tag that gives only one of the two takes the other from the default widget.
        $type = $params['type'] ?? $params['layout'] ?? ($defaults['grades-widget'] ?? '');
        $key = $params['key'] ?? ($defaults['key'] ?? '');
        unset($params['type'], $params['layout'], $params['key']);

        return WidgetCode::render(WidgetCode::fromParams(['type' => $type, 'key' => $key] + $params));
    }
}
