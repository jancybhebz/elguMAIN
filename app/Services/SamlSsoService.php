<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;

class SamlSsoService
{
    private const NS_SAMLP = 'urn:oasis:names:tc:SAML:2.0:protocol';
    private const NS_SAML  = 'urn:oasis:names:tc:SAML:2.0:assertion';
    private const NS_MD    = 'urn:oasis:names:tc:SAML:2.0:metadata';
    private const NS_DS    = 'http://www.w3.org/2000/09/xmldsig#';

    private const CLOCK_SKEW_SECONDS = 120;

    public function generateRequestId(): string
    {
        return 'id-' . bin2hex(random_bytes(16));
    }

    public function buildAuthnRequestUrl(array $settings, string $acsUrl, string $spEntityId, string $requestId): string
    {
        $idpSsoUrl = trim((string) ($settings['idp_sso_url'] ?? ''));
        if ($idpSsoUrl === '') {
            throw new RuntimeException('IdP SSO URL is not configured.');
        }

        $issueInstant = gmdate('Y-m-d\TH:i:s\Z');
        $xml = sprintf(
            '<samlp:AuthnRequest xmlns:samlp="%s" xmlns:saml="%s" ID="%s" Version="2.0" IssueInstant="%s" Destination="%s" ProtocolBinding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST" AssertionConsumerServiceURL="%s">'
            . '<saml:Issuer>%s</saml:Issuer>'
            . '<samlp:NameIDPolicy Format="urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress" AllowCreate="true"/>'
            . '</samlp:AuthnRequest>',
            self::NS_SAMLP,
            self::NS_SAML,
            $this->xmlAttr($requestId),
            $this->xmlAttr($issueInstant),
            $this->xmlAttr($idpSsoUrl),
            $this->xmlAttr($acsUrl),
            $this->xmlText($spEntityId)
        );

        $deflated = gzdeflate($xml);
        if ($deflated === false) {
            throw new RuntimeException('Unable to compress SAML AuthnRequest.');
        }

        $separator = str_contains($idpSsoUrl, '?') ? '&' : '?';
        return $idpSsoUrl . $separator . http_build_query([
            'SAMLRequest' => base64_encode($deflated),
        ]);
    }

    public function buildLogoutRequestUrl(array $settings, string $spEntityId, string $nameId, string $requestId): ?string
    {
        $idpSloUrl = trim((string) ($settings['idp_slo_url'] ?? ''));
        if ($idpSloUrl === '' || $nameId === '') {
            return null;
        }

        $issueInstant = gmdate('Y-m-d\TH:i:s\Z');
        $xml = sprintf(
            '<samlp:LogoutRequest xmlns:samlp="%s" xmlns:saml="%s" ID="%s" Version="2.0" IssueInstant="%s" Destination="%s">'
            . '<saml:Issuer>%s</saml:Issuer>'
            . '<saml:NameID>%s</saml:NameID>'
            . '</samlp:LogoutRequest>',
            self::NS_SAMLP,
            self::NS_SAML,
            $this->xmlAttr($requestId),
            $this->xmlAttr($issueInstant),
            $this->xmlAttr($idpSloUrl),
            $this->xmlText($spEntityId),
            $this->xmlText($nameId)
        );

        $deflated = gzdeflate($xml);
        if ($deflated === false) {
            return null;
        }

        $separator = str_contains($idpSloUrl, '?') ? '&' : '?';
        return $idpSloUrl . $separator . http_build_query([
            'SAMLRequest' => base64_encode($deflated),
        ]);
    }

    public function buildSpMetadataXml(string $spEntityId, string $acsUrl, ?string $sloUrl = null): string
    {
        $sloXml = '';
        if ($sloUrl !== null && $sloUrl !== '') {
            $sloXml = sprintf(
                '<md:SingleLogoutService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect" Location="%s"/>',
                $this->xmlAttr($sloUrl)
            );
        }

        return sprintf(
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<md:EntityDescriptor xmlns:md="%s" entityID="%s">'
            . '<md:SPSSODescriptor AuthnRequestsSigned="false" WantAssertionsSigned="true" protocolSupportEnumeration="urn:oasis:names:tc:SAML:2.0:protocol">'
            . '%s'
            . '<md:NameIDFormat>urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress</md:NameIDFormat>'
            . '<md:AssertionConsumerService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST" Location="%s" index="1" isDefault="true"/>'
            . '</md:SPSSODescriptor>'
            . '</md:EntityDescriptor>',
            self::NS_MD,
            $this->xmlAttr($spEntityId),
            $sloXml,
            $this->xmlAttr($acsUrl)
        );
    }

