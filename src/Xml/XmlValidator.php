<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Xml;

use DOMDocument;
use LibXMLError;
use Pomocnik\Eet\Exceptions\XmlValidationException;

class XmlValidator
{
    private const XSD_PATH = __DIR__.'/../../resources/schema/EETXMLSchema.xsd';

    public function validateTrzba(string $xml): bool
    {
        return $this->validate($xml, 'Invalid request XML');
    }

    public function validateOdpoved(string $xml): bool
    {
        return $this->validate($xml, 'Invalid response XML');
    }

    private function validate(string $xml, string $errorMessage): bool
    {
        if (! (bool) config('eet.validate_xml', true)) {
            return true;
        }

        $xsdPath = (string) config('eet.xsd_path', self::XSD_PATH);

        if (! is_file($xsdPath)) {
            throw new XmlValidationException("XSD schema not found: {$xsdPath}");
        }

        $document = new DOMDocument;
        $previousErrorHandling = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            if (! $document->loadXML($xml)) {
                throw new XmlValidationException(
                    "{$errorMessage}: cannot parse document (".$this->libxmlErrors().')',
                );
            }

            if (! $document->schemaValidate($xsdPath)) {
                throw new XmlValidationException(
                    "{$errorMessage}: XSD validation failed (".$this->libxmlErrors().')',
                );
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorHandling);
        }

        return true;
    }

    private function libxmlErrors(): string
    {
        $messages = array_map(
            static fn (LibXMLError $error): string => trim($error->message).' on line '.$error->line,
            libxml_get_errors(),
        );

        return implode('; ', array_filter($messages)) ?: 'unknown error';
    }
}
