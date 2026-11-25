<?php

declare(strict_types=1);

namespace Postilon\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Postilon\Client;
use Postilon\Webhook;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test_fixture_secret';
    private const BODY = '{"id":"evt_1","type":"email.delivered","data":{"email_id":"msg_1"}}';

    // Signed by the Postilon API server itself (crypto.SignWebhookPayload).
    private const GO_PAYLOAD = '{"id":"evt_2bC5dE8fG1hJ4kL7mN0p","type":"email.delivered","data":{"subject":"Grüße – 🎉"}}';
    private const GO_HEADER = 't=1761386403,v1=7aed1efef187a50bfc3f2cc7d81ec15fe66f294727a58336826aa6878d7b96f6';
    private const GO_SHORT_PAYLOAD = '{"type":"email.delivered"}';
    private const GO_SHORT_HEADER = 't=1700000000,v1=d4d4b7b21b35fef2e6cc16378126f64094d119127d0d71bd32b6d7ff75821fc8';

    /** Signs like the server: t=<unix>,v1=hex(HMAC-SHA256(secret, "<t>.<body>")). */
    private static function sign(string $body, string $secret = self::SECRET, ?int $t = null): string
    {
        $t ??= time();
        return "t=$t,v1=" . hash_hmac('sha256', "$t.$body", $secret);
    }

    public function testAcceptsSignaturesMadeByTheGoServer(): void
    {
        $this->assertTrue(Webhook::verifySignature(self::GO_PAYLOAD, self::GO_HEADER, self::SECRET, PHP_INT_MAX));
        $this->assertTrue(Webhook::verifySignature(self::GO_SHORT_PAYLOAD, self::GO_SHORT_HEADER, 'whsec_test', PHP_INT_MAX));
        $this->assertSame(self::GO_SHORT_HEADER, self::sign(self::GO_SHORT_PAYLOAD, 'whsec_test', 1700000000));
    }

    public function testRejectsThatSignatureByDefaultBecauseItsTimestampIsOld(): void
    {
        $this->assertFalse(Webhook::verifySignature(self::GO_PAYLOAD, self::GO_HEADER, self::SECRET));
    }

    public function testAcceptsAFreshValidSignatureAlsoThroughTheClient(): void
    {
        $header = self::sign(self::BODY);
        $this->assertTrue(Webhook::verifySignature(self::BODY, $header, self::SECRET));
        $this->assertTrue((new Client('ps_test_x'))->webhooks->verifySignature(self::BODY, $header, self::SECRET));
    }

    public function testRejectsATamperedBody(): void
    {
        $this->assertFalse(Webhook::verifySignature(str_replace('msg_1', 'msg_2', self::BODY), self::sign(self::BODY), self::SECRET));
        $this->assertFalse(Webhook::verifySignature(self::BODY . ' ', self::sign(self::BODY), self::SECRET));
    }

    public function testRejectsTheWrongSecret(): void
    {
        $this->assertFalse(Webhook::verifySignature(self::BODY, self::sign(self::BODY, 'whsec_other'), self::SECRET));
        $this->assertFalse(Webhook::verifySignature(self::BODY, self::sign(self::BODY), ''));
    }

    public function testRejectsTimestampsOutsideTheTolerancePastOrFuture(): void
    {
        $now = time();
        $this->assertFalse(Webhook::verifySignature(self::BODY, self::sign(self::BODY, self::SECRET, $now - 301), self::SECRET));
        $this->assertFalse(Webhook::verifySignature(self::BODY, self::sign(self::BODY, self::SECRET, $now + 301), self::SECRET));
        $this->assertTrue(Webhook::verifySignature(self::BODY, self::sign(self::BODY, self::SECRET, $now - 290), self::SECRET));
        $this->assertFalse(Webhook::verifySignature(self::BODY, self::sign(self::BODY, self::SECRET, $now - 290), self::SECRET, toleranceSeconds: 60));
        $this->assertTrue(Webhook::verifySignature(self::BODY, self::sign(self::BODY, self::SECRET, $now - 3000), self::SECRET, toleranceSeconds: 3600));
    }

    /** @return iterable<string, array{?string}> */
    public static function malformedHeaders(): iterable
    {
        $good = self::sign(self::BODY);
        $t = substr($good, 2, strpos($good, ',') - 2);
        $v1 = substr($good, strpos($good, 'v1=') + 3);
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'garbage' => ['garbage'];
        yield 'only t' => ["t=$t"];
        yield 'only v1' => ["v1=$v1"];
        yield 'empty t' => ["t=,v1=$v1"];
        yield 'letters in t' => ["t=abc,v1=$v1"];
        yield 'negative t' => ["t=-$t,v1=$v1"];
        yield 'v1 too short' => ["t=$t,v1=abcd"];
        yield 'v1 too long' => ["t=$t,v1={$v1}00"];
        yield 'v1 not hex' => ["t=$t,v1=" . str_repeat('z', 64)];
        yield 'v0 instead of v1' => ["t=$t,v0=$v1"];
    }

    #[DataProvider('malformedHeaders')]
    public function testReturnsFalseWithoutThrowingForMissingOrMalformedHeaders(?string $header): void
    {
        $this->assertFalse(Webhook::verifySignature(self::BODY, $header, self::SECRET));
    }

    public function testToleratesSpacesAndAcceptsAnyMatchingV1(): void
    {
        [$tPart, $v1Part] = explode(',', self::sign(self::BODY));
        $this->assertTrue(Webhook::verifySignature(self::BODY, " $tPart , $v1Part ", self::SECRET));
        $this->assertTrue(Webhook::verifySignature(self::BODY, "$tPart,v1=" . str_repeat('0', 64) . ",$v1Part", self::SECRET));
    }
}