    public function validateResponse(
        string $samlResponseBase64,
        array $settings,
        string $expectedAcsUrl,
        string $spEntityId,
        ?string $expectedRequestId = null
    ): array {
        $xmlString = base64_decode($samlResponseBase64, true);
        if ($xmlString === false || trim($xmlString) === '') {
            throw new RuntimeException('Invalid SAML response payload.');
        }

        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlString, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded || ! $dom->documentElement instanceof DOMElement) {
            throw new RuntimeException('SAML response is not valid XML.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('samlp', self::NS_SAMLP);
        $xpath->registerNamespace('saml', self::NS_SAML);
        $xpath->registerNamespace('ds', self::NS_DS);

        $responseEl = $dom->documentElement;
        if ($responseEl->localName !== 'Response' || $responseEl->namespaceURI !== self::NS_SAMLP) {
            throw new RuntimeException('Unexpected SAML root element.');
        }

        $statusCodeNode = $xpath->query('/samlp:Response/samlp:Status/samlp:StatusCode')->item(0);
        $statusCode = (string) ($statusCodeNode?->attributes?->getNamedItem('Value')?->nodeValue ?? '');
        if ($statusCode !== 'urn:oasis:names:tc:SAML:2.0:status:Success') {
            throw new RuntimeException('SAML authentication failed at the identity provider.');
        }

        $destination = trim((string) $responseEl->getAttribute('Destination'));
        if ($destination !== '' && rtrim($destination, '/') !== rtrim($expectedAcsUrl, '/')) {
            throw new RuntimeException('SAML response Destination mismatch.');
        }

        if ($expectedRequestId !== null && $expectedRequestId !== '') {
            $inResponseTo = trim((string) $responseEl->getAttribute('InResponseTo'));
            if ($inResponseTo !== '' && ! hash_equals($expectedRequestId, $inResponseTo)) {
                throw new RuntimeException('SAML response InResponseTo mismatch.');
            }
        }

        $certPem = SsoSettingsService::formatPemCertificate((string) ($settings['idp_x509_cert'] ?? ''));
        $assertionEl = $xpath->query('/samlp:Response/saml:Assertion')->item(0);
        if (! $assertionEl instanceof DOMElement) {
            throw new RuntimeException('SAML response does not contain an Assertion.');
        }

        $this->verifyXmlSignature($dom, $xpath, $responseEl, $assertionEl, $certPem);

        $issuerNode = $xpath->query('saml:Issuer', $assertionEl)->item(0)
            ?? $xpath->query('/samlp:Response/saml:Issuer')->item(0);
        $issuer = trim((string) ($issuerNode?->textContent ?? ''));
        $expectedIssuer = trim((string) ($settings['idp_entity_id'] ?? ''));
        if ($expectedIssuer !== '' && $issuer !== $expectedIssuer) {
            throw new RuntimeException('SAML Issuer mismatch.');
        }

        $this->validateConditions($xpath, $assertionEl, $spEntityId);

        $nameIdNode = $xpath->query('saml:Subject/saml:NameID', $assertionEl)->item(0);
        $nameId = trim((string) ($nameIdNode?->textContent ?? ''));

        $attributes = [];
        foreach ($xpath->query('saml:AttributeStatement/saml:Attribute', $assertionEl) as $attrNode) {
            if (! $attrNode instanceof DOMElement) {
                continue;
            }
            $name = trim($attrNode->getAttribute('Name'));
            if ($name === '') {
                continue;
            }
            $values = [];
            foreach ($xpath->query('saml:AttributeValue', $attrNode) as $valNode) {
                $values[] = trim($valNode->textContent);
            }
            $attributes[$name] = count($values) === 1 ? $values[0] : $values;
        }

        $email = $this->resolveEmail($nameId, $attributes);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('SAML assertion did not include a valid email address.');
        }

        return [
            'nameId'     => $nameId,
            'email'      => strtolower($email),
            'attributes' => $attributes,
        ];
    }

