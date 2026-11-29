import fs from 'node:fs';
import path from 'node:path';
import { gunzipSync } from 'node:zlib';

const root=process.cwd();
const r3Root=process.env.WP01_R3_ROOT ?? '/tmp/wp01-r3-source/wp01-r2-release/package';
const p={
 r3:path.join(r3Root,'docs/requirements/canonical-requirements.json'),
 gar:path.join(root,'docs/requirements/requirements-traceability.md'),
 graph:path.join(root,'docs/requirements/wp01-r3-gar-crosswalk-2026-11-28.tsv.gz'),
 edges:path.join(root,'docs/requirements/wp01-r3-gar-semantic-review-2026-11-29.csv'),
 r3d:path.join(root,'docs/requirements/wp01-r3-requirement-dispositions-2026-11-29.csv'),
 gard:path.join(root,'docs/requirements/wp01-legacy-gar-requirement-dispositions-2026-11-29.csv'),
 additions:path.join(root,'docs/requirements/wp01-r3-additions-disposition-2026-11-29.csv'),
 summary:path.join(root,'docs/requirements/wp01-r3-gar-semantic-review-summary-2026-11-29.json'),
 plan:path.join(root,'docs/work-packages/production-execution-plan-wp00-wp16.md')
};
const fail=m=>{console.error('FAIL WP-01 CAP-002 semantic review: '+m);process.exit(1)};
function parseCsv(s){
 const rows=[];let row=[],field='',q=false;
 for(let i=0;i<s.length;i++){const c=s[i];
  if(q){if(c==='"'&&s[i+1]==='"'){field+='"';i++;}else if(c==='"')q=false;else field+=c;}
  else if(c==='"')q=true;
  else if(c===','){row.push(field);field='';}
  else if(c==='\n'){row.push(field.replace(/\r$/,''));rows.push(row);row=[];field='';}
  else field+=c;
 }
 if(q)fail('unterminated CSV quote');
 if(field.length||row.length){row.push(field.replace(/\r$/,''));rows.push(row);}
 const h=rows.shift();
 if(!h||new Set(h).size!==h.length)fail('empty or duplicate CSV header');
 return rows.map((r,i)=>{if(r.length!==h.length)fail('malformed CSV row '+(i+2));return Object.fromEntries(h.map((k,j)=>[k,r[j]]));});
}
const csv=f=>parseCsv(fs.readFileSync(f,'utf8').replace(/^\uFEFF/,''));
for(const [k,f] of Object.entries(p))if(!fs.existsSync(f))fail(k+' input missing: '+f);

const sourceR3=JSON.parse(fs.readFileSync(p.r3,'utf8'));
const r3Source=new Map(sourceR3.map(x=>[x.requirement_id,x]));
if(sourceR3.length!==128||r3Source.size!==128||sourceR3.some(x=>x.canonical_implementation_status!=='not_started'))fail('R3 source count, uniqueness or implementation state changed');

const garSource=new Map();
for(const line of fs.readFileSync(p.gar,'utf8').split(/\r?\n/)){
 if(!line.startsWith('| GAR-'))continue;
 const c=line.trim().replace(/^\|/,'').replace(/\|$/,'').split('|').map(x=>x.trim());
 if(c.length<7||garSource.has(c[0]))fail('malformed or duplicate GAR source row');
 garSource.set(c[0],{id:c[0],requirement:c[1],actor:c[2],workflow:c[3],data:c[4],acceptance:c[5],wp:c[6]});
}
if(garSource.size!==120)fail('expected exactly 120 GAR source records');

