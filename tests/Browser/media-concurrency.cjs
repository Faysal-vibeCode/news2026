const { execFile, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const state = JSON.parse(execFileSync('php', ['tests/Browser/media-fixtures.php','concurrency-state'], { encoding:'utf8' }));
const release = String(Date.now()/1000 + 3);
const worker = name => new Promise((resolve, reject) => execFile('php', ['tests/Browser/media-fixtures.php','concurrency-worker',String(state.id),String(state.version),name,release], (error, stdout) => error ? reject(error) : resolve(JSON.parse(stdout))));
(async () => {
  const results = await Promise.all([worker('A'),worker('B')]);
  assert.deepEqual(results.map(r=>r.result).sort(), ['CONFLICT','SAVED']);
  fs.writeFileSync('storage/app/phase09/concurrency.json', JSON.stringify({ environment:'Two independent PHP processes; real MySQL news_app_test; local files', state, results },null,2));
  console.log(JSON.stringify(results));
})().catch(e=>{console.error(e);process.exitCode=1;});