    private function verifyXmlSignature(
        DOMDocument $dom,
        DOMXPath $xpath,
        DOMElement $responseEl,
        DOMElement $assertionEl,
        string $certPem
    ): void {
        $signatureNode = $xpath->query('ds:Signature', $assertionEl)->item(0)
            ?? $xpath->query('ds:Signature', $responseEl)->item(0);

        if (! $signatureNode instanceof DOMElement) {
            throw new RuntimeException('SAML response is missing an XML signature.');
        }

        $signedInfoNode = $xpath->query('ds:SignedInfo', $signatureNode)->item(0);
        $sigValueNode = $xpath->query('ds:SignatureValue', $signatureNode)->item(0);
        $refNode = $xpath->query('ds:Reference', $signedInfoNode)->item(0);

        if (! $signedInfoNode instanceof DOMElement || ! $sigValueNode instanceof DOMElement || ! $refNode instanceof DOMElement) {
            throw new RuntimeException('Malformed XML signature in SAML response.');
        }

        $uri = ltrim((string) $refNode->getAttribute('URI'), '#');
        $targetEl = null;
        if ($uri === '') {
            $targetEl = $signatureNode->parentNode instanceof DOMElement ? $signatureNode->parentNode : null;
        } else {
            foreach ([$assertionEl, $responseEl] as $candidate) {
                if ($candidate->getAttribute('ID') === $uri) {
                    $targetEl = $candidate;
                    break;
                }
            }
        }

        if (! $targetEl instanceof DOMElement) {
            throw new RuntimeException('Signed SAML target element not found.');
        }

        $digestMethodNode = $xpath->query('ds:DigestMethod', $refNode)->item(0);
        $digestValueNode = $xpath->query('ds:DigestValue', $refNode)->item(0);
        if (! $digestMethodNode instanceof DOMElement || ! $digestValueNode instanceof DOMElement) {
            throw new RuntimeException('Missing DigestMethod or DigestValue in SAML signature.');
        }

        $digestAlgo = $this->mapHashAlgorithm($digestMethodNode->getAttribute('Algorithm'));
        $expectedDigest = base64_decode(preg_replace('/\s+/', '', $digestValueNode->textContent) ?? '', true);

        $exclusiveC14n = false;
        $withComments = false;
        foreach ($xpath->query('ds:Transforms/ds:Transform', $refNode) as $transform) {
            if (! $transform instanceof DOMElement) {
                continue;
            }
            $alg = $transform->getAttribute('Algorithm');
            if (str_contains($alg, 'xml-exc-c14n')) {
                $exclusiveC14n = true;
            }
        }

        // Remove enveloped signature before canonicalizing target element
        $parent = $signatureNode->parentNode;
        $nextSibling = $signatureNode->nextSibling;
        $parent?->removeChild($signatureNode);
        $canonicalTarget = $targetEl->C14N($exclusiveC14n, $withComments);
        if ($nextSibling !== null) {
            $parent?->insertBefore($signatureNode, $nextSibling);
        } else {
            $parent?->appendChild($signatureNode);
        }

        if ($canonicalTarget === false) {
            throw new RuntimeException('Unable to canonicalize signed SAML element.');
        }

        $actualDigest = hash($digestAlgo, $canonicalTarget, true);
        if ($expectedDigest === false || ! hash_equals($expectedDigest, $actualDigest)) {
            throw new RuntimeException('SAML signature digest verification failed.');
        }

        $c14nMethodNode = $xpath->query('ds:CanonicalizationMethod', $signedInfoNode)->item(0);
        $c14nAlg = $c14nMethodNode instanceof DOMElement ? $c14nMethodNode->getAttribute('Algorithm') : '';
        $signedInfoExclusive = str_contains($c14nAlg, 'xml-exc-c14n');
        $canonicalSignedInfo = $signedInfoNode->C14N($signedInfoExclusive, false);
        if ($canonicalSignedInfo === false) {
            throw new RuntimeException('Unable to canonicalize SAML SignedInfo.');
        }

        $sigMethodNode = $xpath->query('ds:SignatureMethod', $signedInfoNode)->item(0);
        $sigAlg = $sigMethodNode instanceof DOMElement ? $sigMethodNode->getAttribute('Algorithm') : '';
        $opensslAlg = $this->mapSignatureAlgorithm($sigAlg);

        $sigBytes = base64_decode(preg_replace('/\s+/', '', $sigValueNode->textContent) ?? '', true);
        if ($sigBytes === false) {
            throw new RuntimeException('Invalid SAML SignatureValue encoding.');
        }

        $publicKey = @openssl_pkey_get_public($certPem);
        if ($publicKey === false) {
            throw new RuntimeException('Configured IdP X.509 certificate is invalid.');
        }

        $verified = openssl_verify($canonicalSignedInfo, $sigBytes, $publicKey, $opensslAlg);
        if ($verified !== 1) {
            throw new RuntimeException('SAML XML signature verification failed.');
        }
    }

