<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Nettoie le HTML rédigé dans l'éditeur de cours afin d'autoriser une mise en
 * page riche (titres, gras, couleurs, surlignage, listes, code, tableaux,
 * images et liens) tout en bloquant tout risque XSS.
 */
class CourseHtmlSanitizer
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4',
        'p', 'div', 'br', 'hr',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'mark', 'span',
        'ul', 'ol', 'li',
        'blockquote',
        'pre', 'code',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'a', 'img', 'figure', 'figcaption',
    ];

    /** @var list<string> */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea'];

    public function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $previousState = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');

        $wrapped = '<!DOCTYPE html><html><body><div id="edc-root">'.$html.'</div></body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        $root = $dom->getElementById('edc-root');
        if ($root === null) {
            return null;
        }

        $this->sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        $trimmed = trim($output);

        return $trimmed === '' ? null : $trimmed;
    }

    private function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Conserver les enfants textuels en retirant la balise inconnue
                $this->sanitizeNode($child);
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
            $this->sanitizeNode($child);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $toRemove = [];
        foreach ($element->attributes as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);

            if (str_starts_with($name, 'on')) {
                $toRemove[] = $attr->name;

                continue;
            }

            if ($name === 'style') {
                $cleanStyle = $this->sanitizeStyle($value);
                if ($cleanStyle === '') {
                    $toRemove[] = $attr->name;
                } else {
                    $element->setAttribute('style', $cleanStyle);
                }

                continue;
            }

            if ($tag === 'a' && $name === 'href') {
                if (! preg_match('/^https?:\/\/.+/i', $value)) {
                    $toRemove[] = $attr->name;
                } else {
                    $element->setAttribute('rel', 'noopener noreferrer');
                    $element->setAttribute('target', '_blank');
                }

                continue;
            }

            if ($tag === 'a' && in_array($name, ['target', 'rel'], true)) {
                continue;
            }

            if ($tag === 'img' && $name === 'src') {
                if (! preg_match('/^(https?:\/\/|\/storage\/).+/i', $value)) {
                    $toRemove[] = $attr->name;
                }

                continue;
            }

            if ($tag === 'img' && $name === 'alt') {
                continue;
            }

            if (in_array($tag, ['td', 'th'], true) && in_array($name, ['colspan', 'rowspan'], true)) {
                if (! preg_match('/^[1-9][0-9]?$/', $value)) {
                    $toRemove[] = $attr->name;
                }

                continue;
            }

            $toRemove[] = $attr->name;
        }

        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }
    }

    private function sanitizeStyle(string $rawStyle): string
    {
        $allowed = [];
        foreach (explode(';', $rawStyle) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $declaration, 2));
            $prop = strtolower($prop);

            if (in_array($prop, ['color', 'background-color'], true)) {
                if (preg_match('/^(#[0-9a-fA-F]{3,6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|[a-zA-Z]{3,20})$/', $val)) {
                    $allowed[] = "{$prop}: {$val}";
                }
            } elseif ($prop === 'text-align') {
                if (in_array(strtolower($val), ['left', 'center', 'right', 'justify'], true)) {
                    $allowed[] = 'text-align: '.strtolower($val);
                }
            }
        }

        return implode('; ', $allowed);
    }
}

