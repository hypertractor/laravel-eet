<?php

$certsDir = __DIR__.'/../certs';

return [

    /*
    |--------------------------------------------------------------------------
    | EET Endpoint URLs
    |--------------------------------------------------------------------------
    */

    'endpoint_playground' => env('EET_ENDPOINT_PLAYGROUND', 'https://pg.trzbyeet.gov.cz/eet/services/EETServiceSOAP/v4'),
    'endpoint_production' => env('EET_ENDPOINT_PRODUCTION', 'https://trzbyeet.gov.cz/eet/services/EETServiceSOAP/v4'),

    /*
    |--------------------------------------------------------------------------
    | Test Mode
    |--------------------------------------------------------------------------
    | When true, the playground endpoint is used.
    */

    'test_mode' => (bool) env('EET_TEST_MODE', true),

    /*
    |--------------------------------------------------------------------------
    | Default Unit and Terminal IDs
    |--------------------------------------------------------------------------
    | id_jednotky prideluje DIS+ (MOJE dane) od 1.11.2026. Vychozi '1' je
    | pouze placeholder pro vyvoj/test proti Playground.
    */

    'unit_id' => env('EET_UNIT_ID', '1'),
    'terminal_id' => env('EET_TERMINAL_ID', '1'),

    /*
    |--------------------------------------------------------------------------
    | EET OFF rezim (§ 11 odst. 3 ZoET)
    |--------------------------------------------------------------------------
    | Podnikatel v 1. pasmu pausalni dane s rocnimi prijmy do 1 mil. Kc
    | se muze prihlasit k prirastku 1 400 Kc mesicne k pausalni zalaze
    | (§ 2b a § 38lk odst. 8 ZDP) a nemusi evidovat tržby.
    | Pro rok 2027 je lhuta oznameni 11. 1. 2027.
    | Je-li enabled, EetService::submit() odmitne odeslani.
    */

    'eet_off' => [
        'enabled' => (bool) env('EET_OFF_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Offline rezim (§ 19 a § 20 ZoET)
    |--------------------------------------------------------------------------
    | Pri vypadku spojeni lze trzbu evidovat dodatecne do 48 hodin.
    | Kazde opakovane zaslani teze trzby musi mit NOVE UUID a
    | prvni_zaslani=false; data trzby zustavaji nezmenena.
    */

    'offline' => [
        'max_age_hours' => (int) env('EET_OFFLINE_MAX_AGE_HOURS', 48),
    ],

    /*
    |--------------------------------------------------------------------------
    | Certificate Settings (.p12)
    |--------------------------------------------------------------------------
    */

    'certificate' => [
        'path' => env('EET_CERTIFICATE_PATH', $certsDir.'/CA_EET-Playground-CZ00000019.p12'),
        'password' => env('EET_CERTIFICATE_PASSWORD', 'aaaa1111'),
    ],

    /*
    |--------------------------------------------------------------------------
    | CA Certificate Chain (for TLS verification)
    |--------------------------------------------------------------------------
    */

    'ca_certificates' => [
        'playground_root' => env('EET_CA_ROOT_PLAYGROUND', null),
        'playground_sub' => env('EET_CA_SUB_PLAYGROUND', null),
        'production_root' => env('EET_CA_ROOT_PRODUCTION', null),
        'production_sub' => env('EET_CA_SUB_PRODUCTION', null),
    ],

    /*
    |--------------------------------------------------------------------------
    | JWT Certificate Renewal (CAEET API)
    |--------------------------------------------------------------------------
    | Endpointy dle caeetapi_jwt.yml v2.0 (30.09.2026):
    |   test:  https://ca.test.caeet.gov.cz/api
    |   zkus:  https://ca.zkus.caeet.gov.cz/api
    |   prod:  https://ca.caeet.gov.cz/api
    */

    'jwt_renewal' => [
        'enabled' => (bool) env('EET_JWT_RENEWAL_ENABLED', false),
        'api_url' => env('EET_JWT_API_URL', 'https://ca.caeet.gov.cz/api'),
        'api_url_test' => env('EET_JWT_API_URL_TEST', 'https://ca.test.caeet.gov.cz/api'),
        'renew_days_before_expiry' => (int) env('EET_RENEW_DAYS_BEFORE', 14),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeouts
    |--------------------------------------------------------------------------
    */

    'timeouts' => [
        'soap' => (float) env('EET_SOAP_TIMEOUT', 30.0),
        'jwt' => (float) env('EET_JWT_TIMEOUT', 10.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retry Settings
    |--------------------------------------------------------------------------
    */

    'retries' => [
        'max_attempts' => (int) env('EET_RETRY_MAX_ATTEMPTS', 3),
        'delay_ms' => (int) env('EET_RETRY_DELAY_MS', 2000),
    ],

    /*
    |--------------------------------------------------------------------------
    | XML Validation
    |--------------------------------------------------------------------------
    */

    'validate_xml' => (bool) env('EET_VALIDATE_XML', true),

    /*
    | Cesta k XSD schema. Pokud soubor neexistuje, XmlValidator vyhodi
    | XmlValidationException (validace se nikdy tise nepreskoci).
    */
    'xsd_path' => env('EET_XSD_PATH', __DIR__.'/../resources/schema/EETXMLSchema.xsd'),

    /*
    |--------------------------------------------------------------------------
    | Response Verification
    |--------------------------------------------------------------------------
    | Overeni POK formatu a shody UUID odpovedi s požadavkem (§ 12 ZoET).
    | Produkcni CA retezec EET je v certs/ (ca_eet-root_prod.pem,
    | ca_eet-sub_prod.pem). Odpoved FS je vsak podepsana certifikatem I.CA;
    | plne overeni XMLDSig podpisu protokolu zatim neni implementovano.
    */

    'verify_response' => (bool) env('EET_VERIFY_RESPONSE', true),

    /*
    |--------------------------------------------------------------------------
    | Host Application Bindings
    |--------------------------------------------------------------------------
    | Balicek nesmi primo referencovat App\Models. Hostitelska aplikace
    | nastavi tridu uctenky; EetSubmission::receipt() ji pouzije.
    */

    'models' => [
        'receipt' => env('EET_RECEIPT_MODEL', ''),
    ],

    'db_connection' => env('EET_DB_CONNECTION', 'tenant'),

];