    private function validateConditions(DOMXPath $xpath, DOMElement $assertionEl, string $spEntityId): void
    {
        $conditionsNode = $xpath->query('saml:Conditions', $assertionEl)->item(0);
        if (! $conditionsNode instanceof DOMElement) {
            return;
        }

        $now = time();
        $notBefore = trim($conditionsNode->getAttribute('NotBefore'));
        if ($notBefore !== '') {
            $ts = strtotime($notBefore);
            if ($ts !== false && ($now + self::CLOCK_SKEW_SECONDS) < $ts) {
                throw new RuntimeException('SAML assertion is not yet valid.');
            }
        }

        $notOnOrAfter = trim($conditionsNode->getAttribute('NotOnOrAfter'));
        if ($notOnOrAfter !== '') {
            $ts = strtotime($notOnOrAfter);
            if ($ts !== false && ($now - self::CLOCK_SKEW_SECONDS) >= $ts) {
                throw new RuntimeException('SAML assertion has expired.');
            }
        }

        $audiences = [];
        foreach ($xpath->query('saml:AudienceRestriction/saml:Audience', $conditionsNode) as $audNode) {
            $val = trim($audNode->textContent);
            if ($val !== '') {
                $audiences[] = $val;
            }
        }
        if ($audiences !== [] && ! in_array($spEntityId, $audiences, true)) {
            throw new RuntimeException('SAML Audience restriction mismatch.');
        }
    }

    private function resolveEmail(string $nameId, array $attributes): string
    {
        $candidates = [
            $attributes['http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'] ?? null,
            $attributes['http://schemas.xmlsoap.org/ws/2005/05/identity/claims/upn'] ?? null,
            $attributes['http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name'] ?? null,
            $attributes['email'] ?? null,
            $attributes['mail'] ?? null,
            $nameId,
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate)) {
                $candidate = $candidate[0] ?? '';
            }
            $value = trim((string) $candidate);
            if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
                return $value;
            }
        }

        return '';
    }

    private function mapHashAlgorithm(string $uri): string
    {
        return match ($uri) {
            'http://www.w3.org/2000/09/xmldsig#sha1'        => 'sha1',
            'http://www.w3.org/2001/04/xmlenc#sha256'       => 'sha256',
            'http://www.w3.org/2001/04/xmldsig-more#sha384' => 'sha384',
            'http://www.w3.org/2001/04/xmlenc#sha512'       => 'sha512',
            default => throw new RuntimeException('Unsupported XML digest algorithm: ' . $uri),
        };
    }

    private function mapSignatureAlgorithm(string $uri): int
    {
        return match ($uri) {
            'http://www.w3.org/2000/09/xmldsig#rsa-sha1'        => OPENSSL_ALGO_SHA1,
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256' => OPENSSL_ALGO_SHA256,
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha384' => OPENSSL_ALGO_SHA384,
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha512' => OPENSSL_ALGO_SHA512,
            default => throw new RuntimeException('Unsupported XML signature algorithm: ' . $uri),
        };
    }

    private function xmlAttr(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function xmlText(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1, 'UTF-8');
    }
}
