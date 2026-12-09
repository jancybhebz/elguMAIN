<?php

namespace Tests\Unit;

use App\Services\SamlSsoService;
use App\Services\SsoSettingsService;
use CodeIgniter\Test\CIUnitTestCase;
use DOMDocument;
use DOMElement;
use RuntimeException;

final class SamlSsoServiceTest extends CIUnitTestCase
{
    public function testParseMetadataXmlExtractsMicrosoftEntraIdEndpointsAndCertificate(): void
    {
        $cert = $this->createSelfSignedCert()['certBase64'];
        $xml = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<EntityDescriptor ID="_0821b875" entityID="https://sts.windows.net/610cf76e-5e71-4907-9772-95d8347fc8a5/" xmlns="urn:oasis:names:tc:SAML:2.0:metadata">
  <IDPSSODescriptor protocolSupportEnumeration="urn:oasis:names:tc:SAML:2.0:protocol">
    <KeyDescriptor use="signing">
      <KeyInfo xmlns="http://www.w3.org/2000/09/xmldsig#">
        <X509Data>
          <X509Certificate>{$cert}</X509Certificate>
        </X509Data>
      </KeyInfo>
    </KeyDescriptor>
    <SingleLogoutService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect" Location="https://login.microsoftonline.com/610cf76e-5e71-4907-9772-95d8347fc8a5/saml2" />
    <SingleSignOnService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect" Location="https://login.microsoftonline.com/610cf76e-5e71-4907-9772-95d8347fc8a5/saml2" />
    <SingleSignOnService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST" Location="https://login.microsoftonline.com/610cf76e-5e71-4907-9772-95d8347fc8a5/saml2" />
  </IDPSSODescriptor>
</EntityDescriptor>
XML;

        $parsed = (new SsoSettingsService())->parseMetadataXml($xml);

        $this->assertSame('https://sts.windows.net/610cf76e-5e71-4907-9772-95d8347fc8a5/', $parsed['idp_entity_id']);
        $this->assertSame('https://login.microsoftonline.com/610cf76e-5e71-4907-9772-95d8347fc8a5/saml2', $parsed['idp_sso_url']);
        $this->assertSame('https://login.microsoftonline.com/610cf76e-5e71-4907-9772-95d8347fc8a5/saml2', $parsed['idp_slo_url']);
        $this->assertSame($cert, $parsed['idp_x509_cert']);
    }

