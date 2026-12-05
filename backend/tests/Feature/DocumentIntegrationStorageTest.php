<?php

namespace Tests\Feature;

use App\Services\Integration\DocumentIntegrationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentIntegrationStorageTest extends TestCase
{
    private string $tenantId;

    private string $actorId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantId = (string) Str::uuid();
        $this->actorId = (string) Str::uuid();
        $admin = DB::connection('pgsql_test_admin');
        $now = now();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'DOC-'.Str::upper(Str::random(8)),
                'name' => 'Document storage test tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('users')->insert([
                'id' => $this->actorId,
                'name' => 'Document Test Actor',
                'email' => 'document-'.Str::lower(Str::random(8)).'@example.test',
                'password' => Hash::make('document-storage-test-password'),
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('tenant_memberships')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'user_id' => $this->actorId,
                'membership_role' => 'OWNER',
                'status' => 'ACTIVE',
                'joined_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        config(['filesystems.private_documents_disk' => 'local']);
        Storage::fake('local');
    }

    public function test_upload_persists_private_object_and_tenant_scoped_metadata(): void
    {
        $service = app(DocumentIntegrationService::class);
        $folder = 'tenants/'.$this->tenantId.'/documents/'.now()->format('Y/m');

        $document = DB::transaction(function () use ($service): object {
            DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

            return $service->storeUploadedFile(
                $this->tenantId,
                $this->actorId,
                UploadedFile::fake()->create('supplier-evidence.txt', 2, 'text/plain'),
                [
                    'document_code' => 'DOC-'.Str::upper(Str::random(8)),
                    'document_type' => 'SUPPLIER_EVIDENCE',
                    'source_channel' => 'UPLOAD',
                    'access_classification' => 'CONFIDENTIAL',
                ],
            );
        });

        self::assertSame($this->tenantId, $document->tenant_id);
        self::assertSame('CONFIDENTIAL', $document->access_classification);
        self::assertStringStartsWith('local:', $document->object_storage_reference);

        $objectPath = substr($document->object_storage_reference, strlen('local:'));
        self::assertTrue(Storage::disk('local')->exists($objectPath));
        self::assertStringStartsWith($folder.'/', $objectPath);
    }

    public function test_statutory_source_upload_uses_server_hash_private_tenant_path_and_verified_bytes(): void
    {
        $service = app(DocumentIntegrationService::class);
        // Use real PDF bytes: UploadedFile::fake()->create() may only report a nominal
        // size for validation and can leave the backing temporary file empty.
        $pdfHeader = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $sourceBytes = $pdfHeader.str_repeat(' ', 4096 - strlen($pdfHeader));
        $temporaryPath = tempnam(sys_get_temp_dir(), 'statutory-source-');
        self::assertIsString($temporaryPath);
        self::assertSame(4096, file_put_contents($temporaryPath, $sourceBytes));
        $file = new UploadedFile($temporaryPath, 'gazette-source.pdf', 'application/pdf', UPLOAD_ERR_OK, true);
        $expectedHash = hash('sha256', $sourceBytes);
        $expectedByteSize = strlen($sourceBytes);

        try {
            $document = DB::transaction(function () use ($service, $file): object {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                return $service->storeUploadedFile(
                    $this->tenantId,
                    $this->actorId,
                    $file,
                    [
                        'document_code' => 'ET-STAT-SOURCE-'.Str::upper(Str::random(12)),
                        'document_type' => 'STATUTORY_SOURCE',
                        'source_channel' => 'UPLOAD',
                        'source_record_type' => 'REGULATORY_SOURCE',
                        'access_classification' => 'RESTRICTED',
                    ],
                );
            });

            self::assertSame('STATUTORY_SOURCE', $document->document_type);
            self::assertSame('RESTRICTED', $document->access_classification);
            self::assertSame('application/pdf', $document->media_type);
            self::assertSame($expectedHash, $document->sha256);
            self::assertSame($expectedByteSize, (int) $document->byte_size);
            self::assertStringStartsWith('local:tenants/'.$this->tenantId.'/documents/', $document->object_storage_reference);
            self::assertStringEndsWith('.pdf', $document->object_storage_reference);

            // Verify that private storage actually retained the uploaded bytes before exercising
            // the service's independent stream-based checksum verification path.
            $objectPath = substr($document->object_storage_reference, strlen('local:'));
            $storedBytesBeforeVerification = Storage::disk('local')->get($objectPath);
            self::assertSame($expectedByteSize, strlen($storedBytesBeforeVerification));
            self::assertSame($expectedHash, hash('sha256', $storedBytesBeforeVerification));

            $verified = DB::transaction(function () use ($service, $document): object {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                return $service->verifyStoredDocumentChecksum($this->tenantId, (string) $document->id);
            });

            self::assertNotNull($verified->checksum_verified_at);
            self::assertSame($document->id, $verified->id);
        } finally {
            @unlink($temporaryPath);
        }
    }

    public function test_checksum_verification_reads_forward_only_storage_stream_without_seeking(): void
    {
        $service = app(DocumentIntegrationService::class);
        $sourceBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $temporaryPath = tempnam(sys_get_temp_dir(), 'forward-only-source-');
        self::assertIsString($temporaryPath);
        self::assertSame(strlen($sourceBytes), file_put_contents($temporaryPath, $sourceBytes));
        $file = new UploadedFile($temporaryPath, 'forward-only-source.pdf', 'application/pdf', UPLOAD_ERR_OK, true);

        try {
            $document = DB::transaction(function () use ($service, $file): object {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                return $service->storeUploadedFile(
                    $this->tenantId,
                    $this->actorId,
                    $file,
                    [
                        'document_code' => 'ET-STAT-SOURCE-'.Str::upper(Str::random(12)),
                        'document_type' => 'STATUTORY_SOURCE',
                        'access_classification' => 'RESTRICTED',
                    ],
                );
            });

            $objectPath = substr((string) $document->object_storage_reference, strlen('local:'));
            // A process pipe is forward-only: fseek() fails with ESPIPE, while
            // hash_update_stream() can consume the bytes from the initial position.
            $stream = popen('printf %s '.escapeshellarg($sourceBytes), 'r');
            self::assertIsResource($stream);

            $disk = \Mockery::mock();
            $disk->shouldReceive('readStream')->once()->with($objectPath)->andReturn($stream);
            Storage::shouldReceive('disk')->once()->with('local')->andReturn($disk);

            $verified = DB::transaction(function () use ($service, $document): object {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                return $service->verifyStoredDocumentChecksum($this->tenantId, (string) $document->id);
            });

            self::assertNotNull($verified->checksum_verified_at);
            self::assertSame(hash('sha256', $sourceBytes), $verified->sha256);
        } finally {
            @unlink($temporaryPath);
        }
    }

    public function test_private_document_storage_does_not_use_client_filename_extension(): void
    {
        $service = app(DocumentIntegrationService::class);
        $document = DB::transaction(function () use ($service): object {
            DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

            return $service->storeUploadedFile(
                $this->tenantId,
                $this->actorId,
                UploadedFile::fake()->create('official-source.php', 2, 'text/plain'),
                [
                    'document_code' => 'ET-STAT-SOURCE-'.Str::upper(Str::random(12)),
                    'document_type' => 'STATUTORY_SOURCE',
                    'access_classification' => 'RESTRICTED',
                ],
            );
        });

        self::assertStringEndsWith('.txt', $document->object_storage_reference);
        self::assertStringNotContainsString('.php', $document->object_storage_reference);
    }

    public function test_uploaded_object_is_removed_when_metadata_registration_fails(): void
    {
        $admin = DB::connection('pgsql_test_admin');
        $now = now();
        $admin->table('document_assets')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->tenantId,
            'document_code' => 'DOC-DUPLICATE',
            'document_type' => 'SUPPLIER_EVIDENCE',
            'original_filename' => 'existing.txt',
            'media_type' => 'text/plain',
            'byte_size' => 1,
            'sha256' => str_repeat('0', 64),
            'object_storage_reference' => 'local:seed/existing.txt',
            'source_channel' => 'UPLOAD',
            'classification_status' => 'PENDING',
            'access_classification' => 'BUSINESS',
            'uploaded_by' => $this->actorId,
            'uploaded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = app(DocumentIntegrationService::class);
        $prefix = 'tenants/'.$this->tenantId.'/documents';

        try {
            DB::transaction(function () use ($service): void {
                DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

                $service->storeUploadedFile(
                    $this->tenantId,
                    $this->actorId,
                    UploadedFile::fake()->create('duplicate-evidence.txt', 2, 'text/plain'),
                    [
                        'document_code' => 'DOC-DUPLICATE',
                        'document_type' => 'SUPPLIER_EVIDENCE',
                        'source_channel' => 'UPLOAD',
                    ],
                );
            });

            self::fail('Duplicate document metadata must be rejected.');
        } catch (QueryException) {
            // The metadata insert failed; the service must compensate the object write.
        }

        self::assertSame([], Storage::disk('local')->allFiles($prefix));
        self::assertSame(
            1,
            $admin->table('document_assets')
                ->where('tenant_id', $this->tenantId)
                ->where('document_code', 'DOC-DUPLICATE')
                ->count(),
        );
    }
}
