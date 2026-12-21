#!/usr/bin/env node
/**
 * CLI: builds build/css/*.css (see tools/admin-css/build.js). Run by `npm run build`.
 */
const { buildAll } = require('./admin-css/build');

buildAll().then((sizes) => {
  Object.entries(sizes).forEach(([name, bytes]) => process.stdout.write(`build/css/${name}.css  ${bytes} B\n`));
}).catch((error) => {
  process.stderr.write(String(error.stack || error) + '\n');
  process.exit(1);
});
