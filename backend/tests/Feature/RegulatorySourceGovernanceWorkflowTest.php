<?php

namespace Tests\Feature;

use App\Services\Integration\DocumentIntegrationService;
use App\Services\Localization\RegulatorySourceGovernanceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RegulatorySourceGovernanceWorkflowTest extends TestCase
{
    private string $tenantId;

    private string $legalEntityId;

    private array $actors = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantId = (string) Str::uuid();
        $this->legalEntityId = (string) Str::uuid();
        $this->actors = array_map(static fn (): string => (string) Str::uuid(), range(1, 8));

        $admin = DB::connection('pgsql_test_admin');
        $now = now();

        $admin->transaction(function () use ($admin, $now): void {
            $admin->table('tenants')->insert([
                'id' => $this->tenantId,
                'code' => 'REG-'.Str::upper(Str::random(8)),
                'name' => 'Synthetic regulatory workflow tenant',
                'status' => 'ACTIVE',
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($this->actors as $index => $actorId) {
                $admin->table('users')->insert([
                    'id' => $actorId,
                    'name' => 'Regulatory Test Actor '.($index + 1),
                    'email' => 'regulatory-'.Str::lower(Str::random(10)).'@example.test',
                    'password' => Hash::make('regulatory-workflow-test-password'),
                    'status' => 'ACTIVE',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $admin->table('tenant_memberships')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'user_id' => $this->actors[0],
                'membership_role' => 'OWNER',
                'status' => 'ACTIVE',
                'joined_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $admin->table('legal_entities')->insert([
                'id' => $this->legalEntityId,
                'tenant_id' => $this->tenantId,
                'registration_number' => 'REG-TEST-'.Str::upper(Str::random(8)),
                'legal_name' => 'Synthetic Garment Test Entity',
                'legal_form' => 'PRIVATE_COMPANY',
                'country_code' => 'ET',
                'tax_identifier' => 'TEST-'.Str::upper(Str::random(8)),
                'base_currency' => 'ETB',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        config(['filesystems.private_documents_disk' => 'local']);
        Storage::fake('local');
    }

    public function test_regulatory_source_to_activation_requires_eight_distinct_actors_and_hashes_the_decision(): void
    {
        $state = $this->withinTenant(function (): array {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);
            $verification = $this->verifySyntheticSource($service, $version->id, $this->actors[1]);

            $clause = $service->recordClause($this->tenantId, $this->actors[2], $version->id, [
                'clause_reference' => 'TEST-ARTICLE-01',
                'clause_heading' => 'Synthetic test clause',
                'source_page' => 1,
                'paragraph_locator' => 'fixture paragraph 1',
                'excerpt_text' => 'Synthetic clause fixture; it has no statutory meaning or legal effect.',
                'language_code' => 'en',
                'reason' => 'Record a synthetic clause for the workflow integration test.',
            ]);

            $profile = $service->decideApplicability($this->tenantId, $this->actors[3], [
                'profile_code' => 'TEST-APPLICABILITY-001',
                'revision_number' => 1,
                'instrument_version_id' => $version->id,
                'clause_id' => $clause->id,
                'legal_entity_id' => $this->legalEntityId,
                'jurisdiction_code' => 'ET',
                'determination' => 'APPLIES',
                'factual_basis' => ['fixture' => 'synthetic; no statutory conclusion'],
                'basis_summary' => 'Synthetic factual basis used only to test the governance workflow.',
                'effective_from' => '2026-02-01',
            ]);

            $proposal = $service->createProposal($this->tenantId, $this->actors[4], [
                'proposal_code' => 'TEST-REGULATORY-001',
                'proposal_type' => 'NEW_RULE',
                'title' => 'Synthetic regulatory rule proposal',
                'rationale' => 'Test-only proposal; not an Ethiopian legal or tax interpretation.',
                'instrument_version_id' => $version->id,
                'clause_id' => $clause->id,
                'applicability_profile_id' => $profile->id,
                'rule_domain' => 'OTHER',
                'rule_code' => 'TEST-RULE-001',
                'proposed_rule_payload' => ['test_only' => true, 'value' => 'NO_STATUTORY_EFFECT'],
                'effective_from' => '2026-02-01',
                'impact_summary' => 'Synthetic impact used only to verify the proposal control path.',
                'test_vectors' => [['input' => ['fixture' => true], 'expected' => ['test_only' => true]]],
                'impacts' => [[
                    'bounded_context' => 'WP14',
                    'transaction_type' => 'PAYROLL_TEST',
                    'impacted_operation' => 'SYNTHETIC_RULE_EVALUATION',
                    'risk_level' => 'HIGH',
                    'impact_description' => 'Synthetic payroll-context impact; no payroll data or statutory rate is evaluated.',
                ]],
            ]);

            $submitted = $service->submitProposal(
                $this->tenantId,
                $this->actors[4],
                $proposal->id,
                'Submit the synthetic test proposal for independent review.',
            );

            try {
                $service->reviewProposal($this->tenantId, $this->actors[1], $proposal->id, [
                    'decision' => 'ACCEPT',
                    'qualification_code' => 'TEST_REVIEWER',
                    'qualification_reference' => 'SYNTHETIC-REVIEW-001',
                    'source_text_verified' => true,
                    'applicability_verified' => true,
                    'impact_mapping_reviewed' => true,
                    'test_vectors_reviewed' => true,
                    'decision_reason' => 'This actor already performed source verification and must be excluded.',
                ]);
                self::fail('A source verifier must not also perform the professional proposal review.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('reviewer', $exception->errors());
            }

            $review = $service->reviewProposal($this->tenantId, $this->actors[5], $proposal->id, [
                'decision' => 'ACCEPT',
                'qualification_code' => 'TEST_REVIEWER',
                'qualification_reference' => 'SYNTHETIC-REVIEW-002',
                'source_text_verified' => true,
                'applicability_verified' => true,
                'impact_mapping_reviewed' => true,
                'test_vectors_reviewed' => true,
                'decision_reason' => 'All synthetic source, applicability, impact and test-vector checks pass.',
            ]);

            try {
                $service->approveProposal(
                    $this->tenantId,
                    $this->actors[5],
                    $proposal->id,
                    'SYNTHETIC-COMPLIANCE-APPROVAL-INVALID',
                    'This actor already performed professional review and must be excluded.',
                );
                self::fail('A professional reviewer must not also perform compliance approval.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('professional_review', $exception->errors());
            }

            $rule = $service->approveProposal(
                $this->tenantId,
                $this->actors[6],
                $proposal->id,
                'SYNTHETIC-COMPLIANCE-APPROVAL-001',
                'Approve only the synthetic workflow fixture for database integration testing.',
            );

            try {
                $service->activateRule(
                    $this->tenantId,
                    $this->actors[1],
                    $proposal->id,
                    'This actor already verified the source and cannot activate the rule.',
                );
                self::fail('A source verifier must not also perform statutory activation.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('activation', $exception->errors());
            }

            $activatedRule = $service->activateRule(
                $this->tenantId,
                $this->actors[7],
                $proposal->id,
                'Activate only the synthetic fixture to verify the audited transition.',
            );

            $finalProposal = DB::table('regulatory_change_proposals')
                ->where('tenant_id', $this->tenantId)
                ->where('id', $proposal->id)
                ->first();
            $activationEvent = DB::table('regulatory_rule_activation_events')
                ->where('tenant_id', $this->tenantId)
                ->where('statutory_rule_version_id', $activatedRule->id)
                ->first();

            return [
                'verification' => $verification,
                'submitted' => $submitted,
                'review' => $review,
                'approved_rule' => $rule,
                'activated_rule' => $activatedRule,
                'proposal' => $finalProposal,
                'activation_event' => $activationEvent,
                'outbox_count' => DB::table('integration_outbox_events')
                    ->where('tenant_id', $this->tenantId)
                    ->count(),
            ];
        });

        self::assertSame('VERIFIED', $state['verification']->decision);
        self::assertSame('SUBMITTED', $state['submitted']->status);
        self::assertSame('ACCEPT', $state['review']->decision);
        self::assertSame('PROFESSIONAL_APPROVED', $state['approved_rule']->verification_status);
        self::assertSame('APPROVED_FOR_ACTIVATION', $state['approved_rule']->activation_status);
        self::assertSame('ACTIVE', $state['activated_rule']->activation_status);
        self::assertSame('ACTIVATED', $state['proposal']->status);
        self::assertSame($state['activated_rule']->activation_sha256, $state['activation_event']->activation_sha256);
        self::assertSame(64, strlen($state['activation_event']->activation_sha256));
        self::assertSame(8, count(array_unique([
            $this->actors[0],
            $this->actors[1],
            $this->actors[2],
            $this->actors[3],
            $this->actors[4],
            $this->actors[5],
            $this->actors[6],
            $this->actors[7],
        ])));
        self::assertGreaterThanOrEqual(8, $state['outbox_count']);
    }

    public function test_a_later_nonverified_source_decision_supersedes_an_earlier_verified_decision(): void
    {
        $this->withinTenant(function (): void {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);

            $this->verifySyntheticSource($service, $version->id, $this->actors[1], 'VERIFIED');
            $this->verifySyntheticSource($service, $version->id, $this->actors[2], 'NEEDS_REVIEW');

            try {
                $service->recordClause($this->tenantId, $this->actors[3], $version->id, [
                    'clause_reference' => 'TEST-ARTICLE-02',
                    'excerpt_text' => 'This clause must not be accepted after a later review hold.',
                    'language_code' => 'en',
                    'reason' => 'Attempt source transcription after the source has been placed on hold.',
                ]);
                self::fail('A later NEEDS_REVIEW decision must supersede an earlier VERIFIED source decision.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('source_verification', $exception->errors());
            }

            self::assertSame(
                2,
                DB::table('regulatory_source_verifications')
                    ->where('tenant_id', $this->tenantId)
                    ->where('instrument_version_id', $version->id)
                    ->count(),
            );
            self::assertSame(
                0,
                DB::table('regulatory_clauses')
                    ->where('tenant_id', $this->tenantId)
                    ->where('instrument_version_id', $version->id)
                    ->count(),
            );
        });
    }

    private function captureSyntheticSource(RegulatorySourceGovernanceService $service): object
    {
        $bytes = "Synthetic statutory source fixture only.\nNo legal interpretation or statutory value is represented.\n";
        $sourceHash = hash('sha256', $bytes);
        $objectPath = 'tenants/'.$this->tenantId.'/documents/2026/11/'.Str::uuid().'.txt';
        Storage::disk('local')->put($objectPath, $bytes);

        $document = app(DocumentIntegrationService::class)->registerDocument(
            $this->tenantId,
            $this->actors[0],
            [
                'document_code' => 'STAT-SOURCE-'.Str::upper(Str::random(8)),
                'document_type' => 'STATUTORY_SOURCE',
                'original_filename' => 'synthetic-regulatory-source.txt',
                'media_type' => 'text/plain',
                'byte_size' => strlen($bytes),
                'sha256' => $sourceHash,
                'object_storage_reference' => 'local:'.$objectPath,
                'source_channel' => 'UPLOAD',
                'access_classification' => 'CONFIDENTIAL',
            ],
        );

        $authority = $service->createAuthority($this->tenantId, $this->actors[0], [
            'authority_code' => 'TEST-AUTHORITY-001',
            'authority_name' => 'Synthetic Test Authority',
            'authority_level' => 'OTHER',
            'jurisdiction_code' => 'ET',
            'official_website_url' => 'https://laws.example.gov.et',
            'official_domains' => ['example.gov.et'],
            'sector_codes' => ['TEST_ONLY'],
            'source_hierarchy_level' => 1,
            'reason' => 'Create a synthetic authority fixture for workflow testing only.',
        ]);

        return $service->registerInstrument($this->tenantId, $this->actors[0], [
            'authority_id' => $authority->id,
            'instrument_code' => 'TEST-INSTRUMENT-'.Str::upper(Str::random(6)),
            'instrument_type' => 'OTHER',
            'instrument_number' => 'TEST-2026-001-'.Str::upper(Str::random(5)),
            'title' => 'Synthetic regulatory source; not an enacted legal instrument',
            'native_language_code' => 'en',
            'jurisdiction_code' => 'ET',
            'issued_on' => '2026-01-01',
            'published_on' => '2026-01-10',
            'source_document_reference' => $document->id,
            'source_sha256' => $sourceHash,
            'source_url' => 'https://laws.example.gov.et/synthetic-test-source',
            'source_observed_at' => now()->toIso8601String(),
            'effective_from' => '2026-02-01',
            'source_language_code' => 'en',
            'version_note' => 'Synthetic workflow fixture; no legal effect.',
            'reason' => 'Register a synthetic source fixture for the regulatory workflow test.',
        ]);
    }

    private function verifySyntheticSource(
        RegulatorySourceGovernanceService $service,
        string $versionId,
        string $actorId,
        string $decision = 'VERIFIED',
    ): object {
        $verified = $decision === 'VERIFIED';

        return $service->verifySource($this->tenantId, $actorId, $versionId, [
            'decision' => $decision,
            'official_source_confirmed' => $verified,
            'checksum_confirmed' => $verified,
            'metadata_complete' => $verified,
            'qualification_code' => 'TEST_SOURCE_VERIFIER',
            'qualification_reference' => 'SYNTHETIC-SOURCE-VERIFY-'.Str::upper(Str::random(6)),
            'reason' => 'Record a synthetic source verification decision for automated testing.',
        ]);
    }

    private function withinTenant(callable $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

            return $callback();
        });
    }
}
