<?php

namespace Tests\Feature;

use App\Services\Finance\FinanceControlService;
use App\Services\Integration\DocumentIntegrationService;
use App\Services\Localization\OfficialSourceUrlPolicy;
use App\Services\Localization\RegulatorySourceGovernanceService;
use App\Services\Localization\RegulatorySourceMonitorService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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
        $this->actors = array_map(static fn (): string => (string) Str::uuid(), range(1, 9));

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

    public function test_ethiopia_authority_catalogue_is_versioned_source_pinned_and_discovery_only(): void
    {
        $catalogue = $this->withinTenant(function (): array {
            return app(RegulatorySourceGovernanceService::class)->authorityCatalogue($this->tenantId);
        });

        self::assertSame('ET-AUTHORITY-DISCOVERY', $catalogue['catalogue_id']);
        self::assertSame('1.0.0', $catalogue['catalogue_version']);
        self::assertSame('DISCOVERY_ONLY', $catalogue['status']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $catalogue['catalogue_sha256']);
        self::assertCount(11, $catalogue['authorities']);
        self::assertCount(14, $catalogue['sectors']);
        self::assertSame('769dd9b48cf95994ae9a2e9cbe8374dff946dbfd', $catalogue['source_files'][0]['git_blob_sha1']);
        self::assertSame('63842bbcf94086a5765fd44f5cecef0a98d18d74', $catalogue['source_files'][1]['git_blob_sha1']);
        self::assertFalse($catalogue['import_policy']['statutory_activation']);
        self::assertFalse($catalogue['import_policy']['statutory_rules_created']);
        self::assertSame('DESIGNATED_AUTHORITY_UNNAMED', $catalogue['sectors'][11]['resolution_state']);
        self::assertFalse($catalogue['unresolved_scope'][0]['importable']);
        self::assertSame('NOT_IMPORTED', $catalogue['authorities'][0]['tenant_import_status']);
    }

    public function test_selected_authority_catalogue_import_is_idempotent_and_appends_audit_and_outbox_evidence(): void
    {
        $state = $this->withinTenant(function (): array {
            $service = app(RegulatorySourceGovernanceService::class);
            $reason = 'Import the selected source-directory authority into this tenant registry for governed legal-source discovery.';
            $first = $service->importAuthorityCatalogue(
                $this->tenantId,
                $this->actors[0],
                ['ET-MOR'],
                '1.0.0',
                $reason,
            );
            $authority = DB::table('regulatory_authorities')
                ->where('tenant_id', $this->tenantId)
                ->where('authority_code', 'ET-MOR')
                ->first();
            self::assertNotNull($authority);

            $eventKey = 'ET-AUTHORITY-IMPORT:ET-AUTHORITY-DISCOVERY:1.0.0:ET-MOR';
            $eventCountAfterFirst = DB::table('integration_outbox_events')
                ->where('tenant_id', $this->tenantId)
                ->where('event_key', $eventKey)
                ->count();
            $auditCountAfterFirst = DB::table('audit_events')
                ->where('tenant_id', $this->tenantId)
                ->where('action', 'REGULATORY_AUTHORITY_CATALOGUE_IMPORTED')
                ->where('object_id', $authority->id)
                ->count();

            $second = $service->importAuthorityCatalogue(
                $this->tenantId,
                $this->actors[0],
                ['ET-MOR'],
                '1.0.0',
                $reason,
            );
            $eventCountAfterReplay = DB::table('integration_outbox_events')
                ->where('tenant_id', $this->tenantId)
                ->where('event_key', $eventKey)
                ->count();
            $auditCountAfterReplay = DB::table('audit_events')
                ->where('tenant_id', $this->tenantId)
                ->where('action', 'REGULATORY_AUTHORITY_CATALOGUE_IMPORTED')
                ->where('object_id', $authority->id)
                ->count();
            $payload = json_decode((string) DB::table('integration_outbox_events')
                ->where('tenant_id', $this->tenantId)
                ->where('event_key', $eventKey)
                ->value('payload'), true) ?: [];

            return [
                'first' => $first,
                'second' => $second,
                'authority_count' => DB::table('regulatory_authorities')
                    ->where('tenant_id', $this->tenantId)
                    ->where('authority_code', 'ET-MOR')
                    ->count(),
                'event_count_first' => $eventCountAfterFirst,
                'event_count_replay' => $eventCountAfterReplay,
                'audit_count_first' => $auditCountAfterFirst,
                'audit_count_replay' => $auditCountAfterReplay,
                'event_attributes' => $payload['attributes'] ?? [],
            ];
        });

        self::assertSame(1, $state['first']['imported_count']);
        self::assertSame('IMPORTED', $state['first']['results'][0]['status']);
        self::assertSame(1, $state['second']['already_imported_count']);
        self::assertSame('ALREADY_IMPORTED', $state['second']['results'][0]['status']);
        self::assertSame(1, $state['authority_count']);
        self::assertSame(1, $state['event_count_first']);
        self::assertSame(1, $state['event_count_replay']);
        self::assertSame(1, $state['audit_count_first']);
        self::assertSame(1, $state['audit_count_replay']);
        self::assertSame('ET-MOR', $state['event_attributes']['authority_code']);
        self::assertFalse($state['event_attributes']['rule_seeded']);
        self::assertFalse($state['event_attributes']['statutory_activation']);
    }

    public function test_authority_catalogue_import_rejects_unknown_codes_and_stale_versions(): void
    {
        $this->withinTenant(function (): void {
            $service = app(RegulatorySourceGovernanceService::class);

            try {
                $service->importAuthorityCatalogue(
                    $this->tenantId,
                    $this->actors[0],
                    ['ET-NOT-IN-CATALOGUE'],
                    '1.0.0',
                    'Reject unregistered codes without creating an authority record.',
                );
                self::fail('Unknown authority codes must be rejected.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('authority_codes', $exception->errors());
            }

            try {
                $service->importAuthorityCatalogue(
                    $this->tenantId,
                    $this->actors[0],
                    ['ET-MOR'],
                    '0.9.0',
                    'Reject stale catalogue versions before importing a tenant authority.',
                );
                self::fail('Stale catalogue versions must be rejected.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('catalogue_version', $exception->errors());
            }

            self::assertSame(0, DB::table('regulatory_authorities')->where('tenant_id', $this->tenantId)->count());
        });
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

            // Equal wall-clock timestamps must still have a deterministic append order.
            Carbon::setTestNow('2026-11-30 12:00:00 UTC');
            try {
                $this->verifySyntheticSource($service, $version->id, $this->actors[1], 'VERIFIED');
                $this->verifySyntheticSource($service, $version->id, $this->actors[2], 'NEEDS_REVIEW');
            } finally {
                Carbon::setTestNow();
            }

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

            $verifications = DB::table('regulatory_source_verifications')
                ->where('tenant_id', $this->tenantId)
                ->where('instrument_version_id', $version->id)
                ->orderBy('verification_sequence')
                ->get();

            self::assertSame(2, $verifications->count());
            self::assertSame(
                [1, 2],
                $verifications->pluck('verification_sequence')->map(static fn ($value): int => (int) $value)->all(),
            );
            self::assertSame('NEEDS_REVIEW', $verifications->last()->decision);
            self::assertSame($verifications->first()->verified_at, $verifications->last()->verified_at);
            self::assertSame(
                0,
                DB::table('regulatory_clauses')
                    ->where('tenant_id', $this->tenantId)
                    ->where('instrument_version_id', $version->id)
                    ->count(),
            );
        });
    }

    public function test_wp02_approved_rules_feed_wp14_payroll_draft_only_for_the_same_entity_and_period(): void
    {
        $state = $this->withinTenant(function (): array {
            $service = app(RegulatorySourceGovernanceService::class);
            $opinionBytes = "Synthetic tax-base opinion fixture only.\nNo Ethiopian legal conclusion or rate is represented.\n";
            $opinionHash = hash('sha256', $opinionBytes);
            $opinion = $this->registerSyntheticDocument(
                $this->actors[0],
                'LEGAL_OPINION',
                'synthetic-tax-base-opinion.txt',
                $opinionBytes,
            );
            app(DocumentIntegrationService::class)->verifyStoredDocumentChecksum($this->tenantId, $opinion->id);

            $incomeTaxRule = $this->createActivatedSyntheticPayrollRule($service, 'INCOME_TAX', [
                'tax_base_method' => 'TAXABLE_GROSS',
                'rounding_method' => 'HALF_UP',
                'monthly_tax_bands' => [[
                    'lower' => '0.00',
                    'upper' => null,
                    'rate_basis_points' => 0,
                ]],
                'tax_base_decision' => [
                    'status' => 'APPROVED',
                    'approved_method' => 'TAXABLE_GROSS',
                    'opinion_reference' => 'SYNTHETIC-OPINION-ONLY',
                    'reviewer_qualification' => 'Synthetic independent review fixture',
                    'reviewer_user_id' => $this->actors[6],
                    'reviewer_registration_reference' => 'SYNTHETIC-REGISTRATION-ONLY',
                    'opinion_document_reference' => 'SYNTHETIC-OPINION-ONLY',
                    'opinion_document_storage_reference' => $opinion->id,
                    'opinion_sha256' => $opinionHash,
                    'independence_confirmed' => true,
                    'reviewed_at' => now()->toIso8601String(),
                    'article_references' => ['SYNTHETIC-ARTICLE-ONLY'],
                ],
                'supporting_sources' => [],
            ]);

            $pensionRule = $this->createActivatedSyntheticPayrollRule($service, 'PENSION', [
                'salary_basis' => 'REGULAR_HOURS_MONTHLY_SALARY',
                'rounding_method' => 'HALF_UP',
                'employee_rate_basis_points' => 0,
                'employer_rate_basis_points' => 0,
                'supporting_sources' => [],
            ]);

            $draft = app(FinanceControlService::class)->createPayrollDraft(
                $this->tenantId,
                $this->actors[8],
                [
                    'legal_entity_id' => $this->legalEntityId,
                    'jurisdiction_code' => 'ETH',
                    'period_start' => '2026-11-01',
                    'period_end' => '2026-11-30',
                    'payroll_run_code' => 'SYNTHETIC-WP02-WP14-'.Str::upper(Str::random(8)),
                    'currency' => 'ETB',
                    'statutory_rule_ids' => [$incomeTaxRule->id, $pensionRule->id],
                    'calculation_snapshot' => ['fixture' => 'synthetic; no calculation or statutory result'],
                ],
            );

            $ruleSet = json_decode((string) $draft->statutory_rule_set, true, 512, JSON_THROW_ON_ERROR);
            $profileEntityIds = array_map(
                fn (array $rule): mixed => DB::table('regulatory_applicability_profiles')
                    ->where('tenant_id', $this->tenantId)
                    ->where('id', $rule['applicability_profile_id'])
                    ->value('legal_entity_id'),
                $ruleSet,
            );

            return [
                'draft' => $draft,
                'rule_set' => $ruleSet,
                'profile_entity_ids' => $profileEntityIds,
            ];
        });

        self::assertSame('DRAFT', $state['draft']->status);
        self::assertSame('REQUIRED', $state['draft']->legal_review_status);
        self::assertCount(2, $state['rule_set']);
        self::assertEqualsCanonicalizing(['INCOME_TAX', 'PENSION'], array_column($state['rule_set'], 'rule_domain'));
        foreach ($state['rule_set'] as $rule) {
            self::assertSame('ETH', $rule['jurisdiction_code']);
            self::assertSame('ACTIVE', $rule['activation_status']);
            self::assertSame('PROFESSIONAL_APPROVED', $rule['verification_status']);
            self::assertSame(64, strlen($rule['activation_sha256']));
        }
        self::assertSame([$this->legalEntityId, $this->legalEntityId], $state['profile_entity_ids']);

        self::assertSame(0, DB::table('payroll_run_lines')
            ->where('tenant_id', $this->tenantId)
            ->where('payroll_run_draft_id', $state['draft']->id)
            ->count());
        self::assertSame(0, DB::table('regulatory_transaction_rule_snapshots')
            ->where('tenant_id', $this->tenantId)
            ->where('transaction_domain', 'PAYROLL')
            ->where('transaction_type', 'PAYROLL_RUN_LINE')
            ->count());
    }

    private function createActivatedSyntheticPayrollRule(
        RegulatorySourceGovernanceService $service,
        string $domain,
        array $payrollPayload,
    ): object {
        $sourceBytes = "Synthetic {$domain} source fixture only.\nNo Ethiopian law, statutory rate or legal interpretation is represented.\n";
        $source = $this->registerSyntheticDocument(
            $this->actors[0],
            'STATUTORY_SOURCE',
            'synthetic-'.strtolower($domain).'-source.txt',
            $sourceBytes,
        );
        $suffix = Str::upper(Str::random(8));
        $authority = $service->createAuthority($this->tenantId, $this->actors[0], [
            'authority_code' => 'TEST-'.$domain.'-'.$suffix,
            'authority_name' => 'Synthetic '.$domain.' Test Authority',
            'authority_level' => 'OTHER',
            'jurisdiction_code' => 'ETH',
            'official_website_url' => 'https://laws.example.gov.et',
            'official_domains' => ['example.gov.et'],
            'sector_codes' => ['TEST_ONLY'],
            'source_hierarchy_level' => 1,
            'reason' => 'Create a synthetic test authority only; not an assertion about an Ethiopian regulator.',
        ]);
        $version = $service->registerInstrument($this->tenantId, $this->actors[0], [
            'authority_id' => $authority->id,
            'instrument_code' => 'TEST-'.$domain.'-'.$suffix,
            'instrument_type' => 'OTHER',
            'instrument_number' => 'SYNTHETIC-'.$domain.'-'.$suffix,
            'title' => 'Synthetic '.$domain.' source; no legal effect',
            'native_language_code' => 'en',
            'jurisdiction_code' => 'ETH',
            'issued_on' => '2026-01-01',
            'published_on' => '2026-01-10',
            'source_document_reference' => $source->id,
            'source_sha256' => hash('sha256', $sourceBytes),
            'source_url' => 'https://laws.example.gov.et/synthetic/'.$suffix,
            'source_observed_at' => now()->toIso8601String(),
            'effective_from' => '2026-02-01',
            'source_language_code' => 'en',
            'version_note' => 'Synthetic source fixture; no legal effect.',
            'reason' => 'Register a synthetic source solely to test WP-02 to WP-14 data integration.',
        ]);
        $this->verifySyntheticSource($service, $version->id, $this->actors[1]);

        $clause = $service->recordClause($this->tenantId, $this->actors[2], $version->id, [
            'clause_reference' => 'SYNTHETIC-'.$domain.'-'.$suffix,
            'clause_heading' => 'Synthetic payroll clause',
            'source_page' => 1,
            'paragraph_locator' => 'synthetic fixture',
            'excerpt_text' => 'Synthetic payroll source clause with no statutory meaning.',
            'language_code' => 'en',
            'reason' => 'Record a synthetic clause fixture for integration testing only.',
        ]);
        $profile = $service->decideApplicability($this->tenantId, $this->actors[3], [
            'profile_code' => 'SYNTHETIC-'.$domain.'-'.$suffix,
            'revision_number' => 1,
            'instrument_version_id' => $version->id,
            'clause_id' => $clause->id,
            'legal_entity_id' => $this->legalEntityId,
            'jurisdiction_code' => 'ETH',
            'determination' => 'APPLIES',
            'factual_basis' => ['fixture' => 'synthetic applicability only'],
            'basis_summary' => 'Synthetic entity applicability fixture with no legal effect.',
            'effective_from' => '2026-02-01',
        ]);
        $proposal = $service->createProposal($this->tenantId, $this->actors[4], [
            'proposal_code' => 'SYNTHETIC-'.$domain.'-'.$suffix,
            'proposal_type' => 'NEW_RULE',
            'title' => 'Synthetic '.$domain.' payroll rule proposal',
            'rationale' => 'Test-only rule proposal; no Ethiopian statutory conclusion is represented.',
            'instrument_version_id' => $version->id,
            'clause_id' => $clause->id,
            'applicability_profile_id' => $profile->id,
            'rule_domain' => $domain,
            'rule_code' => 'SYNTHETIC-'.$domain.'-'.$suffix,
            'proposed_rule_payload' => [
                'test_only' => true,
                'payroll' => $payrollPayload,
            ],
            'effective_from' => '2026-02-01',
            'impact_summary' => 'Synthetic WP-14 payroll integration impact only.',
            'test_vectors' => [[
                'input' => ['synthetic' => true],
                'expected' => ['synthetic' => true],
            ]],
            'impacts' => [[
                'bounded_context' => 'WP14',
                'transaction_type' => 'PAYROLL_DRAFT',
                'impacted_operation' => 'APPROVED_RULE_SELECTION',
                'risk_level' => 'HIGH',
                'impact_description' => 'Synthetic cross-package impact record; no payroll calculation is run.',
            ]],
        ]);
        $service->submitProposal(
            $this->tenantId,
            $this->actors[4],
            $proposal->id,
            'Submit synthetic '.$domain.' proposal for independent test review.',
        );
        $service->reviewProposal($this->tenantId, $this->actors[5], $proposal->id, [
            'decision' => 'ACCEPT',
            'qualification_code' => 'SYNTHETIC-REVIEWER',
            'qualification_reference' => 'SYNTHETIC-REVIEW-'.$suffix,
            'source_text_verified' => true,
            'applicability_verified' => true,
            'impact_mapping_reviewed' => true,
            'test_vectors_reviewed' => true,
            'decision_reason' => 'Accept synthetic fixture for automated cross-package test only.',
        ]);
        $service->approveProposal(
            $this->tenantId,
            $this->actors[6],
            $proposal->id,
            'SYNTHETIC-COMPLIANCE-'.$suffix,
            'Compliance approval for synthetic integration test only; no live legal effect.',
        );

        return $service->activateRule(
            $this->tenantId,
            $this->actors[7],
            $proposal->id,
            'Activate synthetic test fixture only; no live legal or payroll effect.',
        );
    }

    private function registerSyntheticDocument(
        string $actorId,
        string $documentType,
        string $filename,
        string $bytes,
    ): object {
        $objectPath = 'tenants/'.$this->tenantId.'/documents/2026/11/'.Str::uuid().'.txt';
        Storage::disk('local')->put($objectPath, $bytes);

        return app(DocumentIntegrationService::class)->registerDocument(
            $this->tenantId,
            $actorId,
            [
                'document_code' => 'SYNTHETIC-'.Str::upper(Str::random(10)),
                'document_type' => $documentType,
                'original_filename' => $filename,
                'media_type' => 'text/plain',
                'byte_size' => strlen($bytes),
                'sha256' => hash('sha256', $bytes),
                'object_storage_reference' => 'local:'.$objectPath,
                'source_channel' => 'UPLOAD',
                'access_classification' => 'CONFIDENTIAL',
            ],
        );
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

    public function test_official_source_monitor_records_baseline_and_holds_changed_bytes_for_review(): void
    {
        $versionId = $this->withinTenant(function (): string {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);

            $configured = $service->configureSourceMonitor(
                $this->tenantId,
                $this->actors[0],
                (string) $version->instrument_id,
                (string) $version->id,
                [
                    'enabled' => true,
                    'interval_hours' => 24,
                    'reason' => 'Monitor the registered official source for a later published amendment.',
                ],
            );

            self::assertSame('ACTIVE', $configured['monitor']->monitor_status);

            return (string) $version->id;
        });

        Http::fake([
            'laws.example.gov.et/*' => Http::sequence()
                ->push('synthetic official source baseline bytes', 200, ['ETag' => '"source-v1"'])
                ->push('synthetic changed official source bytes', 200, ['ETag' => '"source-v2"']),
        ]);

        $monitor = app(RegulatorySourceMonitorService::class);
        $first = $monitor->runDue($this->tenantId);
        self::assertSame(1, $first['checked']);
        self::assertSame(1, $first['baselined']);

        $this->withinTenant(function () use ($versionId): void {
            DB::table('regulatory_source_monitors')
                ->where('tenant_id', $this->tenantId)
                ->where('instrument_version_id', $versionId)
                ->update(['next_check_at' => now()->subMinute()]);
        });

        $second = $monitor->runDue($this->tenantId);
        self::assertSame(1, $second['checked']);
        self::assertSame(1, $second['changed']);

        $state = $this->withinTenant(function () use ($versionId): array {
            $watch = DB::table('regulatory_source_monitors')
                ->where('tenant_id', $this->tenantId)
                ->where('instrument_version_id', $versionId)
                ->first();
            $observations = DB::table('regulatory_source_monitor_observations')
                ->where('tenant_id', $this->tenantId)
                ->where('monitor_id', $watch->id)
                ->orderBy('observation_sequence')
                ->get();

            return [
                'watch' => $watch,
                'observations' => $observations,
                'events' => DB::table('integration_outbox_events')
                    ->where('tenant_id', $this->tenantId)
                    ->where('aggregate_type', 'REGULATORY_SOURCE_MONITOR')
                    ->where('aggregate_id', $watch->id)
                    ->whereIn('event_type', ['RegulatorySourceMonitorChangeDetected.v1'])
                    ->orderBy('created_at')
                    ->get(),
                'rule_count' => DB::table('statutory_rule_versions')
                    ->where('tenant_id', $this->tenantId)
                    ->where('instrument_version_id', $versionId)
                    ->count(),
            ];
        });

        self::assertSame('REVIEW_REQUIRED', $state['watch']->monitor_status);
        self::assertSame('CHANGED', $state['watch']->last_observation_outcome);
        self::assertNotNull($state['watch']->change_detected_at);
        self::assertNull($state['watch']->next_check_at);
        self::assertCount(2, $state['observations']);
        self::assertSame('BASELINED', $state['observations'][0]->outcome);
        self::assertSame('CHANGED', $state['observations'][1]->outcome);
        self::assertNotSame($state['observations'][0]->response_sha256, $state['observations'][1]->response_sha256);
        self::assertSame(0, $state['rule_count']);
        self::assertCount(1, $state['events']);
        self::assertSame('RegulatorySourceMonitorChangeDetected.v1', $state['events'][0]->event_type);
        self::assertSame('PENDING', $state['events'][0]->status);
        $eventPayload = json_decode((string) $state['events'][0]->payload, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame((string) $state['observations'][1]->id, $eventPayload['attributes']['observation_id']);
        self::assertSame($state['observations'][0]->response_sha256, $eventPayload['attributes']['previous_response_sha256']);
        self::assertSame($state['observations'][1]->response_sha256, $eventPayload['attributes']['response_sha256']);
        self::assertFalse($eventPayload['attributes']['automatic_rule_update']);
        self::assertFalse($eventPayload['attributes']['automatic_statutory_activation']);
    }

    public function test_official_source_monitor_publishes_failure_and_recovery_events_once(): void
    {
        $versionId = $this->withinTenant(function (): string {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);
            $service->configureSourceMonitor(
                $this->tenantId,
                $this->actors[0],
                (string) $version->instrument_id,
                (string) $version->id,
                [
                    'enabled' => true,
                    'interval_hours' => 24,
                    'reason' => 'Publish durable operational incidents for source failures and recovery.',
                ],
            );

            return (string) $version->id;
        });

        Http::fake([
            'laws.example.gov.et/*' => Http::sequence()
                ->push('temporary official source outage', 503)
                ->push('temporary official source outage continues', 503)
                ->push('official source restored with baseline bytes', 200, ['ETag' => '"source-restored"']),
        ]);

        $monitor = app(RegulatorySourceMonitorService::class);
        $first = $monitor->runDue($this->tenantId);
        self::assertSame(1, $first['unavailable']);

        foreach ([1, 2] as $_) {
            $this->withinTenant(function () use ($versionId): void {
                DB::table('regulatory_source_monitors')
                    ->where('tenant_id', $this->tenantId)
                    ->where('instrument_version_id', $versionId)
                    ->update(['next_check_at' => now()->subMinute()]);
            });
            $monitor->runDue($this->tenantId);
        }

        $result = $this->withinTenant(function () use ($versionId): array {
            $watch = DB::table('regulatory_source_monitors')
                ->where('tenant_id', $this->tenantId)
                ->where('instrument_version_id', $versionId)
                ->first();
            $observations = DB::table('regulatory_source_monitor_observations')
                ->where('tenant_id', $this->tenantId)
                ->where('monitor_id', $watch->id)
                ->orderBy('observation_sequence')
                ->get();
            $events = DB::table('integration_outbox_events')
                ->where('tenant_id', $this->tenantId)
                ->where('aggregate_type', 'REGULATORY_SOURCE_MONITOR')
                ->where('aggregate_id', $watch->id)
                ->whereIn('event_type', [
                    'RegulatorySourceMonitorFailureStarted.v1',
                    'RegulatorySourceMonitorRecovered.v1',
                    'RegulatorySourceMonitorChangeDetected.v1',
                ])
                ->orderBy('created_at')
                ->get();

            return ['watch' => $watch, 'observations' => $observations, 'events' => $events];
        });

        self::assertSame(0, (int) $result['watch']->consecutive_failures);
        self::assertCount(3, $result['observations']);
        self::assertSame(['UNAVAILABLE', 'UNAVAILABLE', 'BASELINED'], $result['observations']->pluck('outcome')->all());
        self::assertCount(2, $result['events']);
        self::assertSame(
            ['RegulatorySourceMonitorFailureStarted.v1', 'RegulatorySourceMonitorRecovered.v1'],
            $result['events']->pluck('event_type')->all(),
        );

        $failurePayload = json_decode((string) $result['events'][0]->payload, true, 512, JSON_THROW_ON_ERROR);
        $recoveryPayload = json_decode((string) $result['events'][1]->payload, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(1, $failurePayload['attributes']['consecutive_failures']);
        self::assertSame(2, $recoveryPayload['attributes']['recovered_after_consecutive_failures']);
        self::assertSame((string) $result['observations'][2]->id, $recoveryPayload['attributes']['observation_id']);
    }

    public function test_official_source_monitor_does_not_follow_redirects(): void
    {
        $versionId = $this->withinTenant(function (): string {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);
            $service->configureSourceMonitor(
                $this->tenantId,
                $this->actors[0],
                (string) $version->instrument_id,
                (string) $version->id,
                [
                    'enabled' => true,
                    'interval_hours' => 24,
                    'reason' => 'Validate redirect refusal for the official source monitoring path.',
                ],
            );

            return (string) $version->id;
        });

        Http::fake([
            'laws.example.gov.et/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/private-metadata']),
            '127.0.0.1/*' => Http::response('must never be requested', 200),
        ]);

        $summary = app(RegulatorySourceMonitorService::class)->runDue($this->tenantId);
        self::assertSame(1, $summary['checked']);
        self::assertSame(1, $summary['errors']);
        Http::assertSentCount(1);

        $observation = $this->withinTenant(function () use ($versionId): object {
            $watch = DB::table('regulatory_source_monitors')
                ->where('tenant_id', $this->tenantId)
                ->where('instrument_version_id', $versionId)
                ->first();

            return DB::table('regulatory_source_monitor_observations')
                ->where('tenant_id', $this->tenantId)
                ->where('monitor_id', $watch->id)
                ->first();
        });

        self::assertSame('ERROR', $observation->outcome);
        self::assertSame('REDIRECT_BLOCKED', $observation->error_code);
    }

    public function test_official_source_url_policy_rejects_credentials_custom_ports_ip_literals_and_unlisted_domains(): void
    {
        $policy = app(OfficialSourceUrlPolicy::class);
        $allowedDomains = ['laws.example.gov.et'];

        $invalid = [
            ['https://researcher:secret@laws.example.gov.et/source.pdf', $allowedDomains],
            ['https://laws.example.gov.et:8443/source.pdf', $allowedDomains],
            ['https://127.0.0.1/source.pdf', ['127.0.0.1']],
            ['https://[::1]/source.pdf', ['::1']],
            ['https://laws.example.gov.et.evil.test/source.pdf', $allowedDomains],
            ['http://laws.example.gov.et/source.pdf', $allowedDomains],
            ['https://localhost/source.pdf', ['localhost']],
        ];

        foreach ($invalid as [$url, $domains]) {
            try {
                $policy->assertAllowed($url, $domains);
                self::fail('An unsafe or non-allowlisted source URL was accepted: '.$url);
            } catch (\RuntimeException) {
                self::assertTrue(true);
            }
        }

        // Explicit HTTPS and the same official registrable domain may include
        // a known authority subdomain, query parameters or a clause fragment.
        $policy->assertAllowed(
            'https://www.laws.example.gov.et/gazette.pdf?edition=2026#article-7',
            $allowedDomains,
        );
        $policy->assertAllowed(
            'https://laws.example.gov.et:443/source.pdf',
            json_encode($allowedDomains, JSON_THROW_ON_ERROR),
        );
        $policy->assertAllowed(
            'https://portal.official-example.et/source.pdf',
            [],
            'https://official-example.et/',
        );

        try {
            $policy->assertAllowed(
                'https://unlisted-example.et/source.pdf',
                [],
                'http://unlisted-example.et/',
            );
            self::fail('An insecure authority website URL must not extend the official host allowlist.');
        } catch (\RuntimeException) {
            self::assertTrue(true);
        }
    }

    public function test_instrument_registration_rejects_credentials_and_custom_ports_on_an_allowlisted_host(): void
    {
        $this->withinTenant(function (): void {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);
            $instrument = DB::table('regulatory_instruments')
                ->where('tenant_id', $this->tenantId)
                ->where('id', $version->instrument_id)
                ->first();

            foreach ([
                'https://reviewer:secret@laws.example.gov.et/source.pdf',
                'https://laws.example.gov.et:8443/source.pdf',
            ] as $index => $url) {
                try {
                    $service->registerInstrument($this->tenantId, $this->actors[0], [
                        'authority_id' => $instrument->authority_id,
                        'instrument_code' => 'TEST-UNSAFE-URL-'.$index.'-'.Str::upper(Str::random(6)),
                        'instrument_type' => 'OTHER',
                        'instrument_number' => 'TEST-UNSAFE-'.$index.'-'.Str::upper(Str::random(6)),
                        'title' => 'Synthetic rejected URL fixture',
                        'native_language_code' => 'en',
                        'jurisdiction_code' => 'ET',
                        'issued_on' => '2026-01-01',
                        'published_on' => '2026-01-10',
                        'source_document_reference' => $version->source_document_reference,
                        'source_sha256' => $version->source_sha256,
                        'source_url' => $url,
                        'source_observed_at' => now()->toIso8601String(),
                        'effective_from' => '2027-01-01',
                        'source_language_code' => 'en',
                        'version_note' => 'Must not be registered because the URL contains an unsafe authority endpoint.',
                        'reason' => 'Reject unsafe official source URL before instrument registration.',
                    ]);
                    self::fail('Unsafe official URL should not register an instrument.');
                } catch (ValidationException $exception) {
                    self::assertArrayHasKey('source_url', $exception->errors());
                }
            }

            self::assertSame(
                1,
                DB::table('regulatory_instruments')
                    ->where('tenant_id', $this->tenantId)
                    ->where('authority_id', $instrument->authority_id)
                    ->count(),
            );
        });
    }

    public function test_source_monitor_rejects_unsafe_source_url_before_network_request(): void
    {
        Http::fake();

        $monitor = (object) [
            'source_url' => 'https://monitor:secret@laws.example.gov.et/source.pdf',
            'official_domains' => ['laws.example.gov.et'],
            'official_website_url' => 'https://laws.example.gov.et',
            'last_response_etag' => null,
            'last_response_last_modified' => null,
            'last_response_sha256' => null,
        ];

        // Exercise the exact fetch boundary with a legacy/corrupt source URL.
        // The guard must reject it before Laravel's HTTP client is invoked.
        $probe = new \ReflectionMethod(RegulatorySourceMonitorService::class, 'probe');
        $observation = $probe->invoke(app(RegulatorySourceMonitorService::class), $monitor);

        self::assertSame('ERROR', $observation['outcome']);
        self::assertSame('FETCH_FAILED', $observation['error_code']);
        Http::assertNothingSent();
    }

    public function test_source_monitor_tenant_discovery_is_app_control_only(): void
    {
        $this->withinTenant(function (): void {
            $service = app(RegulatorySourceGovernanceService::class);
            $version = $this->captureSyntheticSource($service);
            $service->configureSourceMonitor(
                $this->tenantId,
                $this->actors[0],
                (string) $version->instrument_id,
                (string) $version->id,
                [
                    'enabled' => true,
                    'interval_hours' => 24,
                    'reason' => 'Enable the watch for the controlled tenant discovery regression.',
                ],
            );
        });

        $visibleTenants = DB::connection('pgsql_control')->select(
            'SELECT tenant_id::text AS tenant_id FROM public.regulatory_source_monitor_due_tenants()'
        );
        self::assertContains($this->tenantId, array_map(static fn ($row): string => (string) $row->tenant_id, $visibleTenants));

        try {
            DB::connection('pgsql')->select('SELECT tenant_id FROM public.regulatory_source_monitor_due_tenants()');
            self::fail('app_runtime must not execute the cross-tenant scheduling locator.');
        } catch (QueryException $exception) {
            self::assertStringContainsString('permission denied', strtolower($exception->getMessage()));
        }
    }

    public function test_ethiopia_legal_source_catalogue_is_versioned_pinned_and_discovery_only(): void
    {
        $catalogue = $this->withinTenant(function (): array {
            return app(RegulatorySourceGovernanceService::class)->legalSourceCatalogue($this->tenantId);
        });

        $registerBytes = file_get_contents(base_path('../docs/localization/ethiopia-legal-regulatory-register.md'));
        self::assertIsString($registerBytes);
        $expectedGitBlobSha1 = sha1('blob '.strlen($registerBytes)."\0".$registerBytes);

        self::assertSame('ET-LEGAL-SOURCE-DISCOVERY', $catalogue['catalogue_id']);
        self::assertSame('1.0.0', $catalogue['catalogue_version']);
        self::assertSame('DISCOVERY_ONLY', $catalogue['catalogue_status']);
        self::assertSame(33, $catalogue['entry_count']);
        self::assertCount(33, $catalogue['sources']);
        self::assertSame($expectedGitBlobSha1, $catalogue['source_register_git_blob_sha1']);
        self::assertSame('NOT_IMPORTED', $catalogue['sources'][0]['tenant_import_status']);

        $sourceCodes = array_column($catalogue['sources'], 'source_code');
        self::assertCount(count(array_unique($sourceCodes)), $sourceCodes);

        foreach ($catalogue['sources'] as $source) {
            self::assertStringStartsWith('https://', $source['source_url']);
            self::assertSame('DISCOVERED', $source['discovery_status']);
            self::assertSame('NOT_CAPTURED', $source['source_capture_status']);
            self::assertSame('NOT_VERIFIED', $source['official_source_verification_status']);
            self::assertSame('NOT_DETERMINED', $source['legal_applicability_status']);
            self::assertSame('NOT_ACTIVE', $source['statutory_activation_status']);
            self::assertNull($source['rate_parameters']);
            self::assertNull($source['rule_payload']);
            self::assertTrue($source['requires_private_source_capture']);
            self::assertTrue($source['requires_independent_source_verification']);
        }

        $counts = $this->withinTenant(function (): array {
            return [
                'instruments' => DB::table('regulatory_instruments')->where('tenant_id', $this->tenantId)->count(),
                'rules' => DB::table('statutory_rule_versions')->where('tenant_id', $this->tenantId)->count(),
                'discovery_items' => DB::table('regulatory_legal_source_discovery_items')->where('tenant_id', $this->tenantId)->count(),
            ];
        });

        self::assertSame(0, $counts['instruments']);
        self::assertSame(0, $counts['rules']);
        self::assertSame(0, $counts['discovery_items']);
    }

    public function test_pinned_legal_source_discovery_urls_use_the_shared_strict_host_policy(): void
    {
        $service = app(RegulatorySourceGovernanceService::class);
        $validator = new \\ReflectionMethod(
            RegulatorySourceGovernanceService::class,
            'assertLegalDiscoveryCatalogueSourceUrl',
        );

        $validator->invoke(
            $service,
            'https://justice.gov.et/en/law/sample-proclamation/?version=2026#article-1',
            'justice.gov.et',
        );

        $invalid = [
            ['https://reviewer:secret@justice.gov.et/source.pdf', 'justice.gov.et'],
            ['https://justice.gov.et:8443/source.pdf', 'justice.gov.et'],
            ['https://127.0.0.1/source.pdf', '127.0.0.1'],
            ['https://eviljustice.gov.et/source.pdf', 'justice.gov.et'],
            ['https://sub.justice.gov.et/source.pdf', 'justice.gov.et'],
            ['http://justice.gov.et/source.pdf', 'justice.gov.et'],
            ['https://justice.gov.et/source.pdf', 'www.justice.gov.et'],
        ];

        foreach ($invalid as [$url, $expectedHost]) {
            try {
                $validator->invoke($service, $url, $expectedHost);
                self::fail('The pinned legal-source catalogue accepted an invalid URL/host pair: '.$url);
            } catch (\\RuntimeException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_legal_source_discovery_import_is_idempotent_and_appends_audit_and_outbox(): void
    {
        $state = $this->withinTenant(function (): array {
            $service = app(RegulatorySourceGovernanceService::class);
            $catalogue = $service->legalSourceCatalogue($this->tenantId);
            $sourceCode = (string) $catalogue['sources'][0]['source_code'];
            $reason = 'Import this legal-source register entry into the tenant discovery register.';

            $first = $service->importLegalSourceCatalogue(
                $this->tenantId,
                $this->actors[0],
                [$sourceCode],
                $catalogue['catalogue_version'],
                $reason,
            );
            $itemId = $first['results'][0]['discovery_item_id'];
            $eventType = 'RegulatoryLegalSourceDiscovered.v1';

            $auditCountAfterFirst = DB::table('audit_events')
                ->where('tenant_id', $this->tenantId)
                ->where('action', 'REGULATORY_LEGAL_SOURCE_DISCOVERED')
                ->count();
            $outboxCountAfterFirst = DB::table('integration_outbox_events')
                ->where('tenant_id', $this->tenantId)
                ->where('event_type', $eventType)
                ->count();

            $second = $service->importLegalSourceCatalogue(
                $this->tenantId,
                $this->actors[0],
                [$sourceCode],
                $catalogue['catalogue_version'],
                $reason,
            );

            $item = DB::table('regulatory_legal_source_discovery_items')
                ->where('tenant_id', $this->tenantId)
                ->where('id', $itemId)
                ->first();
            $payload = json_decode((string) DB::table('integration_outbox_events')
                ->where('tenant_id', $this->tenantId)
                ->where('event_type', $eventType)
                ->value('payload'), true, 512, JSON_THROW_ON_ERROR);

            return [
                'first' => $first,
                'second' => $second,
                'item' => $item,
                'audit_count_after_first' => $auditCountAfterFirst,
                'outbox_count_after_first' => $outboxCountAfterFirst,
                'audit_count_after_replay' => DB::table('audit_events')
                    ->where('tenant_id', $this->tenantId)
                    ->where('action', 'REGULATORY_LEGAL_SOURCE_DISCOVERED')
                    ->count(),
                'outbox_count_after_replay' => DB::table('integration_outbox_events')
                    ->where('tenant_id', $this->tenantId)
                    ->where('event_type', $eventType)
                    ->count(),
                'event_attributes' => $payload['attributes'] ?? [],
                'instrument_count' => DB::table('regulatory_instruments')->where('tenant_id', $this->tenantId)->count(),
                'rule_count' => DB::table('statutory_rule_versions')->where('tenant_id', $this->tenantId)->count(),
            ];
        });

        self::assertSame(1, $state['first']['imported_count']);
        self::assertSame(0, $state['first']['already_imported_count']);
        self::assertSame(0, $state['second']['imported_count']);
        self::assertSame(1, $state['second']['already_imported_count']);
        self::assertSame('DISCOVERED', $state['item']->discovery_status);
        self::assertSame('NOT_CAPTURED', $state['item']->source_capture_status);
        self::assertSame('NOT_VERIFIED', $state['item']->official_source_verification_status);
        self::assertSame('NOT_DETERMINED', $state['item']->legal_applicability_status);
        self::assertSame('NOT_ACTIVE', $state['item']->statutory_activation_status);
        self::assertSame(1, $state['audit_count_after_first']);
        self::assertSame(1, $state['outbox_count_after_first']);
        self::assertSame(1, $state['audit_count_after_replay']);
        self::assertSame(1, $state['outbox_count_after_replay']);
        self::assertTrue($state['event_attributes']['discovery_only']);
        self::assertFalse($state['event_attributes']['source_captured']);
        self::assertFalse($state['event_attributes']['official_source_verified']);
        self::assertFalse($state['event_attributes']['rule_payload_seeded']);
        self::assertFalse($state['event_attributes']['statutory_rule_created']);
        self::assertFalse($state['event_attributes']['statutory_activation']);
        self::assertSame(0, $state['instrument_count']);
        self::assertSame(0, $state['rule_count']);
    }

    public function test_legal_source_discovery_rejects_same_version_catalogue_content_conflicts(): void
    {
        $this->withinTenant(function (): void {
            $service = app(RegulatorySourceGovernanceService::class);
            $catalogue = $service->legalSourceCatalogue($this->tenantId);
            $source = $catalogue['sources'][0];
            $now = now();

            DB::table('regulatory_legal_source_discovery_items')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $this->tenantId,
                'catalogue_id' => $catalogue['catalogue_id'],
                'catalogue_version' => $catalogue['catalogue_version'],
                'catalogue_sha256' => str_repeat('f', 64),
                'source_register_git_blob_sha1' => $catalogue['source_register_git_blob_sha1'],
                'source_code' => $source['source_code'],
                'source_title' => $source['title'],
                'source_aliases' => json_encode($source['aliases'], JSON_THROW_ON_ERROR),
                'source_url' => $source['source_url'],
                'source_host' => $source['source_host'],
                'source_host_directory_authority_code' => $source['source_host_directory_authority_code'],
                'source_kind' => $source['source_kind'],
                'instrument_type' => $source['instrument_type'],
                'related_identifiers' => json_encode($source['related_identifiers'], JSON_THROW_ON_ERROR),
                'register_sections' => json_encode($source['source_register_sections'], JSON_THROW_ON_ERROR),
                'sector_codes' => json_encode($source['sector_codes'], JSON_THROW_ON_ERROR),
                'discovery_status' => 'DISCOVERED',
                'source_capture_status' => 'NOT_CAPTURED',
                'source_integrity_status' => 'NOT_VERIFIED',
                'official_source_verification_status' => 'NOT_VERIFIED',
                'legal_applicability_status' => 'NOT_DETERMINED',
                'statutory_activation_status' => 'NOT_ACTIVE',
                'rule_payload_seeded' => false,
                'statutory_rule_created' => false,
                'statutory_activation' => false,
                'imported_by' => $this->actors[0],
                'import_reason' => 'Seed a conflicting version-content receipt for this regression test.',
                'imported_at' => $now,
                'created_at' => $now,
            ]);

            $refreshed = $service->legalSourceCatalogue($this->tenantId);
            $conflicting = array_values(array_filter(
                $refreshed['sources'],
                static fn (array $entry): bool => $entry['source_code'] === $source['source_code'],
            ))[0];

            self::assertSame('CONTENT_CONFLICT', $conflicting['tenant_import_status']);

            try {
                $service->importLegalSourceCatalogue(
                    $this->tenantId,
                    $this->actors[0],
                    [$source['source_code']],
                    $catalogue['catalogue_version'],
                    'Reject same-version imports when the catalogue content hash has changed.',
                );
                self::fail('Different catalogue content must not be treated as an idempotent replay.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('catalogue_version', $exception->errors());
            }

            self::assertSame(
                0,
                DB::table('audit_events')
                    ->where('tenant_id', $this->tenantId)
                    ->where('action', 'REGULATORY_LEGAL_SOURCE_DISCOVERED')
                    ->count(),
            );
        });
    }

    public function test_legal_source_discovery_import_rejects_unknown_codes_and_stale_versions(): void
    {
        $this->withinTenant(function (): void {
            $service = app(RegulatorySourceGovernanceService::class);
            $catalogue = $service->legalSourceCatalogue($this->tenantId);

            try {
                $service->importLegalSourceCatalogue(
                    $this->tenantId,
                    $this->actors[0],
                    ['ET-LEGAL-UNKNOWN'],
                    $catalogue['catalogue_version'],
                    'Reject an unknown register source code for this tenant.',
                );
                self::fail('Unknown legal-source discovery codes must be rejected.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('source_codes', $exception->errors());
            }

            try {
                $service->importLegalSourceCatalogue(
                    $this->tenantId,
                    $this->actors[0],
                    [$catalogue['sources'][0]['source_code']],
                    '0.9.0',
                    'Reject a stale source discovery catalogue version for this tenant.',
                );
                self::fail('Stale legal-source catalogue versions must be rejected.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('catalogue_version', $exception->errors());
            }
        });
    }

    private function withinTenant(callable $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            DB::selectOne("SELECT set_config('app.current_tenant_id', ?, true)", [$this->tenantId]);

            return $callback();
        });
    }
}
