import fs from 'node:fs';
import path from 'node:path';
import { gunzipSync } from 'node:zlib';

const root=process.cwd();
const r3Root=process.env.WP01_R3_ROOT ?? '/tmp/wp01-r3-source/wp01-r2-release/package';
const files={
  r3:path.join(r3Root,'docs/requirements/canonical-requirements.json'),
  gar:path.join(root,'docs/requirements/requirements-traceability.md'),
  graph:path.join(root,'docs/requirements/wp01-r3-gar-crosswalk-2026-11-28.tsv.gz'),
  edges:path.join(root,'docs/requirements/wp01-r3-gar-semantic-review-2026-11-29.csv.gz'),
  r3d:path.join(root,'docs/requirements/wp01-r3-requirement-dispositions-2026-11-29.csv.gz'),
  gard:path.join(root,'docs/requirements/wp01-legacy-gar-requirement-dispositions-2026-11-29.csv.gz'),
  add:path.join(root,'docs/requirements/wp01-r3-additions-disposition-2026-11-29.csv.gz'),
  summary:path.join(root,'docs/requirements/wp01-r3-gar-semantic-review-summary-2026-11-29.json'),
  plan:path.join(root,'docs/work-packages/production-execution-plan-wp00-wp16.md')
};
const fail=m=>{console.error('FAIL WP-01 CAP-002 semantic review: '+m);process.exit(1)};
function parseCsv(text){
 const rows=[];let row=[],field='',quoted=false;
 for(let i=0;i<text.length;i++){const c=text[i];
  if(quoted){if(c==='"'&&text[i+1]==='"'){field+='"';i++;}else if(c==='"')quoted=false;else field+=c;}
  else if(c==='"')quoted=true;
  else if(c===','){row.push(field);field='';}
  else if(c==='\n'){row.push(field.replace(/\r$/,''));rows.push(row);row=[];field='';}
  else field+=c;
 }
 if(quoted)fail('unterminated CSV quote');
 if(field.length||row.length){row.push(field.replace(/\r$/,''));rows.push(row);}
 const header=rows.shift();
 if(!header||new Set(header).size!==header.length)fail('empty or duplicate CSV header');
 return rows.map((cells,i)=>{if(cells.length!==header.length)fail('malformed CSV row '+(i+2));return Object.fromEntries(header.map((h,j)=>[h,cells[j]]));});
}
const readCsv=f=>parseCsv((f.endsWith('.gz')?gunzipSync(fs.readFileSync(f)):fs.readFileSync(f)).toString('utf8').replace(/^\uFEFF/,''));
for(const [k,f] of Object.entries(files))if(!fs.existsSync(f))fail(k+' input missing: '+f);

const r3=JSON.parse(fs.readFileSync(files.r3,'utf8'));
const r3Map=new Map(r3.map(x=>[x.requirement_id,x]));
if(r3.length!==128||r3Map.size!==128||r3.some(x=>x.canonical_implementation_status!=='not_started'))fail('R3 count, uniqueness or implementation state changed');

const garMap=new Map();
for(const line of fs.readFileSync(files.gar,'utf8').split(/\r?\n/)){
 if(!line.startsWith('| GAR-'))continue;
 const c=line.trim().replace(/^\|/,'').replace(/\|$/,'').split('|').map(x=>x.trim());
 if(c.length<7||garMap.has(c[0]))fail('malformed or duplicate GAR source row');
 garMap.set(c[0],{requirement:c[1],wp:c[6]});
}
if(garMap.size!==120)fail('expected exactly 120 GAR source records');

const graph=gunzipSync(fs.readFileSync(files.graph)).toString('utf8').trimEnd().split(/\r?\n/);
const header=graph.shift().split('\t');
const expected=['r3_requirement_id','r3_work_package','legacy_gar_ids','match_classification','r3_acceptance_scenario_id','canonical_implementation_status','review_status'];
if(JSON.stringify(header)!==JSON.stringify(expected))fail('candidate graph schema changed');

const candidates=new Set();
for(const line of graph){
 const c=line.split('\t');if(c.length!==expected.length)fail('malformed candidate graph row');
 const x=Object.fromEntries(expected.map((h,i)=>[h,c[i]]));
 const r=r3Map.get(x.r3_requirement_id);
 if(!r||r.work_package!==x.r3_work_package||x.r3_acceptance_scenario_id!=='AT-'+r.requirement_id||x.canonical_implementation_status!=='not_started'||x.review_status!=='DRAFT_REVIEW_REQUIRED')fail('candidate graph source/status drift');
 for(const gid of (x.legacy_gar_ids?x.legacy_gar_ids.split(';').filter(Boolean):[])){
  if(!garMap.has(gid))fail('candidate references unknown GAR ID '+gid);
  const k=r.requirement_id+'|'+gid;if(candidates.has(k))fail('duplicate candidate edge '+k);candidates.add(k);
 }
}
if(candidates.size!==231)fail('expected 231 candidate edges, found '+candidates.size);

