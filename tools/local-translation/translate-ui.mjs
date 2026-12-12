// Build reviewed UI dictionaries offline; this never reads SQL records or credentials.
import {pipeline,env} from '@huggingface/transformers';
import {readFileSync,writeFileSync,existsSync} from 'node:fs';
import {resolve,dirname} from 'node:path';
import {fileURLToPath} from 'node:url';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'../..');
env.cacheDir=resolve(root,'storage/app/private/translation-ai/models');env.allowRemoteModels=false;env.backends.onnx.logLevel='error';
const translate=await pipeline('translation','onnx-community/opus-mt-ar-en',{device:'cpu',dtype:'q8',session_options:{intra_op_num_threads:2,inter_op_num_threads:1}});
const source=JSON.parse(readFileSync(resolve(root,'docs/translation/ui-source-index.json'),'utf8'));
const file=resolve(root,'docs/translation/ui-ai-suggestions.json');const result=existsSync(file)&&!process.argv.includes('--regenerate')?JSON.parse(readFileSync(file,'utf8')):{};
const reviewedPath=resolve(root,'docs/translation/ui-reviewed.json');
function reviewed(){return existsSync(reviewedPath)?JSON.parse(readFileSync(reviewedPath,'utf8')):{};}
function save(){writeFileSync(file,JSON.stringify(result,null,2)+'\n');}
let pending=Object.keys(source).filter(text=>!(text in result)&&!(text in reviewed()));let done=0;
for(let i=0;i<pending.length;i+=8){const batch=pending.slice(i,i+8);const outputs=await translate(batch.map(text=>text+'.'),{max_new_tokens:64,num_beams:2,no_repeat_ngram_size:3,early_stopping:true});batch.forEach((key,n)=>{let value=outputs[n].translation_text.trim().split(/[.!?]\s|\.{2,}/)[0].replace(/[.!?]+$/,'').trim();value=value.replace(/\b(trader|dealer)\b/gi,'vendor').replace(/certification application|validation application/gi,'authenticator app').replace(/\bRenovate\b/g,'Regenerate');if(value&&!/[ء-ي]|<[^>]+>|[a-z]{26,}/iu.test(value)&&value.length<Math.max(60,key.length*4))result[key]=value;});done+=batch.length;if(done%40===0){save();console.log('UI segments '+done+'/'+pending.length);}}
save();await import('./publish-ui.mjs');console.log('UI dictionary generated '+Object.keys(result).length);
