<?php

namespace Tests\Feature;

use App\Modules\Notifications\Domain\PushMessage;
use App\Modules\Notifications\Domain\PushOutcome;
use App\Modules\Notifications\Infrastructure\FcmPushGateway;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FcmPushGatewayTest extends TestCase
{
    private const SEND_URL = 'https://fcm.googleapis.com/v1/projects/demo-project/messages:send';

    private string $credentialsPath;

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $privateKey);
        $this->publicKey = openssl_pkey_get_details($key)['key'];

        $this->credentialsPath = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($this->credentialsPath, json_encode([
            'type' => 'service_account',
            'client_email' => 'push@demo-project.iam.gserviceaccount.com',
            'private_key' => $privateKey,
        ]));
        Cache::flush();
    }

    protected function tearDown(): void
    {
        @unlink($this->credentialsPath);

        parent::tearDown();
    }

    public function test_sends_with_a_service_account_access_token(): void
    {
        Http::fake([
            FcmPushGateway::TOKEN_URL => Http::response(['access_token' => 'access-1', 'expires_in' => 3600]),
            self::SEND_URL => Http::response(['name' => 'projects/demo-project/messages/42']),
        ]);

        $result = $this->gateway()->send('device-token', $this->message());
        $this->gateway()->send('device-token-2', $this->message());

        $this->assertSame(PushOutcome::Sent, $result->outcome);
        $this->assertSame('projects/demo-project/messages/42', $result->messageId);

        // One token grant, reused from cache.
        Http::assertSentCount(3);
        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== FcmPushGateway::TOKEN_URL) {
                return false;
            }
            $claims = JWT::decode($request['assertion'], new Key($this->publicKey, 'RS256'));

            return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
                && $claims->iss === 'push@demo-project.iam.gserviceaccount.com'
                && $claims->scope === FcmPushGateway::SCOPE
                && $claims->aud === FcmPushGateway::TOKEN_URL;
        });
        Http::assertSent(fn (Request $request): bool => $request->url() === self::SEND_URL
            && $request->hasHeader('Authorization', 'Bearer access-1')
            && $request['message'] === [
                'token' => 'device-token',
                'notification' => ['title' => 'Title', 'body' => 'Body'],
                'data' => ['type' => 'announcement', 'announcement_id' => 'a-1'],
            ]);
    }

    /**
     * @return array<string, array{0: int, 1: array<string, mixed>, 2: PushOutcome, 3: string}>
     */
    public static function failures(): array
    {
        $fcm = fn (string $status, string $code): array => ['error' => [
            'status' => $status,
            'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => $code]],
        ]];

        return [
            'unregistered' => [404, $fcm('NOT_FOUND', 'UNREGISTERED'), PushOutcome::InvalidToken, 'unregistered'],
            'invalid argument' => [400, $fcm('INVALID_ARGUMENT', 'INVALID_ARGUMENT'), PushOutcome::InvalidToken, 'invalid_argument'],
            'sender mismatch' => [403, $fcm('PERMISSION_DENIED', 'SENDER_ID_MISMATCH'), PushOutcome::InvalidToken, 'sender_id_mismatch'],
            'quota' => [429, $fcm('RESOURCE_EXHAUSTED', 'QUOTA_EXCEEDED'), PushOutcome::Transient, 'quota_exceeded'],
            'unavailable' => [503, $fcm('UNAVAILABLE', 'UNAVAILABLE'), PushOutcome::Transient, 'unavailable'],
            'unauthorized' => [401, ['error' => ['status' => 'UNAUTHENTICATED']], PushOutcome::Transient, 'fcm_unauthorized'],
            'apns auth' => [401, $fcm('UNAUTHENTICATED', 'THIRD_PARTY_AUTH_ERROR'), PushOutcome::Transient, 'fcm_unauthorized'],
            'other' => [403, ['error' => ['status' => 'PERMISSION_DENIED']], PushOutcome::Rejected, 'permission_denied'],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('failures')]
    public function test_maps_provider_errors(int $status, array $body, PushOutcome $outcome, string $reason): void
    {
        Http::fake([
            FcmPushGateway::TOKEN_URL => Http::response(['access_token' => 'access-1', 'expires_in' => 3600]),
            self::SEND_URL => Http::response($body, $status),
        ]);

        $result = $this->gateway()->send('device-token', $this->message());

        $this->assertSame($outcome, $result->outcome);
        $this->assertSame($reason, $result->reason);
    }

    /**
     * Token grant status and body, whether the send times out, and the expected outcome.
     *
     * @return array<string, array{0: int, 1: array<string, mixed>, 2: bool, 3: PushOutcome}>
     */
    public static function transportFailures(): array
    {
        return [
            'grant refused' => [400, ['error' => 'invalid_grant'], false, PushOutcome::Rejected],
            'grant unavailable' => [503, [], false, PushOutcome::Transient],
            'send timeout' => [200, ['access_token' => 'access-1'], true, PushOutcome::Transient],
        ];
    }

    /**
     * @param  array<string, mixed>  $grantBody
     */
    #[DataProvider('transportFailures')]
    public function test_network_and_token_grant_failures(int $grantStatus, array $grantBody, bool $sendTimesOut, PushOutcome $outcome): void
    {
        Http::fake([
            FcmPushGateway::TOKEN_URL => Http::response($grantBody, $grantStatus),
            self::SEND_URL => $sendTimesOut
                ? fn () => throw new ConnectionException('timeout')
                : Http::response(['name' => 'unexpected']),
        ]);

        $this->assertSame($outcome, $this->gateway()->send('t', $this->message())->outcome);
    }

    public function test_missing_credentials_file_is_rejected_without_calling_out(): void
    {
        Http::fake();

        $result = (new FcmPushGateway('demo-project', $this->credentialsPath.'-missing'))->send('t', $this->message());

        $this->assertSame(PushOutcome::Rejected, $result->outcome);
        Http::assertNothingSent();
    }

    public function test_is_configured_only_with_project_and_credentials(): void
    {
        $this->assertTrue($this->gateway()->isConfigured());
        $this->assertFalse((new FcmPushGateway('', $this->credentialsPath))->isConfigured());
        $this->assertFalse((new FcmPushGateway('demo-project', ''))->isConfigured());
    }

    private function gateway(): FcmPushGateway
    {
        return new FcmPushGateway('demo-project', $this->credentialsPath);
    }

    private function message(): PushMessage
    {
        return new PushMessage('Title', 'Body', ['type' => 'announcement', 'announcement_id' => 'a-1']);
    }
}
