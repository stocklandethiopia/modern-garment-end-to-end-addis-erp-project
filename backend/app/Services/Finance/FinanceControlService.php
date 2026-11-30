<?php

namespace App\Services\Finance;

use App\Services\Integration\DocumentIntegrationService;
use App\Services\Payroll\EthiopiaPayrollCalculator;
use App\Services\Support\DecimalQuantity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceControlService
{
    public function createJournalDraft(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $period = DB::table('finance_periods')->where('tenant_id', $tenantId)
                ->where('id', $data['period_id'])->where('legal_entity_id', $data['legal_entity_id'])->lockForUpdate()->first();
            if ($period === null || $period->status !== 'OPEN') {
                throw ValidationException::withMessages(['period_id' => 'A journal requires an open accounting period for the selected legal entity.']);
            }

            if ($data['entry_date'] < $period->starts_on || $data['entry_date'] > $period->ends_on) {
                throw ValidationException::withMessages(['entry_date' => 'The journal entry date must be inside the selected accounting period.']);
            }

            $id = (string) Str::uuid();
            DB::table('finance_journals')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'legal_entity_id' => $data['legal_entity_id'],
                'period_id' => $period->id,
                'journal_number' => $data['journal_number'],
                'journal_type' => $data['journal_type'],
                'entry_date' => $data['entry_date'],
                'currency' => strtoupper($data['currency']),
                'description' => $data['description'],
                'source_document_type' => $data['source_document_type'] ?? null,
                'source_document_id' => $data['source_document_id'] ?? null,
                'status' => 'DRAFT',
                'created_by' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['lines'] as $index => $line) {
                $account = DB::table('finance_accounts')->where('tenant_id', $tenantId)
                    ->where('legal_entity_id', $data['legal_entity_id'])->where('id', $line['account_id'])
                    ->where('status', 'ACTIVE')->first();
                if ($account === null) {
                    throw ValidationException::withMessages(["lines.{$index}.account_id" => 'The account is not active for the selected legal entity.']);
                }

                $debit = (string) ($line['debit_amount'] ?? '0');
                $credit = (string) ($line['credit_amount'] ?? '0');
                $baseDebit = (string) ($line['base_debit_amount'] ?? '0');
                $baseCredit = (string) ($line['base_credit_amount'] ?? '0');
                if ((DecimalQuantity::units($debit) > 0) === (DecimalQuantity::units($credit) > 0)) {
                    throw ValidationException::withMessages(["lines.{$index}" => 'Each journal line must contain either a debit or credit, not both.']);
                }
                if ((DecimalQuantity::units($baseDebit) > 0) === (DecimalQuantity::units($baseCredit) > 0)) {
                    throw ValidationException::withMessages(["lines.{$index}" => 'Each journal line must contain either a base debit or base credit, not both.']);
                }

                DB::table('finance_journal_lines')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'journal_id' => $id,
                    'line_no' => $index + 1,
                    'account_id' => $account->id,
                    'description' => $line['description'] ?? null,
                    'currency' => strtoupper($line['currency'] ?? $data['currency']),
                    'debit_amount' => $debit,
                    'credit_amount' => $credit,
                    'base_debit_amount' => $baseDebit,
                    'base_credit_amount' => $baseCredit,
                    'exchange_rate_reference' => $line['exchange_rate_reference'] ?? null,
                    'cost_centre_code' => $line['cost_centre_code'] ?? null,
                    'source_reference' => json_encode($line['source_reference'] ?? [], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }

            return DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $id)->first();
        }, 3);
    }

    public function submitJournal(string $tenantId, string $actorId, string $journalId): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $journalId): object {
            $journal = DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->lockForUpdate()->first();
            if ($journal === null || $journal->status !== 'DRAFT' || $journal->created_by !== $actorId) {
                throw ValidationException::withMessages(['journal' => 'Only the creator can submit a draft journal for review.']);
            }

            DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->update([
                'status' => 'UNDER_REVIEW',
                'submitted_by' => $actorId,
                'submitted_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->first();
        }, 3);
    }

    public function decideJournal(string $tenantId, string $actorId, string $journalId, bool $approve, string $reason): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $journalId, $approve, $reason): object {
            $journal = DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->lockForUpdate()->first();
            if ($journal === null || $journal->status !== 'UNDER_REVIEW') {
                throw ValidationException::withMessages(['journal' => 'Only a journal under review can be approved or rejected.']);
            }
            if ($journal->created_by === $actorId || $journal->submitted_by === $actorId) {
                throw ValidationException::withMessages(['approver' => 'The journal creator or submitter cannot approve the journal.']);
            }
            if (trim($reason) === '') {
                throw ValidationException::withMessages(['reason' => 'An approval or rejection reason is required.']);
            }

            $period = DB::table('finance_periods')->where('tenant_id', $tenantId)->where('id', $journal->period_id)->first();
            if ($approve && ($period === null || $period->status !== 'OPEN')) {
                throw ValidationException::withMessages(['period' => 'The accounting period must remain open for journal approval.']);
            }

            DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->update([
                'status' => $approve ? 'APPROVED' : 'REJECTED',
                'approved_by' => $actorId,
                'approved_at' => now(),
                'approval_reason' => $reason,
                'updated_at' => now(),
            ]);

            return DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->first();
        }, 3);
    }

    public function postApprovedJournal(string $tenantId, string $actorId, string $journalId, string $postingNumber, ?string $postingReference): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $journalId, $postingNumber, $postingReference): object {
            $journal = DB::table('finance_journals')->where('tenant_id', $tenantId)->where('id', $journalId)->lockForUpdate()->first();
            if ($journal === null || $journal->status !== 'APPROVED' || $journal->approved_by === $actorId) {
                throw ValidationException::withMessages(['journal' => 'Posting requires an approved journal and a separate posting actor.']);
            }
            $period = DB::table('finance_periods')->where('tenant_id', $tenantId)->where('id', $journal->period_id)->lockForUpdate()->first();
            if ($period === null || $period->status !== 'OPEN') {
                throw ValidationException::withMessages(['period' => 'The accounting period must be open at posting time.']);
            }
            $existing = DB::table('finance_journal_postings')->where('tenant_id', $tenantId)->where('journal_id', $journalId)->first();
            if ($existing !== null) {
                return $existing;
            }

            $totals = DB::table('finance_journal_lines')->where('tenant_id', $tenantId)->where('journal_id', $journalId)
                ->selectRaw('COUNT(*) AS line_count, SUM(base_debit_amount) AS debit_total, SUM(base_credit_amount) AS credit_total')->first();
            if ((int) $totals->line_count < 2 ||
                DecimalQuantity::units((string) $totals->debit_total) <= 0 ||
                ! DecimalQuantity::equal((string) $totals->debit_total, (string) $totals->credit_total)) {
                throw ValidationException::withMessages(['balance' => 'Journal lines must balance before posting.']);
            }

            $id = (string) Str::uuid();
            DB::table('finance_journal_postings')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'journal_id' => $journalId,
                'posting_number' => $postingNumber,
                'posted_by' => $actorId,
                'posted_at' => now(),
                'posting_reference' => $postingReference,
                'created_at' => now(),
            ]);

            return DB::table('finance_journal_postings')->where('tenant_id', $tenantId)->where('id', $id)->first();
        }, 3);
    }

    public function createPayrollDraft(string $tenantId, string $actorId, array $data): object
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data): object {
            $entity = DB::table('legal_entities')->where('tenant_id', $tenantId)->where('id', $data['legal_entity_id'])->exists();
            if (! $entity) {
                throw ValidationException::withMessages(['legal_entity_id' => 'The selected legal entity is not in this tenant.']);
            }

            $verifiedRules = DB::table('statutory_rule_versions')
                ->join('regulatory_rule_activation_events as activation_event', function ($join): void {
                    $join->on('activation_event.tenant_id', '=', 'statutory_rule_versions.tenant_id')
                        ->on('activation_event.statutory_rule_version_id', '=', 'statutory_rule_versions.id')
                        ->on('activation_event.activation_sha256', '=', 'statutory_rule_versions.activation_sha256');
                })
                ->where('statutory_rule_versions.tenant_id', $tenantId)
                ->where('statutory_rule_versions.jurisdiction_code', $data['jurisdiction_code'])
                ->where('statutory_rule_versions.verification_status', 'PROFESSIONAL_APPROVED')
                ->where('statutory_rule_versions.activation_status', 'ACTIVE')
                ->whereDate('statutory_rule_versions.effective_from', '<=', $data['period_start'])
                ->where(function ($q) use ($data): void {
                    $q->whereNull('statutory_rule_versions.effective_to')
                        ->orWhereDate('statutory_rule_versions.effective_to', '>=', $data['period_end']);
                })
                ->whereIn('statutory_rule_versions.id', $data['statutory_rule_ids'])
                ->whereExists(function ($query) use ($data): void {
                    $query->selectRaw('1')
                        ->from('regulatory_applicability_profiles as applicability')
                        ->whereColumn('applicability.tenant_id', 'statutory_rule_versions.tenant_id')
                        ->whereColumn('applicability.id', 'statutory_rule_versions.applicability_profile_id')
                        ->whereColumn('applicability.instrument_version_id', 'statutory_rule_versions.instrument_version_id')
                        ->whereColumn('applicability.clause_id', 'statutory_rule_versions.clause_id')
                        ->where('applicability.legal_entity_id', $data['legal_entity_id'])
                        ->whereNull('applicability.business_site_id')
                        ->where('applicability.determination', 'APPLIES')
                        ->whereDate('applicability.effective_from', '<=', $data['period_start'])
                        ->where(function ($period) use ($data): void {
                            $period->whereNull('applicability.effective_to')
                                ->orWhereDate('applicability.effective_to', '>=', $data['period_end']);
                        });
                })
                ->whereExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('regulatory_source_verifications as current_verification')
                        ->whereColumn('current_verification.tenant_id', 'statutory_rule_versions.tenant_id')
                        ->whereColumn('current_verification.instrument_version_id', 'statutory_rule_versions.instrument_version_id')
                        ->where('current_verification.decision', 'VERIFIED')
                        ->where('current_verification.official_source_confirmed', true)
                        ->where('current_verification.checksum_confirmed', true)
                        ->where('current_verification.metadata_complete', true)
                        ->whereNotExists(function ($newer): void {
                            $newer->selectRaw('1')
                                ->from('regulatory_source_verifications as newer_verification')
                                ->whereColumn('newer_verification.tenant_id', 'current_verification.tenant_id')
                                ->whereColumn('newer_verification.instrument_version_id', 'current_verification.instrument_version_id')
                                ->whereRaw(
                                    '(newer_verification.verified_at > current_verification.verified_at OR (newer_verification.verified_at = current_verification.verified_at AND newer_verification.id > current_verification.id))'
                                );
                        });
                })
                ->addSelect('statutory_rule_versions.*', 'activation_event.id as activation_event_id')
                ->orderBy('statutory_rule_versions.rule_domain')
                ->orderBy('statutory_rule_versions.effective_from')
                ->get();

            if ($verifiedRules->count() !== count(array_unique($data['statutory_rule_ids']))) {
                throw ValidationException::withMessages(['statutory_rule_ids' => 'Every selected statutory rule must be actively activated, retain the latest verified official source, have an APPLIES profile for this legal entity and cover the complete payroll period.']);
            }

            $ruleSnapshot = $verifiedRules->map(function ($rule): array {
                $payload = is_array($rule->rule_payload)
                    ? $rule->rule_payload
                    : json_decode((string) $rule->rule_payload, true);

                if (! is_array($payload)) {
                    throw ValidationException::withMessages(['statutory_rule_ids' => 'A selected statutory rule has an invalid JSON rule payload.']);
                }

                return [
                    'id' => (string) $rule->id,
                    'jurisdiction_code' => (string) $rule->jurisdiction_code,
                    'rule_domain' => strtoupper((string) $rule->rule_domain),
                    'rule_code' => (string) $rule->rule_code,
                    'source_authority' => (string) $rule->source_authority,
                    'source_title' => (string) $rule->source_title,
                    'source_reference' => (string) $rule->source_reference,
                    'source_document_reference' => (string) ($rule->source_document_reference ?? ''),
                    'source_sha256' => strtolower((string) ($rule->source_sha256 ?? '')),
                    'publication_date' => $rule->publication_date,
                    'effective_from' => $rule->effective_from,
                    'effective_to' => $rule->effective_to,
                    'verification_status' => (string) $rule->verification_status,
                    'verified_by' => (string) ($rule->verified_by ?? ''),
                    'verified_at' => $rule->verified_at,
                    'professional_approval_reference' => (string) ($rule->professional_approval_reference ?? ''),
                    'instrument_version_id' => (string) ($rule->instrument_version_id ?? ''),
                    'clause_id' => (string) ($rule->clause_id ?? ''),
                    'applicability_profile_id' => (string) ($rule->applicability_profile_id ?? ''),
                    'activation_status' => (string) ($rule->activation_status ?? ''),
                    'activation_sha256' => strtolower((string) ($rule->activation_sha256 ?? '')),
                    'activation_event_id' => (string) ($rule->activation_event_id ?? ''),
                    'rule_payload' => $payload,
                ];
            })->values()->all();

            foreach (['INCOME_TAX', 'PENSION'] as $requiredDomain) {
                $matches = array_filter(
                    $ruleSnapshot,
                    static fn (array $rule): bool => $rule['rule_domain'] === $requiredDomain
                );
                if (count($matches) !== 1) {
                    throw ValidationException::withMessages(['statutory_rule_ids' => "Exactly one approved {$requiredDomain} rule record is required for Ethiopia payroll."]);
                }
            }

            foreach ($ruleSnapshot as $rule) {
                if ($rule['jurisdiction_code'] !== 'ETH'
                    || trim($rule['source_document_reference']) === ''
                    || $rule['activation_status'] !== 'ACTIVE'
                    || ! Str::isUuid($rule['instrument_version_id'])
                    || ! Str::isUuid($rule['clause_id'])
                    || ! Str::isUuid($rule['applicability_profile_id'])
                    || ! Str::isUuid($rule['activation_event_id'])
                    || ! preg_match('/^[a-f0-9]{64}$/D', $rule['activation_sha256'])) {
                    throw ValidationException::withMessages(['statutory_rule_ids' => 'Each Ethiopian payroll rule must have an active activation event, exact source/clause/applicability provenance and a controlled stored official legal source document.']);
                }

                $this->verifyPayrollLegalDocument(
                    $tenantId,
                    (string) $rule['source_document_reference'],
                    (string) $rule['source_sha256'],
                    'STATUTORY_SOURCE'
                );

                $payload = $rule['rule_payload']['payroll'] ?? null;
                if (! is_array($payload)) {
                    throw ValidationException::withMessages(['statutory_rule_ids' => 'A statutory rule requires a payroll evidence payload.']);
                }

                foreach (($payload['supporting_sources'] ?? []) as $source) {
                    if (! is_array($source)) {
                        throw ValidationException::withMessages(['statutory_rule_ids' => 'A supporting legal source record is malformed.']);
                    }

                    $this->verifyPayrollLegalDocument(
                        $tenantId,
                        (string) ($source['document_storage_reference'] ?? ''),
                        (string) ($source['source_sha256'] ?? ''),
                        'STATUTORY_SOURCE'
                    );
                }

                if ($rule['rule_domain'] === 'INCOME_TAX') {
                    $opinion = $payload['tax_base_decision'] ?? [];
                    $this->verifyPayrollLegalDocument(
                        $tenantId,
                        (string) ($opinion['opinion_document_storage_reference'] ?? ''),
                        (string) ($opinion['opinion_sha256'] ?? ''),
                        'LEGAL_OPINION'
                    );
                }
            }

            $id = (string) Str::uuid();
            DB::table('payroll_run_drafts')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'legal_entity_id' => $data['legal_entity_id'],
                'payroll_run_code' => $data['payroll_run_code'],
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'currency' => strtoupper($data['currency']),
                'calculation_snapshot' => json_encode($data['calculation_snapshot'] ?? [], JSON_THROW_ON_ERROR),
                'statutory_rule_set' => json_encode($ruleSnapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'legal_review_status' => 'REQUIRED',
                'status' => 'DRAFT',
                'control_totals' => json_encode([], JSON_THROW_ON_ERROR),
                'hold_reasons' => json_encode([], JSON_THROW_ON_ERROR),
                'prepared_by' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $id)->first();
        }, 3);
    }

    public function addPayrollDraftLine(string $tenantId, string $actorId, string $runId, array $data): object
    {
        $this->assertEthiopiaPayrollReleaseGate();

        return DB::transaction(function () use ($tenantId, $actorId, $runId, $data): object {
            $run = DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->lockForUpdate()->first();
            if ($run === null || $run->status !== 'DRAFT' || $run->prepared_by !== $actorId) {
                throw ValidationException::withMessages(['payroll_run' => 'Only the payroll preparer can add lines to a draft payroll run.']);
            }

            if (strtoupper((string) $run->currency) !== 'ETB') {
                throw ValidationException::withMessages(['currency' => 'This Ethiopia payroll calculation endpoint accepts ETB payroll only.']);
            }

            $ruleRecords = json_decode((string) $run->statutory_rule_set, true);
            if (! is_array($ruleRecords)) {
                throw ValidationException::withMessages(['statutory_rule_set' => 'The payroll run has no valid frozen statutory rule snapshot.']);
            }

            $input = $data['calculation_input'];
            $coverageEvidence = $input['pension_coverage'] ?? [];
            $this->verifyPayrollLegalDocument(
                $tenantId,
                (string) ($coverageEvidence['source_document_reference'] ?? ''),
                (string) ($coverageEvidence['source_sha256'] ?? ''),
                'STATUTORY_SOURCE'
            );

            foreach (($input['earning_components'] ?? []) as $component) {
                if (strtoupper((string) ($component['tax_treatment'] ?? '')) === 'EXEMPT') {
                    $exemption = $component['exemption_evidence'] ?? [];
                    $this->verifyPayrollLegalDocument(
                        $tenantId,
                        (string) ($exemption['document_storage_reference'] ?? ''),
                        (string) ($exemption['source_sha256'] ?? ''),
                        'STATUTORY_SOURCE'
                    );
                }
            }

            $pensionableRationale = $input['pensionable_salary_rationale'] ?? null;
            if (is_array($pensionableRationale)) {
                $this->verifyPayrollLegalDocument(
                    $tenantId,
                    (string) ($pensionableRationale['document_storage_reference'] ?? ''),
                    (string) ($pensionableRationale['source_sha256'] ?? ''),
                    'STATUTORY_SOURCE'
                );
            }

            foreach (($input['other_deductions'] ?? []) as $deduction) {
                $authorization = $deduction['authorization_evidence'] ?? [];
                $this->verifyPayrollLegalDocument(
                    $tenantId,
                    (string) ($authorization['document_storage_reference'] ?? ''),
                    (string) ($authorization['source_sha256'] ?? ''),
                    'EMPLOYEE_AUTHORIZATION'
                );
            }

            try {
                $calculation = app(EthiopiaPayrollCalculator::class)->calculateApproved(
                    $input,
                    $ruleRecords,
                    (string) $run->period_start,
                    (string) $run->period_end,
                    $actorId
                );
            } catch (\InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['calculation_input' => $exception->getMessage()]);
            }

            if (($calculation['calculation_status'] ?? null) !== 'CALCULATED_DRAFT_NOT_POSTED') {
                throw ValidationException::withMessages(['calculation_input' => 'The payroll calculation did not pass the approved-rule gate.']);
            }

            $deductionComponents = [
                ['code' => 'PAYE', 'amount' => $calculation['paye']],
                ['code' => 'EMPLOYEE_PENSION', 'amount' => $calculation['employee_pension']],
            ];
            foreach (($input['other_deductions'] ?? []) as $deduction) {
                $deductionComponents[] = [
                    'code' => (string) $deduction['code'],
                    'amount' => (string) $deduction['amount'],
                    'authorization_evidence' => $deduction['authorization_evidence'],
                ];
            }

            $earningComponents = [
                [
                    'code' => 'BASE_SALARY',
                    'amount' => $calculation['base_salary'],
                    'tax_treatment' => 'TAXABLE',
                ],
            ];
            foreach (($calculation['earning_component_snapshot'] ?? []) as $component) {
                $earningComponents[] = $component;
            }

            $evidence = [
                'calculation_engine' => 'ETHIOPIA_PAYROLL_SERVER',
                'calculation_status' => $calculation['calculation_status'],
                'prepared_by' => $actorId,
                'prepared_at' => now()->toIso8601String(),
                'period_start' => (string) $run->period_start,
                'period_end' => (string) $run->period_end,
                'input_snapshot' => $input,
                'calculation' => $calculation,
                'statutory_rule_set' => $ruleRecords,
                'source_snapshot_sha256' => $calculation['source_snapshot_sha256'],
            ];

            $canonicalEvidence = $this->canonicalizePayrollEvidence($evidence);
            $evidenceJson = json_encode($canonicalEvidence, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $evidenceSha256 = hash('sha256', $evidenceJson);

            $id = (string) Str::uuid();
            DB::table('payroll_run_lines')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'payroll_run_draft_id' => $runId,
                'worker_reference' => $data['worker_reference'],
                'earning_components' => json_encode($earningComponents, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'deduction_components' => json_encode($deductionComponents, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'gross_amount' => $calculation['gross_pay'],
                'total_deductions' => $calculation['deduction_total'],
                'net_amount' => $calculation['net_pay'],
                'currency' => 'ETB',
                'calculation_evidence' => $evidenceJson,
                'calculation_evidence_sha256' => $evidenceSha256,
                'calculation_status' => 'VALIDATED',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($ruleRecords as $ruleRecord) {
                $ruleInput = $this->canonicalizePayrollEvidence([
                    'payroll_run_draft_id' => $runId,
                    'payroll_run_line_id' => $id,
                    'worker_reference' => $data['worker_reference'],
                    'period_start' => (string) $run->period_start,
                    'period_end' => (string) $run->period_end,
                    'calculation_input' => $input,
                    'statutory_rule' => [
                        'rule_version_id' => $ruleRecord['id'],
                        'rule_domain' => $ruleRecord['rule_domain'],
                        'rule_code' => $ruleRecord['rule_code'],
                        'rule_payload' => $ruleRecord['rule_payload'],
                        'rule_payload_sha256' => hash(
                            'sha256',
                            json_encode($this->canonicalizePayrollEvidence($ruleRecord['rule_payload']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                        ),
                        'source_document_reference' => $ruleRecord['source_document_reference'],
                        'source_sha256' => $ruleRecord['source_sha256'],
                        'instrument_version_id' => $ruleRecord['instrument_version_id'],
                        'clause_id' => $ruleRecord['clause_id'],
                        'applicability_profile_id' => $ruleRecord['applicability_profile_id'],
                        'activation_event_id' => $ruleRecord['activation_event_id'],
                        'activation_sha256' => $ruleRecord['activation_sha256'],
                    ],
                ]);
                $resultSnapshot = $this->canonicalizePayrollEvidence([
                    'calculation_status' => 'CALCULATED_DRAFT_NOT_POSTED',
                    'calculation' => $calculation,
                    'gross_amount' => $calculation['gross_pay'],
                    'total_deductions' => $calculation['deduction_total'],
                    'net_amount' => $calculation['net_pay'],
                    'currency' => 'ETB',
                    'source_snapshot_sha256' => $calculation['source_snapshot_sha256'],
                    'statutory_rule_version_id' => $ruleRecord['id'],
                ]);
                $inputJson = json_encode($ruleInput, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $resultJson = json_encode($resultSnapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $capturedAt = now();

                DB::table('regulatory_transaction_rule_snapshots')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'transaction_domain' => 'PAYROLL',
                    'transaction_type' => 'PAYROLL_RUN_LINE',
                    'transaction_id' => $id,
                    'transaction_date' => (string) $run->period_end,
                    'period_start' => (string) $run->period_start,
                    'period_end' => (string) $run->period_end,
                    'statutory_rule_version_id' => $ruleRecord['id'],
                    'instrument_version_id' => $ruleRecord['instrument_version_id'],
                    'clause_id' => $ruleRecord['clause_id'],
                    'applicability_profile_id' => $ruleRecord['applicability_profile_id'],
                    'snapshot_status' => 'DRAFT_CALCULATION',
                    'input_snapshot' => $inputJson,
                    'result_snapshot' => $resultJson,
                    'input_sha256' => hash('sha256', $inputJson),
                    'result_sha256' => hash('sha256', $resultJson),
                    'captured_by' => $actorId,
                    'captured_at' => $capturedAt,
                ]);
            }

            return DB::table('payroll_run_lines')->where('tenant_id', $tenantId)->where('id', $id)->first();
        }, 3);
    }

    public function submitPayrollForProfessionalReview(string $tenantId, string $actorId, string $runId): object
    {
        $this->assertEthiopiaPayrollReleaseGate();

        return DB::transaction(function () use ($tenantId, $actorId, $runId): object {
            $run = DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->lockForUpdate()->first();
            if ($run === null || $run->prepared_by !== $actorId || $run->status !== 'DRAFT') {
                throw ValidationException::withMessages(['payroll_run' => 'Only the preparer can submit a draft run.']);
            }

            $controlTotals = $this->calculatePayrollControlTotals($tenantId, $runId, $run);

            DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->update([
                'status' => 'UNDER_REVIEW',
                'control_totals' => json_encode($controlTotals, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'reviewed_by' => null,
                'reviewed_at' => null,
                'updated_at' => now(),
            ]);

            return DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->first();
        }, 3);
    }

    /**
     * Recompute every line's evidence hash, check the embedded calculation
     * against the stored amounts, and freeze exact run control totals.
     *
     * @return array<string, mixed>
     */
    private function calculatePayrollControlTotals(string $tenantId, string $runId, object $run): array
    {
        if (strtoupper((string) $run->currency) !== 'ETB') {
            throw ValidationException::withMessages(['currency' => 'Ethiopia payroll control totals must be ETB.']);
        }

        $lines = DB::table('payroll_run_lines')
            ->where('tenant_id', $tenantId)
            ->where('payroll_run_draft_id', $runId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['payroll_run_lines' => 'A payroll run must contain at least one worker line.']);
        }

        $grossUnits = 0;
        $deductionUnits = 0;
        $netUnits = 0;
        $lineEvidenceSet = [];

        foreach ($lines as $line) {
            if ($line->calculation_status !== 'VALIDATED' || strtoupper((string) $line->currency) !== 'ETB') {
                throw ValidationException::withMessages(['payroll_run_lines' => 'Every payroll line must be validated and use ETB before professional review.']);
            }

            $evidence = json_decode((string) $line->calculation_evidence, true);
            if (! is_array($evidence)
                || ! is_array($evidence['input_snapshot'] ?? null)
                || ! is_array($evidence['calculation'] ?? null)
                || (string) ($evidence['prepared_by'] ?? '') !== (string) $run->prepared_by
                || (string) ($evidence['period_start'] ?? '') !== (string) $run->period_start
                || (string) ($evidence['period_end'] ?? '') !== (string) $run->period_end
                || strtoupper((string) ($evidence['input_snapshot']['payee_type'] ?? '')) !== 'EMPLOYEE'
                || strtoupper((string) ($evidence['input_snapshot']['currency'] ?? '')) !== 'ETB'
            ) {
                throw ValidationException::withMessages(['calculation_evidence' => 'A payroll line is missing its matching employee, preparer, period or currency calculation snapshot.']);
            }

            $canonicalEvidence = $this->canonicalizePayrollEvidence($evidence);
            $evidenceJson = json_encode($canonicalEvidence, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $actualEvidenceHash = hash('sha256', $evidenceJson);
            $storedEvidenceHash = strtolower((string) ($line->calculation_evidence_sha256 ?? ''));

            if (! preg_match('/^[a-f0-9]{64}$/D', $storedEvidenceHash)
                || ! hash_equals($storedEvidenceHash, $actualEvidenceHash)
            ) {
                throw ValidationException::withMessages(['calculation_evidence_sha256' => 'A payroll line evidence digest does not match its canonical stored calculation snapshot.']);
            }

            $calculation = $evidence['calculation'];
            $sourceSnapshot = $calculation['source_snapshot'] ?? null;
            $sourceSnapshotHash = strtolower((string) ($calculation['source_snapshot_sha256'] ?? ''));
            if (($calculation['calculation_status'] ?? null) !== 'CALCULATED_DRAFT_NOT_POSTED'
                || ! is_array($sourceSnapshot)
                || ! preg_match('/^[a-f0-9]{64}$/D', $sourceSnapshotHash)
                || ! hash_equals($sourceSnapshotHash, hash('sha256', json_encode(
                    $this->canonicalizePayrollEvidence($sourceSnapshot),
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                )))
                || ! hash_equals($sourceSnapshotHash, strtolower((string) ($evidence['source_snapshot_sha256'] ?? '')))
            ) {
                throw ValidationException::withMessages(['source_snapshot_sha256' => 'A payroll line has an invalid or inconsistent frozen statutory source snapshot.']);
            }

            $gross = (string) ($calculation['gross_pay'] ?? '');
            $deductions = (string) ($calculation['deduction_total'] ?? '');
            $net = (string) ($calculation['net_pay'] ?? '');

            if (! DecimalQuantity::equal((string) $line->gross_amount, $gross)
                || ! DecimalQuantity::equal((string) $line->total_deductions, $deductions)
                || ! DecimalQuantity::equal((string) $line->net_amount, $net)
                || ! DecimalQuantity::equal(DecimalQuantity::subtract($gross, $deductions), $net)
            ) {
                throw ValidationException::withMessages(['payroll_run_lines' => 'Stored payroll line amounts do not reconcile to their hashed server calculation.']);
            }

            $grossLineUnits = DecimalQuantity::units($gross);
            $deductionLineUnits = DecimalQuantity::units($deductions);
            $netLineUnits = DecimalQuantity::units($net);
            if ($grossLineUnits > PHP_INT_MAX - $grossUnits
                || $deductionLineUnits > PHP_INT_MAX - $deductionUnits
                || $netLineUnits > PHP_INT_MAX - $netUnits
            ) {
                throw ValidationException::withMessages(['control_totals' => 'Payroll run control totals exceed the supported exact integer range.']);
            }

            $grossUnits += $grossLineUnits;
            $deductionUnits += $deductionLineUnits;
            $netUnits += $netLineUnits;
            $lineEvidenceSet[] = [
                'line_id' => (string) $line->id,
                'worker_reference' => (string) $line->worker_reference,
                'calculation_evidence_sha256' => $actualEvidenceHash,
            ];
        }

        $lineSet = $this->canonicalizePayrollEvidence([
            'run_id' => $runId,
            'currency' => 'ETB',
            'lines' => $lineEvidenceSet,
        ]);

        return [
            'currency' => 'ETB',
            'worker_count' => count($lineEvidenceSet),
            'gross_total' => DecimalQuantity::format($grossUnits),
            'deduction_total' => DecimalQuantity::format($deductionUnits),
            'net_total' => DecimalQuantity::format($netUnits),
            'line_evidence_set_sha256' => hash('sha256', json_encode(
                $lineSet,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )),
        ];
    }

    /**
     * Canonicalize payroll evidence before persistence so the stored digest is
     * stable for equivalent JSON payloads regardless of associative key order.
     *
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    private function canonicalizePayrollEvidence(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalizePayrollEvidence($item);
            }
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    /**
     * Verify that legal evidence is a tenant-owned, stored ERP document and
     * that the current stored bytes match the exact digest cited by the rule.
     */
    private function verifyPayrollLegalDocument(
        string $tenantId,
        string $documentId,
        string $expectedSha256,
        string $expectedType
    ): void {
        if (! Str::isUuid($documentId) || ! preg_match('/^[a-f0-9]{64}$/Di', $expectedSha256)) {
            throw ValidationException::withMessages(['statutory_rule_ids' => 'Legal evidence must include a stored document UUID and SHA-256.']);
        }

        $document = app(DocumentIntegrationService::class)->verifyStoredDocumentChecksum($tenantId, $documentId);
        if (strtoupper((string) $document->document_type) !== $expectedType
            || ! hash_equals(strtolower((string) $document->sha256), strtolower($expectedSha256))
            || $document->checksum_verified_at === null
        ) {
            throw ValidationException::withMessages(['statutory_rule_ids' => 'A stored legal document does not match the required evidence type or approved source hash.']);
        }
    }

    /**
     * Do not enable live payroll until authoritative HR employee records and
     * locally approved statutory rule execution have both passed WP-14 gates.
     */
    private function assertEthiopiaPayrollReleaseGate(): void
    {
        if (! config('payroll.ethiopia.employee_master_release_ready', false)
            || ! config('payroll.ethiopia.statutory_activation_enabled', false)
        ) {
            throw ValidationException::withMessages([
                'payroll_release_gate' => 'Ethiopia payroll is held: authoritative employee/contract/assignment profiles and qualified statutory activation evidence are not yet accepted for this release.',
            ]);
        }
    }

    public function applyProfessionalPayrollDecision(string $tenantId, string $professionalId, string $runId, bool $approve, string $reference, string $reason): object
    {
        $this->assertEthiopiaPayrollReleaseGate();

        return DB::transaction(function () use ($tenantId, $professionalId, $runId, $approve, $reference, $reason): object {
            $run = DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->lockForUpdate()->first();
            if ($run === null || $run->status !== 'UNDER_REVIEW' || $run->prepared_by === $professionalId) {
                throw ValidationException::withMessages(['payroll_run' => 'Payroll professional review must be separate from preparation.']);
            }
            if (trim($reference) === '' || trim($reason) === '') {
                throw ValidationException::withMessages(['professional_approval' => 'Professional approval reference and decision reason are required.']);
            }

            $currentControlTotals = $this->calculatePayrollControlTotals($tenantId, $runId, $run);
            $storedControlTotals = json_decode((string) $run->control_totals, true);
            if (! is_array($storedControlTotals)) {
                throw ValidationException::withMessages(['control_totals' => 'The payroll run has no frozen control-total snapshot.']);
            }
            $currentTotalsJson = json_encode(
                $this->canonicalizePayrollEvidence($currentControlTotals),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
            $storedTotalsJson = json_encode(
                $this->canonicalizePayrollEvidence($storedControlTotals),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
            if (! hash_equals(hash('sha256', $storedTotalsJson), hash('sha256', $currentTotalsJson))) {
                throw ValidationException::withMessages(['control_totals' => 'Payroll run lines no longer match the totals frozen at professional-review submission.']);
            }

            DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->update([
                'legal_review_status' => $approve ? 'APPROVED' : 'HOLD',
                'status' => $approve ? 'APPROVED_FOR_PAYROLL' : 'LEGAL_HOLD',
                'legal_approved_by' => $professionalId,
                'legal_approved_at' => now(),
                'legal_approval_reference' => $reference,
                'reviewed_by' => $professionalId,
                'reviewed_at' => now(),
                'hold_reasons' => json_encode($approve ? [] : [['reason' => $reason]], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);

            return DB::table('payroll_run_drafts')->where('tenant_id', $tenantId)->where('id', $runId)->first();
        }, 3);
    }
}
