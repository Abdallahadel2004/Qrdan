<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Farmer;
use App\Models\Sector;
use App\Models\SensorData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmartWheatApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_farmer_with_uuid_can_login_fetch_profile_and_logout(): void
    {
        $loginResponse = $this->postJson('/api/farmers/login', [
            'login_code' => 'ABC123',
        ]);

        $loginResponse->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['token']);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/farmer/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Test Farmer')
            ->assertJsonPath('data.phone', '01012345678');

        $this->withToken($token)
            ->postJson('/api/farmers/logout')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_iot_sensor_ingestion_handles_nullable_fields_and_generates_alerts(): void
    {
        config(['services.iot.api_key' => 'test-iot-secret']);

        $sector = Sector::firstOrFail();

        // Missing API key should be rejected
        $this->postJson('/api/sensor-data/receive', [
            'sectors' => [['internal_id' => $sector->internal_id]],
        ])->assertUnauthorized();

        // Valid API key with partial nullable telemetry succeeds
        $this->withHeader('X-API-Key', 'test-iot-secret')
            ->postJson('/api/sensor-data/receive', [
                'sectors' => [
                    [
                        'internal_id' => $sector->internal_id,
                        'temperature' => 20,
                        'soil_humidity' => 20,
                        'nitrogen' => 1,
                    ],
                ],
            ])
            ->assertCreated();

        $this->assertGreaterThan(0, Alert::where('sector_id', $sector->id)->count());
    }

    public function test_sensor_camera_handles_healthy_and_disease_responses(): void
    {
        Storage::fake('public');

        $sector = Sector::firstOrFail();
        $sector->update(['planting_date' => now()->subDays(75)]); // ~2.5 months -> early rust stage

        $fakeImageBase64 = base64_encode('fake-image-bytes');

        Http::fake([
            '*' => Http::sequence()
                ->push(['disease_name' => 'healthy_wheat', 'confidence' => 0.95], 200)
                ->push(['disease_name' => 'rust', 'confidence' => 0.91], 200)
                ->push(['disease_name' => 'unknown', 'confidence' => 0.30], 200),
        ]);

        // 1. Healthy wheat
        $this->postJson('/api/sensor/camera/upload', [
            'internal_id' => $sector->internal_id,
            'image_base64' => $fakeImageBase64,
        ])->assertCreated();

        // 2. Rust detected -> stage & treatment resolved
        $this->postJson('/api/sensor/camera/upload', [
            'internal_id' => $sector->internal_id,
            'image_base64' => $fakeImageBase64,
        ])
            ->assertCreated()
            ->assertJsonPath('disease_name', 'rust')
            ->assertJsonStructure(['solution', 'stage']);

        // 3. Unclear photo -> unknown
        $this->postJson('/api/sensor/camera/upload', [
            'internal_id' => $sector->internal_id,
            'image_base64' => $fakeImageBase64,
        ])
            ->assertOk()
            ->assertJsonPath('sector_internal_id', $sector->internal_id);
    }

    public function test_phone_camera_strips_data_uri_and_enforces_sector_ownership(): void
    {
        Storage::fake('public');

        $owner = Farmer::where('login_code', 'ABC123')->firstOrFail();
        $sector = $owner->sectors()->firstOrFail();
        $sector->update(['planting_date' => now()->subDays(75)]);

        $ownerToken = $owner->createToken('auth_token')->plainTextToken;
        $dataUri = 'data:image/jpeg;base64,' . base64_encode('fake-phone-photo');

        Http::fake([
            '*' => Http::response(['disease_name' => 'healthy_wheat', 'confidence' => 0.96], 200),
        ]);

        $this->withToken($ownerToken)
            ->postJson('/api/phone-camera/upload', [
                'sector_internal_id' => $sector->internal_id,
                'image' => $dataUri,
            ])
            ->assertOk()
            ->assertJsonStructure(['images_today', 'remaining_today']);

        // Reset in-memory auth guard cache before authenticating as another farmer in the same test
        $this->app['auth']->forgetGuards();

        // Another farmer must be denied
        $otherFarmer = Farmer::create([
            'name' => 'Other Farmer',
            'national_id' => '98765432109876',
            'phone' => '01099998888',
            'login_code' => 'XYZ999',
        ]);
        $otherToken = $otherFarmer->createToken('auth_token')->plainTextToken;

        $this->withToken($otherToken)
            ->postJson('/api/phone-camera/upload', [
                'sector_internal_id' => $sector->internal_id,
                'image' => $dataUri,
            ])
            ->assertNotFound();
    }

    public function test_sector_nutrients_report_aggregates_and_blocks_idor(): void
    {
        $owner = Farmer::where('login_code', 'ABC123')->firstOrFail();
        $sector = $owner->sectors()->firstOrFail();

        SensorData::create([
            'sector_id' => $sector->id,
            'farmer_id' => $owner->id,
            'temperature' => 22,
            'humidity' => 55,
            'soil_humidity' => 65,
            'nitrogen' => 10,
            'phosphorus' => 4,
            'potassium' => 6,
            'recorded_at' => now(),
        ]);

        $ownerToken = $owner->createToken('auth_token')->plainTextToken;

        $this->withToken($ownerToken)
            ->getJson("/api/sectors/{$sector->internal_id}/nutrients-report")
            ->assertOk()
            ->assertJsonPath('weekly.nitrogen', 50)
            ->assertJsonPath('weekly.phosphorus', 20)
            ->assertJsonPath('weekly.potassium', 30);

        // Reset in-memory auth guard cache before authenticating as another farmer in the same test
        $this->app['auth']->forgetGuards();

        $otherFarmer = Farmer::create([
            'name' => 'Unauthorized Farmer',
            'national_id' => '11112222333344',
            'phone' => '01088887777',
            'login_code' => 'DENY01',
        ]);
        $otherToken = $otherFarmer->createToken('auth_token')->plainTextToken;

        $this->withToken($otherToken)
            ->getJson("/api/sectors/{$sector->internal_id}/nutrients-report")
            ->assertNotFound();
    }
}
