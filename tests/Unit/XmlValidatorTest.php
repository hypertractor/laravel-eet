<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Pomocnik\Eet\DTOs\EetRequest;
use Pomocnik\Eet\EetClientServiceProvider;
use Pomocnik\Eet\Exceptions\XmlValidationException;
use Pomocnik\Eet\Xml\XmlBuilder;
use Pomocnik\Eet\Xml\XmlValidator;

class XmlValidatorTest extends TestCase
{
    private XmlValidator $validator;

    private XmlBuilder $builder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new XmlValidator;
        $this->builder = new XmlBuilder;
    }

    protected function getPackageProviders($app): array
    {
        return [EetClientServiceProvider::class];
    }

    public function test_validate_trzba_valid_xml(): void
    {
        $request = $this->makeTestRequest();
        $xml = $this->builder->buildTrzbaXml($request);

        $this->assertTrue($this->validator->validateTrzba($xml));
    }

    public function test_validate_trzba_invalid_xml_throws(): void
    {
        $this->expectException(XmlValidationException::class);
        $this->expectExceptionMessage('cannot parse document');

        $this->validator->validateTrzba('not valid xml at all');
    }

    public function test_validate_trzba_well_formed_xml_not_matching_xsd_throws(): void
    {
        $this->expectException(XmlValidationException::class);
        $this->expectExceptionMessage('XSD validation failed');

        $this->validator->validateTrzba('<v4:Trzba xmlns:v4="http://fs.gov.cz/eet/schema/v4"/>');
    }

    public function test_validate_odpoved_valid_xml(): void
    {
        $xml = <<<'XML'
        <v4:Odpoved xmlns:v4="http://fs.gov.cz/eet/schema/v4">
            <v4:Hlavicka uuid_zpravy="03965780-6457-4842-bd80-5f9195c0b8c8" dat_prij="2026-07-01T09:02:20Z"/>
            <v4:Potvrzeni pok="b3a616d6-4f46-464f-b3d2-08e67e3be44e-01"/>
        </v4:Odpoved>
        XML;

        $this->assertTrue($this->validator->validateOdpoved($xml));
    }

    public function test_validate_odpoved_invalid_xml_throws(): void
    {
        $this->expectException(XmlValidationException::class);
        $this->expectExceptionMessage('cannot parse document');

        $this->validator->validateOdpoved('not valid xml at all');
    }

    public function test_validate_trzba_throws_when_xsd_is_missing(): void
    {
        config(['eet.xsd_path' => '/nonexistent/path.xsd']);

        $this->expectException(XmlValidationException::class);
        $this->expectExceptionMessage('XSD schema not found');

        $this->validator->validateTrzba('<any>xml</any>');
    }

    public function test_validate_odpoved_throws_when_xsd_is_missing(): void
    {
        config(['eet.xsd_path' => '/nonexistent/path.xsd']);

        $this->expectException(XmlValidationException::class);
        $this->expectExceptionMessage('XSD schema not found');

        $this->validator->validateOdpoved('<any>xml</any>');
    }

    public function test_validation_can_be_disabled_explicitly(): void
    {
        config([
            'eet.validate_xml' => false,
            'eet.xsd_path' => '/nonexistent/path.xsd',
        ]);

        $this->assertTrue($this->validator->validateTrzba('<any>xml</any>'));
        $this->assertTrue($this->validator->validateOdpoved('<any>xml</any>'));
    }

    private function makeTestRequest(): EetRequest
    {
        return new EetRequest(
            eicPopl: 'CZ00000019',
            idJednotky: '303',
            idPokl: '/5604/MA65',
            poradCis: '00/2224/SO57',
            datTrzby: '2026-07-01T09:02:18Z',
            celkTrzba: '188580.00',
        );
    }
}
