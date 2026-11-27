// Bundles resources/js into dist/ai-detection.js (one ES module with the Alpine component as default export, loaded lazily
// by Filament's x-load) and minifies the CSS. Run: npm run build
import { build } from 'esbuild'

const common = { bundle: true, minify: true, legalComments: 'none', logLevel: 'info' }

await build({ ...common, entryPoints: ['resources/js/ai-detection.js'], outfile: 'dist/ai-detection.js', format: 'esm', target: 'es2020' })
await build({ ...common, entryPoints: ['resources/css/ai-detector.css'], outfile: 'dist/ai-detector.css' })
