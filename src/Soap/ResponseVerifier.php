<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Soap;

use Pomocnik\Eet\DTOs\EetRequest;
use Pomocnik\Eet\Exceptions\XmlValidationException;

class ResponseVerifier
{
    private const POK_PATTERN = '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-4[0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}-[0-9a-fA-F]{2}$/';

    public function verify(SoapResponse $response, EetRequest $request): void
    {
        if (! $response->success) {
            return;
        }

        if ($response->pokCode === null && ! $request->overeni) {
            throw new XmlValidationException('Successful EET response does not contain POK');
        }

        if ($response->pokCode !== null && ! preg_match(self::POK_PATTERN, $response->pokCode)) {
            throw new XmlValidationException('Invalid POK format in EET response');
        }

        if ($response->responseUuid !== null && $request->uuidZpravy !== null
            && strcasecmp($response->responseUuid, $request->uuidZpravy) !== 0) {
            throw new XmlValidationException('Response UUID does not match request UUID');
        }
    }
}
