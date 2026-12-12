// Publish only curated UI phrases and checked local-AI suggestions, never SQL content.
import {readFileSync,writeFileSync,renameSync} from 'node:fs';
import {resolve,dirname} from 'node:path';
import {fileURLToPath} from 'node:url';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'../..');
const read=name=>JSON.parse(readFileSync(resolve(root,name),'utf8'));
const source=read('docs/translation/ui-source-index.json'),raw=read('docs/translation/ui-ai-suggestions.json'),reviewed=read('docs/translation/ui-reviewed.json'),clean={};
for(const [key,original] of Object.entries(raw)){
 let value=original.replaceAll('U.S.','US').replaceAll('U.K.','UK').split('.')[0].trim().replace(/^[ ,;:!?]+|[ ,;:!?]+$/g,'');
 value=value.replace(/&apos;|&#39;/g,"'").replaceAll('&quot;','"').replaceAll('&amp;','&');
 if(!value||/[ء-ي]|<[^>]+>|[a-z]{26,}|@|_BAR_|(.)\1{5,}/iu.test(value)||value.length>Math.max(28,key.length*3.5))continue;
 if(['طلب المتجر','الطلب الرئيسي','الطلب الفرعي','الطلبات','للشراء','للطلب'].some(part=>key.includes(part)))value=value.replace(/\b(application|request)(s?)\b/gi,(_,word,plural)=>plural?'orders':'order');
 if(key.includes('مول'))value=value.replace(/\b(money|mole|grafts)\b/gi,key.includes('مولات')?'malls':'mall');
 if(key.includes('منتج'))value=value.replace(/\bproducer\b/gi,'product');
 if(key.includes('لوحة'))value=value.replace(/\b(plate|workboard|board)\b/gi,'dashboard');
 if(key.includes('حالة'))value=value.replace(/\bcase\b/gi,'status');
 if(key.includes('إدارة'))value=value.replace(/\bMall Department\b/gi,'mall management');
 value=value.replaceAll('experimental basket','demo cart').replaceAll('assembly centre','collection center').replaceAll('assembly center','collection center');clean[key]=value;
}
const published={...clean,...reviewed},missing=Object.keys(source).filter(key=>!Object.hasOwn(published,key));
writeFileSync(resolve(root,'docs/translation/ui-quality.json'),JSON.stringify({source_segments:Object.keys(source).length,reviewed_phrases:Object.keys(reviewed).length,published_phrases:Object.keys(published).length,missing,manual_overrides_take_priority:true},null,2)+'\n');
if(missing.length)throw Error('Review missing UI phrases before publishing: '+missing.length);
const destination=resolve(root,'lang/en.json');writeFileSync(destination+'.tmp',JSON.stringify(published,null,2)+'\n');renameSync(destination+'.tmp',destination);
writeFileSync(resolve(root,'docs/translation/ui-clean-suggestions.json'),JSON.stringify(clean,null,2)+'\n');console.log('Published '+Object.keys(published).length+' UI phrases.');
