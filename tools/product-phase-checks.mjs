// New product-phase browser checks, each using its own disposable SQLite and Chrome profile.
import {spawnSync} from 'node:child_process';
import {resolve,dirname} from 'node:path';
import {fileURLToPath} from 'node:url';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'..');
const cases='vendor-login,vendor-email,vendor-password,vendor-dashboard,vendor-products,vendor-inventory,vendor-orders,vendor-settings,vendor-product-add,vendor-product-edit,vendor-product-stock,vendor-product-delete,vendor-simple-stock,manager-settings';
for(const args of [['tools/products-browser-checks.mjs'],['tools/frontend-parity-checks.mjs',cases,'products-comparison.json']]){
 const result=spawnSync(process.execPath,args,{cwd:root,env:process.env,stdio:'inherit',windowsHide:true});
 if(result.status!==0){if(result.error)console.error(result.error.message);process.exit(result.status||1);}
}
