# Certification Readiness and Software Product Quality Assurance Roadmap

**Product:** Modern Garment End-to-End Addis ERP  
**Document version:** 1.0.0  
**Recorded:** 30 November 2026  
**Status:** Engineering readiness baseline and post-release assurance roadmap; no certification or conformity result is claimed  
**Authority:** Project Governance Agreement, Platform Standard, Enterprise Technology and Agent Platform Standard, Engineering Code Quality Standard and WP-00–WP-16 Production Execution Plan

## 1. Purpose and boundary

The Product Owner has stated the intent to pursue relevant ISO certifications and independent software-quality assurance after the ERP release. Certification readiness must therefore be designed into development, security, deployment and operations now, while the actual management-system certification audit follows the operation of the defined organization and service scope.

This roadmap:

- preserves the approved product, technology baseline, fixed WP-00–WP-16 order and existing GAR/AT/PROD-WP identifiers;
- adds no WP, no PROD task namespace and no hidden product-scope reduction;
- maps quality and certification evidence to existing engineering and release tasks;
- distinguishes organization-level management-system certification from software-product quality evaluation and code-quality measurement;
- does not make optional post-release certificates a substitute for WP-16 product, security, recovery or release acceptance;
- does not claim that a standard, policy, CI run, document or architecture decision constitutes certification.

The ERP must be engineered to support independent assessment. The organization operating, developing, hosting and supporting the ERP must separately implement and demonstrate the management systems that fall within the final certification scope.

## 2. Important assurance distinction

There are three different forms of assurance:

1. **Management-system certification:** an independent certification body audits a defined organization's management system and scope against a certifiable requirements standard.
2. **Software-product evaluation/conformity assessment:** a product is tested against specified quality requirements and documented evaluation criteria, potentially by an independent testing/conformity-assessment body.
3. **Engineering/security verification:** code, architecture, dependencies, processes and controls are measured against recognized standards, frameworks and technical acceptance criteria.

Do not describe the source code, ERP product or organization as “ISO certified” merely because the project references ISO standards or runs automated checks. ISO develops standards but does not issue certificates; certification is performed by external certification bodies. Select a competent, appropriately accredited certification body and verify its scope/accreditation before engagement.

## 3. Candidate management-system certification portfolio

The following is the target portfolio for assessment. Priorities are planning recommendations; final applicability and certificate scope depend on the legal entity, service model, locations, customers, data-processing roles, risk assessment and external certification-body advice.

### 3.1 Priority foundation

| Candidate standard | Intended management system | ERP/company relevance | Readiness evidence to build |
|---|---|---|---|
| **ISO 9001:2026** | Quality Management System (QMS) | Quality policy/objectives, customer requirements, controlled engineering and service processes, supplier quality, nonconformity, corrective action, internal audit and continual improvement | Process map, controlled procedures, responsibility/competence records, measurable quality objectives, customer feedback, supplier evaluation, internal audits, management reviews and CAPA records |
| **ISO/IEC 27001:2022 + Amd 1:2024** | Information Security Management System (ISMS) | Multi-tenant SaaS security, identity, RLS, secure development, cloud/provider risk, incident response, asset protection and supplier assurance | ISMS scope, asset/data inventory, risk assessment and treatment, Statement of Applicability, access reviews, vulnerability/patch records, supplier assessments, incident exercises, internal audits and management reviews |
| **ISO/IEC 42001:2023** | AI Management System (AIMS) | ERP-owned agent control plane, external model/provider adapters, AI use cases, human oversight, model changes, AI incidents and lifecycle governance | AI system/use-case inventory, impact/risk assessments, roles, approved purposes, data governance, evaluations, human oversight, provider due diligence, monitoring, incident/complaint handling and retirement records |

**Edition control:** ISO 9001:2026 was published on 16 September 2026 and replaces ISO 9001:2015. Do not establish a new 2015-edition target. ISO/IEC 27001:2022 includes Amendment 1:2024; check the publisher's current catalogue before each formal audit.

### 3.2 Conditional or service-model-dependent extensions

