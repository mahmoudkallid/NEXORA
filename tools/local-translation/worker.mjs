// CPU-only Arabic -> English inference. Laravel owns authorization, data and publication.
import {pipeline,env} from '@huggingface/transformers';
import {resolve,dirname} from 'node:path';
import {fileURLToPath} from 'node:url';
import {mkdirSync,writeFileSync} from 'node:fs';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'../..');
const model='onnx-community/opus-mt-ar-en';
env.cacheDir=resolve(root,'storage/app/private/translation-ai/models');
env.allowRemoteModels=process.argv.includes('--prepare');
env.allowLocalModels=true;
env.backends.onnx.logLevel='error';
mkdirSync(env.cacheDir,{recursive:true});
const translator=await pipeline('translation',model,{device:'cpu',dtype:'q8',session_options:{intra_op_num_threads:2,inter_op_num_threads:1}});
if(process.argv.includes('--prepare')||process.argv.includes('--verify')){
 const output=await translator('قميص قطني مريح يناسب الاستخدام اليومي.',{max_new_tokens:96,num_beams:2});
 const evidence={model,runtime:'@huggingface/transformers 3.8.1',device:'cpu',dtype:'q8',sample:output[0].translation_text,license:'CC-BY-4.0',source:'https://huggingface.co/onnx-community/opus-mt-ar-en'};
 writeFileSync(resolve(root,'docs/translation/local-ai-check.json'),JSON.stringify(evidence,null,2)+'\n');console.log(JSON.stringify(evidence));
}else{
 let bytes='';for await(const chunk of process.stdin){bytes+=chunk;if(Buffer.byteLength(bytes)>32768)throw Error('Input is too large');}
 const input=JSON.parse(bytes);if(input.locale!=='en'||!Array.isArray(input.texts)||input.texts.length>12)throw Error('Unsupported request');
 const translations=[];
 for(const text of input.texts){if(typeof text!=='string'||text.length>4000)throw Error('Invalid text');if(!text.trim()){translations.push('');continue;}
  const segments=text.match(/[^.!?\n。]+[.!?\n。]*/gu)||[text];const result=[];
  for(const segment of segments){let rest=segment.trim();while(rest){let end=Math.min(450,rest.length);if(end<rest.length){const space=rest.lastIndexOf(' ',end);if(space>200)end=space;}const output=await translator(rest.slice(0,end).replace(/(?<![.!?])$/u,'.'),{max_new_tokens:192,num_beams:4,length_penalty:0.8,no_repeat_ngram_size:3,early_stopping:true});result.push(output[0].translation_text);rest=rest.slice(end).trim();}}
  translations.push(result.join(' '));
 }
 process.stdout.write(JSON.stringify({translations}));
}
