<?php

declare(strict_types=1);

namespace App\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlPurifier
{
    /**
     * @var array<int, string>
     */
    private array $allowedTags;

    /**
     * @var array<int, string>
     */
    private array $allowedAttributes;

    /**
     * @param array<int, string> $allowedTags
     * @param array<int, string> $allowedAttributes
     */
    public function __construct(array $allowedTags = [], array $allowedAttributes = [])
    {
        $this->allowedTags = array_values(array_unique(array_map('strtolower', $allowedTags)));
        $this->allowedAttributes = array_values(array_unique(array_map('strtolower', $allowedAttributes)));
    }

    public function sanitize(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $clean = strip_tags($value, $this->buildAllowedTagString());

        $document = new DOMDocument();
        $document->preserveWhiteSpace = true;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<div>' . $clean . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;
        if (!$root instanceof DOMElement) {
            return '';
        }

        $this->purifyNode($root);

        $sanitized = '';
        foreach ($root->childNodes as $child) {
            $sanitized .= $document->saveHTML($child);
        }

        return $sanitized;
    }

    private function buildAllowedTagString(): string
    {
        if ($this->allowedTags === []) {
            return '';
        }

        return '<' . implode('><', $this->allowedTags) . '>';
    }

    private function purifyNode(DOMNode $node): void
    {
        if ($node instanceof DOMElement) {
            $tag = strtolower($node->tagName);
            if ($this->allowedTags !== [] && !in_array($tag, $this->allowedTags, true)) {
                $this->unwrapNode($node);

                return;
            }

            $this->removeUnsafeAttributes($node);
        }

        if (!$node->hasChildNodes()) {
            return;
        }

        /** @var DOMNode $child */
        foreach (iterator_to_array($node->childNodes) as $child) {
            $this->purifyNode($child);
        }
    }

    private function removeUnsafeAttributes(DOMElement $element): void
    {
        if (!$element->hasAttributes()) {
            return;
        }

        for ($index = $element->attributes->length - 1; $index >= 0; $index--) {
            $attribute = $element->attributes->item($index);
            if ($attribute === null) {
                continue;
            }

            $name = strtolower($attribute->name);
            $value = trim($attribute->value);

            if (strncmp($name, 'on', 2) === 0) {
                $element->removeAttributeNode($attribute);
                continue;
            }

            if ($this->allowedAttributes !== [] && !in_array($name, $this->allowedAttributes, true)) {
                $element->removeAttributeNode($attribute);
                continue;
            }

            if (in_array($name, ['href', 'src'], true) && $this->isDangerousUrl($value)) {
                $element->removeAttributeNode($attribute);
                continue;
            }

            if ($name === 'style') {
                $element->removeAttributeNode($attribute);
            }
        }
    }

    private function isDangerousUrl(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $lower = strtolower($value);

        return preg_match('/^\s*(javascript|data|vbscript):/i', $lower) === 1;
    }

    private function unwrapNode(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if (!$parent instanceof DOMNode) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