| Candidate standard | Apply when | Readiness evidence |
|---|---|---|
| **ISO/IEC 27701:2025** — Privacy Information Management System | The organization acts as a PII controller and/or processor for employee, customer, supplier or other personal data, and the final scope justifies independent privacy-system certification | Processing inventory, controller/processor roles, privacy risk/impact records, data-subject handling, retention/deletion, transfer/subprocessor controls, privacy incidents and supplier contracts |
| **ISO/IEC 20000-1:2018 + Amd 1:2024** — Service Management System | The organization operates the ERP as a supported SaaS/IT service with customer service commitments and a formal service-management scope | Service catalogue, service levels, support ownership, incident/problem/change/release/configuration/capacity/availability records, service reviews and continual-improvement actions |
| **ISO 22301:2019** — Business Continuity Management System | The organization needs independently audited continuity arrangements for its service and critical operations | Business-impact analysis, critical-service dependencies, continuity strategies, recovery plans, tested RPO/RTO, exercises, lessons and corrective actions |

Cloud-specific guidance such as **ISO/IEC 27017:2026** and **ISO/IEC 27018:2025** should be assessed where the organization operates cloud services or processes PII in the relevant public-cloud processor role. They are not blanket requirements for every deployment profile. Do not make them universal prerequisites while the platform remains provider- and hosting-neutral.

## 4. Software-product quality and source-code assurance

These standards support measurable product quality and independent evaluation. They must not be confused with organizational management-system certificates.

| Standard/framework | Correct use in this project | Certification/assurance interpretation |
|---|---|---|
| **ISO/IEC 25010:2023** | Product quality model used to define measurable quality requirements and acceptance criteria | A quality model; not itself an organization certificate |
| **ISO/IEC 25023:2016** | Quantitative measures for characteristics/subcharacteristics in ISO/IEC 25010 | Measurement support; monitor its published revision status before formal assessment |
| **ISO/IEC 25051:2014** | Quality requirements and test-documentation/conformity-evaluation method for ready-to-use software products | Potential product evaluation basis where the ERP/product and selected scheme fit its scope; it does not certify the supplier's quality-management system |
| **ISO/IEC 5055:2021** | Automated source-code quality measures as an additional engineering measurement reference | Source-code measurement guidance; not a standalone universal “code certificate”; monitor revision status |
| **OWASP ASVS 5.0.0** | Verifiable application-security requirements for web/API security design and independent testing | Security verification framework, not an ISO certification |
| **NIST SP 800-218 SSDF 1.1** | Secure software development lifecycle practices and evidence | Secure-development framework, not a certificate |
| **WCAG 2.2 AA** | Accessibility requirements for user journeys and interfaces | Accessibility conformance target; measure and independently test applicable user-facing surfaces |

The existing repository's WCAG 2.2 AA requirement, OWASP security references, static analysis, tests, migration/RLS checks, SBOM, artifact provenance and release evidence remain mandatory. This roadmap adds a traceable way to measure and independently assess them; it does not replace them.

## 5. Required integrated management-system controls

Before seeking any management-system certificate, establish the controls that apply to the chosen scope. The exact clause-by-clause mapping must be performed against licensed/current editions by a competent implementation lead and the selected certification body.

### 5.1 Common management-system foundation

- Defined legal entity, operating locations, service/product scope, boundaries, interested parties and applicability.
- Accountable leadership, policy, responsibilities, competence and awareness.
- Risk/opportunity assessment, treatment, ownership, review dates and retained evidence.
- Controlled documented information, records, approvals, revision history, retention and access.
- Measurable objectives, KPI definitions, owners, data sources, targets and periodic review.
- Supplier/provider qualification, contracts, subprocessor/transfer review and performance monitoring.
- Operational controls, change control, exception control and release authorization.
- Nonconformity, root-cause analysis, corrective action, effectiveness verification and continual improvement.
- Internal-audit programme, auditor competence/independence, findings and closure evidence.
- Management review with decisions, resources, objectives, risks, incidents, audit outcomes and improvement actions.

### 5.2 Information security and privacy

Maintain an information-asset and data-processing inventory covering tenant records, employee/payroll data, finance, customer/supplier records, documents, secrets, logs, model prompts/outputs, backups and derived analytics. Record lawful purpose, classification, retention, location/transfer, access, owner and deletion/hold behavior.

Demonstrate server-side authorization, forced RLS, restricted runtime roles, least privilege, MFA/session controls, access recertification, secure configuration, vulnerability remediation, dependency/container review, incident handling, audit integrity, backup encryption, recovery and supplier assurance. A successful application test does not replace organization-level risk treatment, access reviews, policies or audit records.

### 5.3 AI management and agent assurance

For every AI system/use case, maintain:

- purpose, owner, affected users/populations, permitted and prohibited use;
- model/provider/adapter/version, data classifications, regions/transfers, subprocessors and retention;
- impact/risk assessment, human oversight, contest/appeal route where relevant and accountable decision-maker;
- training/evaluation data provenance where applicable, test sets, acceptance thresholds, robustness/safety results and version comparison;
- tool/capability allowlists, actor/tenant/resource scope, prompt-injection controls and approval boundaries;
- quality, latency, availability, usage/cost, drift, incident and user-correction monitoring;
- disablement, provider replacement, rollback, record retention and retirement process.

ISO/IEC 42005:2025 should inform lifecycle impact assessments. Preserve the rule that models cannot provide their own identity/authority, approve their own actions, bypass Laravel/PostgreSQL controls, or make reserved statutory, finance, payroll, safety, quality or employment decisions. Core ERP workflows must continue with external AI providers disabled.

### 5.4 Service continuity and operations

Maintain service catalogue, ownership, support hours, escalation, service levels, incident/problem/change/release procedures, configuration/asset inventory, capacity/availability monitoring, vulnerability response, customer communications and supplier dependency records. Perform business-impact analysis and rehearse backup restoration, point-in-time recovery, failover, incident response and continuity plans. Record actual measured recovery results; never advertise unmeasured RTO, RPO or availability.

## 6. Mapping to the existing WP-00–WP-16 execution sequence

Certification readiness is a cross-cutting evidence track, not a new work package and not a reason to defer the product build.

| Existing work package/task area | Required certification/product-assurance contribution |
|---|---|
| **WP-00 / PROD-WP00-004** | Keep the standards register, decisions, risk owners, exceptions, review dates, applicability and revision watch controlled |
| **WP-01 / PROD-WP01-001–006** | Trace each applicable quality/security/privacy/AI requirement to measurable NFRs, domain implementation, tests, evidence and ownership |
| **WP-02** | Verify statutory/privacy purpose, legal sources, retention, cross-border transfer and professional approval boundaries |
| **WP-03** | Evidence identity, tenant/entity/site/resource authorization, segregation of duties, service principals and audit |
| **WP-04–WP-14** | Implement and evidence each domain's process controls, quality records, approvals, roles, data lineage, exception handling and business outcomes |
| **WP-15 / PROD-WP15-005, -006, -008** | Evidence provider due diligence, adapter replacement, event reliability, AI inventory/impact/risk, evaluations, traceability, human oversight and lifecycle controls |
| **WP-16 / PROD-WP16-001–010** | Verify reproducible build, SBOM/provenance, secure CI/CD, security/privacy/accessibility, product-quality measurements, load/soak, backup/restore, incident/DR rehearsal, UAT and controlled release |

The task register and approved GAR/AT identifiers remain authoritative. Do not create replacement IDs. Any later detailed evidence item must map to an existing approved requirement/task or be processed through the existing change-control authority.

## 7. Delivery and post-release assurance phases

### Phase A — Build readiness during WP-00–WP-15

Establish the certification scope assumptions, requirement crosswalk, risk/asset/data/AI inventories, control owners, measurable NFRs, quality objectives and documentation. Implement controls alongside the actual business workflows. Start retaining build, change, test, supplier, access, incident and approval records as they occur.

### Phase B — Product release qualification under WP-16

Complete the existing WP-16 acceptance tasks. In addition to the stated gates, produce a product-quality evaluation pack: ISO/IEC 25010-based quality requirements and measurements, applicable ISO/IEC 25051 test documentation, ASVS security verification, accessibility evidence, SBOM/provenance, penetration-test results, NFR/load/soak results, migration and restore reports, and operator/security runbooks.

This product-release evidence does **not** automatically prove that the organization has operated a QMS, ISMS, AIMS, PIMS, SMS or BCMS effectively.

### Phase C — Operate and demonstrate the management systems after release

Run the defined organizational processes in the real approved scope. Retain time-stamped evidence of customer/service delivery, quality objectives, supplier reviews, access reviews, risk treatment, incidents, changes, vulnerabilities, AI evaluations, internal audits, management reviews, corrective actions, restore drills and continual improvement.

The duration and sample period required for audit are determined by the applicable standard, certification scheme, scope and certification body. Do not promise a certificate date before the organization has sufficient operating evidence.

### Phase D — Independent assessment and certification