const r3d=csv(p.r3d),gard=csv(p.gard),adds=csv(p.additions);
if(r3d.length!==128||new Set(r3d.map(x=>x.r3_requirement_id)).size!==128)fail('R3 inverse disposition register incomplete');
if(gard.length!==120||new Set(gard.map(x=>x.legacy_gar_id)).size!==120)fail('GAR inverse disposition register incomplete');
const r3Map=new Map(r3d.map(x=>[x.r3_requirement_id,x]));
const garMap=new Map(gard.map(x=>[x.legacy_gar_id,x]));
const r3Fields=['work_package','bounded_context','requirement','primary_roles','trigger','workflow','data_entities','authorization_and_controls','acceptance_test','evidence_required'];
for(const [id,s] of r3Source){
 const x=r3Map.get(id);
 if(!x||x.r3_work_package!==s.work_package||x.r3_bounded_context!==s.bounded_context||x.r3_requirement!==s.requirement||x.r3_acceptance_scenario_id!=='AT-'+id||x.r3_implementation_status!==s.canonical_implementation_status)fail('R3 inverse source text/status drift '+id);
}
for(const [id,s] of garSource){
 const x=garMap.get(id);
 if(!x||x.legacy_gar_requirement!==s.requirement||x.legacy_primary_actor_and_owner!==s.actor||x.legacy_workflow_decision_exception!==s.workflow||x.legacy_core_data_event_evidence!==s.data||x.legacy_acceptance_scenario!==s.acceptance||x.legacy_work_package!==s.wp)fail('GAR inverse source text/WP drift '+id);
}
if(adds.length!==2||adds.map(x=>x.r3_requirement_id).sort().join(',')!=='DWR-006,PLT-002')fail('R3 additions changed');
for(const x of adds){const s=r3Source.get(x.r3_requirement_id);if(!s||x.r3_requirement!==s.requirement||x.r3_work_package!==s.work_package||x.r3_bounded_context!==s.bounded_context||x.r3_implementation_status!=='not_started')fail('R3 addition source mismatch '+x.r3_requirement_id);}

const graph=gunzipSync(fs.readFileSync(p.graph)).toString('utf8').trimEnd().split(/\r?\n/);
const gh=graph.shift().split('\t');
const ghExpected=['r3_requirement_id','r3_work_package','legacy_gar_ids','match_classification','r3_acceptance_scenario_id','canonical_implementation_status','review_status'];
if(JSON.stringify(gh)!==JSON.stringify(ghExpected))fail('candidate graph schema changed');
const candidates=new Map();
for(const line of graph){
 const c=line.split('\t');if(c.length!==ghExpected.length)fail('malformed candidate graph row');
 const x=Object.fromEntries(ghExpected.map((k,i)=>[k,c[i]])),r=r3Source.get(x.r3_requirement_id);
 if(!r||x.r3_work_package!==r.work_package||x.r3_acceptance_scenario_id!=='AT-'+r.requirement_id||x.canonical_implementation_status!=='not_started'||x.review_status!=='DRAFT_REVIEW_REQUIRED')fail('candidate graph source/status drift');
 for(const gid of (x.legacy_gar_ids?x.legacy_gar_ids.split(';').filter(Boolean):[])){
  if(!garSource.has(gid))fail('candidate graph unknown GAR ID '+gid);
  const key=x.r3_requirement_id+'|'+gid;if(candidates.has(key))fail('duplicate candidate edge '+key);candidates.set(key,x);
 }
}
if(candidates.size!==231)fail('expected 231 candidate edges, found '+candidates.size);