    public function testBuildAuthnRequestUrlAndSpMetadataXml(): void
    {
        $saml = new SamlSsoService();
        $url = $saml->buildAuthnRequestUrl(
            ['idp_sso_url' => 'https://login.microsoftonline.com/tenant/saml2'],
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-test-123'
        );

        $this->assertStringStartsWith('https://login.microsoftonline.com/tenant/saml2?SAMLRequest=', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $inflated = gzinflate(base64_decode((string) ($query['SAMLRequest'] ?? ''), true) ?: '');
        $this->assertIsString($inflated);
        $this->assertStringContainsString('ID="id-test-123"', $inflated);
        $this->assertStringContainsString('AssertionConsumerServiceURL="https://lgu.example.gov.ph/auth/sso/acs"', $inflated);

        $metadata = $saml->buildSpMetadataXml(
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/sls'
        );
        $this->assertStringContainsString('entityID="https://lgu.example.gov.ph/auth/sso/metadata"', $metadata);
        $this->assertStringContainsString('AssertionConsumerService', $metadata);
        $this->assertStringContainsString('SingleLogoutService', $metadata);
    }

    public function testValidateResponseAcceptsValidSignedSamlAssertion(): void
    {
        $keys = $this->createSelfSignedCert();
        $samlResponse = $this->buildSignedSamlResponse(
            $keys['privateKey'],
            'https://sts.windows.net/tenant/',
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-req-1',
            'admin@paete.gov.ph',
            gmdate('Y-m-d\TH:i:s\Z', time() + 300)
        );

        $result = (new SamlSsoService())->validateResponse(
            base64_encode($samlResponse),
            [
                'idp_entity_id' => 'https://sts.windows.net/tenant/',
                'idp_x509_cert' => $keys['certBase64'],
            ],
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-req-1'
        );

        $this->assertSame('admin@paete.gov.ph', $result['email']);
        $this->assertSame('admin@paete.gov.ph', $result['nameId']);
    }

    public function testValidateResponseRejectsTamperedAssertion(): void
    {
        $keys = $this->createSelfSignedCert();
        $samlResponse = $this->buildSignedSamlResponse(
            $keys['privateKey'],
            'https://sts.windows.net/tenant/',
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-req-1',
            'admin@paete.gov.ph',
            gmdate('Y-m-d\TH:i:s\Z', time() + 300)
        );

        $tampered = str_replace('admin@paete.gov.ph', 'attacker@paete.gov.ph', $samlResponse);

        $this->expectException(RuntimeException::class);
        (new SamlSsoService())->validateResponse(
            base64_encode($tampered),
            [
                'idp_entity_id' => 'https://sts.windows.net/tenant/',
                'idp_x509_cert' => $keys['certBase64'],
            ],
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-req-1'
        );
    }

    public function testValidateResponseRejectsExpiredAssertion(): void
    {
        $keys = $this->createSelfSignedCert();
        $samlResponse = $this->buildSignedSamlResponse(
            $keys['privateKey'],
            'https://sts.windows.net/tenant/',
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-req-1',
            'admin@paete.gov.ph',
            gmdate('Y-m-d\TH:i:s\Z', time() - 600)
        );

        $this->expectException(RuntimeException::class);
        (new SamlSsoService())->validateResponse(
            base64_encode($samlResponse),
            [
                'idp_entity_id' => 'https://sts.windows.net/tenant/',
                'idp_x509_cert' => $keys['certBase64'],
            ],
            'https://lgu.example.gov.ph/auth/sso/acs',
            'https://lgu.example.gov.ph/auth/sso/metadata',
            'id-req-1'
        );
    }

    private function createSelfSignedCert(): array
    {
        $privateKey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        if ($privateKey === false) {
            $this->markTestSkipped('OpenSSL key generation unavailable in test environment.');
        }

        $csr = openssl_csr_new(['commonName' => 'test-idp.example.com'], $privateKey);
        $x509 = openssl_csr_sign($csr, null, $privateKey, 30);
        openssl_x509_export($x509, $pem);

        return [
            'privateKey' => $privateKey,
            'certBase64' => SsoSettingsService::normalizeCertificate($pem),
        ];
    }

    private function buildSignedSamlResponse(
        $privateKey,
        string $issuer,
        string $acsUrl,
        string $spEntityId,
        string $inResponseTo,
        string $email,
        string $notOnOrAfter
    ): string {
        $assertionId = '_assert_1';
        $notBefore = gmdate('Y-m-d\TH:i:s\Z', time() - 60);
        $issueInstant = gmdate('Y-m-d\TH:i:s\Z');

        $xml = <<<XML
<samlp:Response xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol" xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion" ID="_resp_1" Version="2.0" IssueInstant="{$issueInstant}" Destination="{$acsUrl}" InResponseTo="{$inResponseTo}">
  <saml:Issuer>{$issuer}</saml:Issuer>
  <samlp:Status><samlp:StatusCode Value="urn:oasis:names:tc:SAML:2.0:status:Success"/></samlp:Status>
  <saml:Assertion ID="{$assertionId}" Version="2.0" IssueInstant="{$issueInstant}">
    <saml:Issuer>{$issuer}</saml:Issuer>
    <saml:Subject>
      <saml:NameID Format="urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress">{$email}</saml:NameID>
    </saml:Subject>
    <saml:Conditions NotBefore="{$notBefore}" NotOnOrAfter="{$notOnOrAfter}">
      <saml:AudienceRestriction><saml:Audience>{$spEntityId}</saml:Audience></saml:AudienceRestriction>
    </saml:Conditions>
    <saml:AttributeStatement>
      <saml:Attribute Name="http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress">
        <saml:AttributeValue>{$email}</saml:AttributeValue>
      </saml:Attribute>
    </saml:AttributeStatement>
  </saml:Assertion>
</samlp:Response>
XML;

        $dom = new DOMDocument();
        $dom->loadXML($xml);
        /** @var DOMElement $assertion */
        $assertion = $dom->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:assertion', 'Assertion')->item(0);
        $digest = base64_encode(hash('sha256', (string) $assertion->C14N(true, false), true));

        $signedInfoXml = <<<XML
<ds:SignedInfo xmlns:ds="http://www.w3.org/2000/09/xmldsig#">
  <ds:CanonicalizationMethod Algorithm="http://www.w3.org/2001/10/xml-exc-c14n#"/>
  <ds:SignatureMethod Algorithm="http://www.w3.org/2001/04/xmldsig-more#rsa-sha256"/>
  <ds:Reference URI="#{$assertionId}">
    <ds:Transforms>
      <ds:Transform Algorithm="http://www.w3.org/2000/09/xmldsig#enveloped-signature"/>
      <ds:Transform Algorithm="http://www.w3.org/2001/10/xml-exc-c14n#"/>
    </ds:Transforms>
    <ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256"/>
    <ds:DigestValue>{$digest}</ds:DigestValue>
  </ds:Reference>
</ds:SignedInfo>
XML;

        $siDom = new DOMDocument();
        $siDom->loadXML($signedInfoXml);
        $canonicalSi = (string) $siDom->documentElement->C14N(true, false);
        openssl_sign($canonicalSi, $signatureRaw, $privateKey, OPENSSL_ALGO_SHA256);
        $sigValue = base64_encode($signatureRaw);

        $sigDom = new DOMDocument();
        $sigDom->loadXML("<ds:Signature xmlns:ds=\"http://www.w3.org/2000/09/xmldsig#\">{$signedInfoXml}<ds:SignatureValue>{$sigValue}</ds:SignatureValue></ds:Signature>");
        $importedSig = $dom->importNode($sigDom->documentElement, true);
        $assertion->appendChild($importedSig);

        return (string) $dom->saveXML();
    }
}