1. Select the legal entity, sites, product/service activities and exact certificate scope.
2. Complete a clause-by-clause gap assessment against the current licensed standard editions.
3. Select an appropriately accredited certification body and verify its accreditation scope.
4. Complete readiness review, internal audit, management review and corrective-action closure.
5. Complete the certification body's independent audit and resolve any findings.
6. Publish only the exact certificate scope, standard edition, certification body, certificate identifier, validity and locations that were actually awarded.
7. Maintain surveillance, recertification, management-system reviews and continual improvement.

ISO itself does not certify organizations or products and does not issue certificates.

## 8. Evidence register and acceptance rules

For each standard, requirement or product-quality characteristic, maintain a row containing:

- standard/reference and exact edition/amendment;
- applicability decision, boundary and rationale;
- organization/site/service/product scope;
- mapped WP/GAR/AT/PROD task identifiers;
- control objective, process/policy and accountable role;
- implementing source paths, configuration, data/API controls and operator procedure;
- test/evaluation method, expected result, metric and measured result;
- evidence URI, exact source SHA/build/artifact digest, date and environment;
- finding/nonconformity, risk, corrective action, owner and effectiveness verification;
- independent reviewer/auditor, decision and review date.

Use only evidence-backed status values. In particular:

- **DESIGNED** means the requirement and control are specified.
- **IMPLEMENTED** means the control exists in the relevant application or organization process.
- **VERIFIED** means required testing or an independent review has passed on traceable evidence.
- **OPERATING** means the organization has actually used and monitored the control in its defined scope.
- **CERTIFIED** means a valid external certificate has been awarded for the exact entity/scope and can be independently checked.

Never promote a control from DESIGNED to VERIFIED or CERTIFIED because a document exists or a CI workflow passes. A missing audit sample, unrun test, absent management review or external certificate remains NOT RUN / OPEN / NOT AWARDED as applicable.

## 9. Change and standards watch

- Review standards against the official publisher catalogue before each formal gap assessment and external audit.
- ISO 9001:2026 replaces ISO 9001:2015; any future edition/transition is handled by a versioned delta assessment.
- Monitor the revision status of ISO/IEC 25023:2016 and ISO/IEC 5055:2021 before fixing them as contractual audit baselines.
- Treat draft standards as watch items only; do not cite a draft as a published certification requirement.
- Update this roadmap, the execution plan, code-quality/security/release standards and Notion reference together when the approved target or published standard edition changes.
- No ISO logo, accreditation mark, certificate claim or wording such as “ISO certified” may be published without the valid external award and permitted use.

## 10. Authoritative references

Official standards and frameworks (confirm current status before procurement/audit):

- [ISO 9001:2026 — Quality management systems](https://www.iso.org/standard/9001)
- [ISO/IEC 27001:2022 — Information security management systems](https://www.iso.org/standard/27001)
- [ISO/IEC 42001:2023 — Artificial intelligence management systems](https://www.iso.org/standard/42001)
- [ISO/IEC 42005:2025 — AI system impact assessment](https://www.iso.org/standard/42005)
- [ISO/IEC 27701:2025 — Privacy information management systems](https://www.iso.org/standard/27701)
- [ISO/IEC 20000-1:2018 — Service management systems](https://www.iso.org/standard/70636.html)
- [ISO 22301:2019 — Business continuity management systems](https://www.iso.org/standard/75106.html)
- [ISO/IEC 25010:2023 — Product quality model](https://www.iso.org/standard/78176.html)
- [ISO/IEC 25051:2014 — Ready-to-use software quality and testing](https://www.iso.org/standard/61579.html)
- [ISO/IEC 25023:2016 — Product quality measures](https://www.iso.org/standard/35747.html)
- [ISO/IEC 5055:2021 — Automated source-code quality measures](https://www.iso.org/standard/80623.html)
- [OWASP ASVS 5.0.0](https://asvs.owasp.org/)
- [NIST SP 800-218 — Secure Software Development Framework](https://csrc.nist.gov/pubs/sp/800/218/final)
- [ISO certification: roles of ISO and independent certification bodies](https://www.iso.org/certification.html)

## 11. Version history

| Version | Date | Change |
|---|---|---|
| 1.0.0 | 30 November 2026 | Establish candidate post-release certification portfolio, software-product quality assurance, WP-00–WP-16 evidence mapping and independent-assessment lifecycle. No new WP or PROD task IDs; no certificate or implementation claim. |