const edges=csv(p.edges),reviewed=new Map();
for(const x of edges){
 const key=x.r3_requirement_id+'|'+x.legacy_gar_id,r=r3Map.get(x.r3_requirement_id),g=garMap.get(x.legacy_gar_id),candidate=candidates.get(key);
 if(!r||!g||!candidate||reviewed.has(key))fail('unknown or duplicate reviewed edge '+key);
 for(const field of ['r3_work_package','r3_bounded_context','r3_requirement','r3_primary_roles','r3_trigger','r3_workflow','r3_data_entities','r3_authorization_and_controls','r3_acceptance_scenario_id','r3_acceptance_test','r3_evidence_required','r3_implementation_status']){
  const inverseName=field==='r3_implementation_status'?'r3_implementation_status':field;
  if(x[field]!==r[inverseName])fail('edge copy diverges from full R3 source register for '+key+' field '+field);
 }
 for(const field of ['legacy_gar_requirement','legacy_primary_actor_and_owner','legacy_workflow_decision_exception','legacy_core_data_event_evidence','legacy_acceptance_scenario','legacy_work_package'])if(x[field]!==g[field])fail('edge copy diverges from full GAR source register for '+key+' field '+field);
 if(x.candidate_graph_classification!==candidate.match_classification||x.review_date!=='2026-11-29'||!x.review_rationale||!x.review_basis||!x.reviewer)fail('missing review metadata '+key);
 if(x.review_rationale.trim().length<40||!x.review_basis.toLowerCase().includes('full r3 requirement')||!x.review_basis.toLowerCase().includes('legacy gar requirement'))fail('semantic decision lacks a substantive rationale/full-source review basis '+key);
 const r3Wps=new Set(r.r3_work_package.split(/[;,/ ]+/).filter(Boolean));
 const garWps=g.legacy_work_package.split(/[;,/ ]+/).filter(Boolean);
 const sharedWp=garWps.some(wp=>r3Wps.has(wp));
 const rel=x.semantic_disposition==='REJECTED_UNSUPPORTED'?'NO_DIRECT_SEMANTIC_LINK':(sharedWp?'SAME_WP_SCOPE_ASSOCIATION':'CROSS_WP_SCOPE_OR_DEPENDENCY');
 if(x.relationship_type!==rel)fail('relationship type inconsistent with WPs '+key);
 reviewed.set(key,x);
}
if(reviewed.size!==231)fail('reviewed '+reviewed.size+'/231 candidate edges');
const supported=[...reviewed.values()].filter(x=>x.semantic_disposition==='SUPPORTED_ASSOCIATION');
const rejected=[...reviewed.values()].filter(x=>x.semantic_disposition==='REJECTED_UNSUPPORTED');
if(supported.length!==230||rejected.length!==1||rejected[0].r3_requirement_id!=='PER-001'||rejected[0].legacy_gar_id!=='GAR-OPS-007')fail('expected 230 supported associations and one PER-001/GAR-OPS-007 rejection');
if(r3Map.get('PER-001')?.mapped_execution_task_id!=='PROD-WP10-007'||garMap.get('GAR-OPS-007')?.mapped_execution_task_id!=='PROD-WP10-005')fail('independent unmatched-record task mapping missing');

const summary=JSON.parse(fs.readFileSync(p.summary,'utf8'));
if(summary.reviewed_edge_count!==231||summary.edge_dispositions?.SUPPORTED_ASSOCIATION!==230||summary.edge_dispositions?.REJECTED_UNSUPPORTED!==1||summary.exact_equivalence_count!==0||summary.scope_retirement_count!==0||summary.unmatched_records_without_task_mapping_count!==0)fail('summary totals/preservation controls mismatch');

const plan=fs.readFileSync(p.plan,'utf8');
const t5=plan.split('PROD-WP10-005')[1]?.split('PROD-WP10-006')[0]??'';
const t7=plan.split('PROD-WP10-007')[1]?.split('**Exit:**')[0]??'';
for(const v of ['5S','Kaizen','suggestion','root-cause','effectiveness'])if(!t5.toLowerCase().includes(v.toLowerCase()))fail('WP10-005 task omits '+v);
for(const v of ['appraisals','feedback','coaching','development','succession','engagement'])if(!t7.toLowerCase().includes(v))fail('WP10-007 task omits '+v);
console.log('PASS WP-01 CAP-002 semantic review validation');
console.log('Reviewed 231/231 candidate edges: 230 supported associations; 1 rejected false association.');
console.log('R3 dispositions: 125 supported by GAR; 2 declared additions; PER-001 mapped to PROD-WP10-007.');
console.log('Legacy GAR dispositions: 119 linked; GAR-OPS-007 mapped to PROD-WP10-005.');
console.log('All 128 R3 and 120 GAR IDs preserved; all 128 implementation statuses remain not_started; no exact equivalence or scope retirement asserted.');