const edges=readCsv(files.edges),reviewed=new Map();
for(const x of edges){
 const k=x.r3_requirement_id+'|'+x.legacy_gar_id;
 const r=r3Map.get(x.r3_requirement_id),g=garMap.get(x.legacy_gar_id);
 if(!candidates.has(k)||reviewed.has(k)||!r||!g)fail('unknown or duplicate reviewed edge '+k);
 if(x.r3_requirement!==r.requirement||x.legacy_gar_requirement!==g.requirement||x.r3_work_package!==r.work_package||x.legacy_work_package!==g.wp)fail('review copy does not match pinned source text/WP for '+k);
 if(x.review_date!=='2026-11-29'||!x.review_rationale||!x.review_basis)fail('review evidence incomplete for '+k);
 if(!x.review_rationale.includes(r.requirement)||!x.review_rationale.includes(g.requirement))fail('rationale does not cite both source statements for '+k);
 reviewed.set(k,x);
}
if(reviewed.size!==231)fail('reviewed '+reviewed.size+'/231 candidate edges');
const supported=[...reviewed.values()].filter(x=>x.semantic_disposition==='SUPPORTED_ASSOCIATION');
const rejected=[...reviewed.values()].filter(x=>x.semantic_disposition==='REJECTED_UNSUPPORTED');
if(supported.length!==230||rejected.length!==1||rejected[0].r3_requirement_id!=='PER-001'||rejected[0].legacy_gar_id!=='GAR-OPS-007')fail('expected 230 supported links and the single PER-001/GAR-OPS-007 rejection');

const r3d=readCsv(files.r3d),gard=readCsv(files.gard),add=readCsv(files.add);
if(r3d.length!==128||new Set(r3d.map(x=>x.r3_requirement_id)).size!==128)fail('R3 disposition register incomplete');
if(gard.length!==120||new Set(gard.map(x=>x.legacy_gar_id)).size!==120)fail('GAR disposition register incomplete');
if(add.length!==2||add.map(x=>x.r3_requirement_id).sort().join(',')!=='DWR-006,PLT-002')fail('R3 additions changed');
const per=r3d.find(x=>x.r3_requirement_id==='PER-001'),ops=gard.find(x=>x.legacy_gar_id==='GAR-OPS-007');
if(per?.r3_disposition!=='CANONICAL_ONLY_REQUIREMENT_TASK_MAPPED'||per.mapped_execution_task_id!=='PROD-WP10-007')fail('PER-001 task mapping missing');
if(ops?.legacy_disposition!=='LEGACY_ONLY_REQUIREMENT_TASK_MAPPED'||ops.mapped_execution_task_id!=='PROD-WP10-005')fail('GAR-OPS-007 task mapping missing');
const summary=JSON.parse(fs.readFileSync(files.summary,'utf8'));
if(summary.reviewed_edge_count!==231||summary.unmatched_records_without_task_mapping_count!==0||summary.exact_equivalence_count!==0||summary.scope_retirement_count!==0)fail('summary integrity controls mismatch');
const plan=fs.readFileSync(files.plan,'utf8');
const t5=plan.split('PROD-WP10-005')[1]?.split('PROD-WP10-006')[0]??'';
const t7=plan.split('PROD-WP10-007')[1]?.split('**Exit:**')[0]??'';
for(const term of ['5S','Kaizen','suggestion','root-cause','effectiveness'])if(!t5.toLowerCase().includes(term.toLowerCase()))fail('WP10-005 missing '+term);
for(const term of ['appraisals','feedback','coaching','development','succession','engagement'])if(!t7.toLowerCase().includes(term))fail('WP10-007 missing '+term);
console.log('PASS WP-01 CAP-002 semantic review validation');
console.log('Reviewed 231/231 candidate edges: 230 supported associations; 1 rejected false association.');
console.log('R3 dispositions: 125 supported by GAR; 2 declared additions; PER-001 mapped to PROD-WP10-007.');
console.log('Legacy GAR dispositions: 119 linked; GAR-OPS-007 mapped to PROD-WP10-005.');
console.log('All 128 R3 and 120 GAR IDs preserved; implementation remains not_started; no exact equivalence or retirement asserted.');
