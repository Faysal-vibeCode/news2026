import { createHash } from 'node:crypto';
import { copyFile, mkdir, readFile, writeFile } from 'node:fs/promises';
import { dirname } from 'node:path';
import { build } from 'esbuild';

const vendorAssets = {
    'vendor/bootstrap/bootstrap.min.css': 'node_modules/bootstrap/dist/css/bootstrap.min.css',
    'vendor/bootstrap/bootstrap.bundle.min.js': 'node_modules/bootstrap/dist/js/bootstrap.bundle.min.js',
    'vendor/jquery/jquery.min.js': 'node_modules/jquery/dist/jquery.min.js',
};
for (const [path, source] of Object.entries(vendorAssets)) {
    const destination = 'public/assets/' + path;
    await mkdir(dirname(destination), { recursive: true });
    await copyFile(source, destination);
}

await build({
    entryPoints: [
        { in: 'resources/css/app.css', out: 'css/app' },
        { in: 'resources/js/app.js', out: 'js/app' },
    ],
    outdir: 'public/assets',
    minifyWhitespace: true,
    legalComments: 'inline',
});

const paths = [
    ...Object.keys(vendorAssets),
    'vendor/fontawesome/css/all.min.css',
    'css/app.css',
    'css/admin-foundation.css',
    'css/admin-workspace.css',
    'css/news-editor.css',
    'js/app.js',
    'js/news-editor.js',
];
const versions = await Promise.all(paths.map(async (path) => {
    const hash = createHash('sha256').update(await readFile('public/assets/' + path)).digest('hex').slice(0, 16);
    return "    '" + path + "' => '" + hash + "',";
}));
await writeFile('config/asset_versions.php', '<?php\n\nreturn [\n' + versions.join('\n') + '\n];\n');
