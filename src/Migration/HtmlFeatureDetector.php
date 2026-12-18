<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Migration;

/**
 * Lists what a stored text editor value needs from a Sulu 3.1 text editor config.
 *
 * In Sulu 3.1, CKEditor drops any markup whose key is not enabled as soon as the field is
 * edited and saved: this tells which keys keep the current content intact.
 */
final class HtmlFeatureDetector
{
    /**
     * Elements that map to one key, whatever their position.
     */
    private const ELEMENT_KEYS = [
        'h1' => 'h1',
        'h2' => 'h2',
        'h3' => 'h3',
        'h4' => 'h4',
        'h5' => 'h5',
        'h6' => 'h6',
        'strong' => 'strong',
        'b' => 'strong',
        'i' => 'i',
        'em' => 'i',
        'u' => 'u',
        's' => 's',
        'del' => 's',
        'strike' => 's',
        'sub' => 'sub',
        'sup' => 'sup',
        'ul' => 'ul',
        'ol' => 'ol',
        'a' => 'a',
        'sulu-link' => 'a',
        'table' => 'table',
        'blockquote' => 'blockquote',
        'hr' => 'hr',
        'pre' => 'pre',
    ];

    /**
     * Elements every config keeps: paragraphs, line breaks and the inner parts of lists and tables.
     */
    private const STRUCTURAL_ELEMENTS = ['p', 'br', 'li', 'figure', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'span', 'code'];

    /**
     * Attributes that belong to the element's own key.
     */
    private const OWN_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel', 'title'],
        'sulu-link' => ['href', 'provider', 'target', 'title', 'rel', 'anchor', 'query'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
        'li' => ['data-list-item-id'],
    ];

    private const FONT_SIZE_CLASSES = ['text-tiny', 'text-small', 'text-big', 'text-huge'];

    private const SPAN_STYLE_KEYS = [
        'font-size' => 'font-size',
        'color' => 'font-color',
        'background-color' => 'font-background-color',
        'font-family' => 'font-family',
    ];

    private const ALIGNMENT_STYLE = 'text-align';

    /**
     * @return array{tags: list<string>, attributes: list<string>, unknown: list<string>}
     */
    public function detect(string $html): array
    {
        /** @var array{tags: array<string, true>, attributes: array<string, true>, unknown: array<string, true>} $found */
        $found = ['tags' => [], 'attributes' => [], 'unknown' => []];

        if ('' !== \trim($html)) {
            foreach ($this->parse($html) as $element) {
                $this->inspect($element, $found);
            }
        }

        return [
            'tags' => $this->sortedKeys($found['tags']),
            'attributes' => $this->sortedKeys($found['attributes']),
            'unknown' => $this->sortedKeys($found['unknown']),
        ];
    }

    /**
     * @param array<string, true> $set
     *
     * @return list<string>
     */
    private function sortedKeys(array $set): array
    {
        $keys = \array_map(\strval(...), \array_keys($set));
        \sort($keys);

        return $keys;
    }

    /**
     * @return iterable<\DOMElement>
     */
    private function parse(string $html): iterable
    {
        $document = new \DOMDocument();
        $previous = \libxml_use_internal_errors(true);
        try {
            // The XML declaration makes libxml read the value as UTF-8 instead of ISO-8859-1.
            $document->loadHTML('<?xml encoding="UTF-8"?><body>'.$html.'</body>', \LIBXML_NONET);
        } finally {
            \libxml_clear_errors();
            \libxml_use_internal_errors($previous);
        }

        $body = $document->getElementsByTagName('body')->item(0);
        if (null === $body) {
            return [];
        }

        return $body->getElementsByTagName('*');
    }

    /**
     * @param array{tags: array<string, true>, attributes: array<string, true>, unknown: array<string, true>} $found
     */
    private function inspect(\DOMElement $element, array &$found): void
    {
        $name = \strtolower($element->tagName);

        if ('code' === $name && 'pre' === \strtolower((string) $element->parentNode?->nodeName)) {
            // A code block is "pre"; its "code" child and language class come with it.
            return;
        }

        if ('code' === $name) {
            $found['tags']['code'] = true;
        } elseif (isset(self::ELEMENT_KEYS[$name])) {
            $found['tags'][self::ELEMENT_KEYS[$name]] = true;
        } elseif (!\in_array($name, self::STRUCTURAL_ELEMENTS, true)) {
            $found['unknown']['<'.$name.'>'] = true;

            return;
        }

        foreach ($element->attributes ?? [] as $attribute) {
            if ($attribute instanceof \DOMAttr) {
                $this->inspectAttribute($name, $attribute->nodeName, $attribute->value, $found);
            }
        }
    }

    /**
     * @param array{tags: array<string, true>, attributes: array<string, true>, unknown: array<string, true>} $found
     */
    private function inspectAttribute(string $element, string $attribute, string $value, array &$found): void
    {
        $attribute = \strtolower($attribute);

        if (\in_array($attribute, self::OWN_ATTRIBUTES[$element] ?? [], true)) {
            return;
        }

        if ('lang' === $attribute) {
            $found['attributes']['lang'] = true;

            return;
        }

        if ('dir' === $attribute) {
            // Written together with "lang" by the text part language feature.
            return;
        }

        if ('figure' === $element && 'class' === $attribute && 'table' === \trim($value)) {
            return;
        }

        if ('span' === $element && 'class' === $attribute) {
            foreach (\preg_split('/\s+/', \trim($value)) ?: [] as $class) {
                if (\in_array($class, self::FONT_SIZE_CLASSES, true)) {
                    $found['tags']['font-size'] = true;
                } elseif ('' !== $class) {
                    $found['unknown']['<span class="'.$class.'">'] = true;
                }
            }

            return;
        }

        if ('style' === $attribute) {
            foreach ($this->styleProperties($value) as $property) {
                if ('span' === $element && isset(self::SPAN_STYLE_KEYS[$property])) {
                    $found['tags'][self::SPAN_STYLE_KEYS[$property]] = true;
                } elseif ('span' !== $element && self::ALIGNMENT_STYLE === $property) {
                    $found['attributes']['style'] = true;
                } else {
                    $found['unknown']['<'.$element.' style="'.$property.'">'] = true;
                }
            }

            return;
        }

        $found['unknown']['<'.$element.' '.$attribute.'>'] = true;
    }

    /**
     * @return list<string>
     */
    private function styleProperties(string $style): array
    {
        $properties = [];
        foreach (\explode(';', $style) as $declaration) {
            $property = \strtolower(\trim(\explode(':', $declaration, 2)[0]));
            if ('' !== $property) {
                $properties[] = $property;
            }
        }

        return $properties;
    }
}
