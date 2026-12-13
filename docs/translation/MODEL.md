# نموذج الترجمة المحلي ومصدره

نستخدم [onnx-community/opus-mt-ar-en](https://huggingface.co/onnx-community/opus-mt-ar-en)، تحويل ONNX لنموذج [Helsinki-NLP/opus-mt-ar-en](https://huggingface.co/Helsinki-NLP/opus-mt-ar-en)، من مشروع OPUS وفريق تقنيات اللغة في جامعة هلسنكي. بطاقة النسخة المحوّلة تحدد الترخيص **CC-BY-4.0**؛ هذه إحالة المصدر ونسب العمل لأصحابه، وليست ادعاء بإنشاء النموذج أو تدريبه داخل NEXORA.

التشغيل محلي على CPU، بدقة q8 عبر `@huggingface/transformers` **3.8.1**، وترخيص مكتبته Apache-2.0، وONNX Runtime بترخيص MIT. القفل في `tools/local-translation/package-lock.json` منفصل عن Composer وقفل الكورس. لا إطار واجهة جديد ولا منطق تجارة في Node؛ ملفه ينفذ الاستدلال فقط، وجميع الصلاحيات والحفظ والسجلات في Laravel.

الملفات الستة للنموذج بحجم نحو **234.8 MiB**، في `storage/app/private/translation-ai/models`، خارج public. بصمات الملفات في model-files.json. يحتاج التحضير الأول للإنترنت لتنزيل المكتبة والأوزان؛ التشغيل المعتاد يمنع تحميل النماذج البعيدة (`allowRemoteModels=false`). أثبت الاختبار ترجمة حقيقية دون مفتاح API، من CLI ثم من HTTP في Chrome. لا اشتراك سحابي أو رسم على كل طلب، ولا خدمة إنترنت مجانية موعودة بلا حدود.

النموذج ترجمة عصبية ثنائية اللغة، وليس محادثة LLM. يولّد اقتراحًا يُراجع قبل الحفظ؛ قد تحتاج الأسماء التجارية والمصطلحات إلى تصحيح يدوي. مكتبة التشغيل تنبه إلى تقريب MarianTokenizer، ولذلك لا ندّعي ترجمة معصومة أو جودة تحرير بشرية لكل مدخل. إغلاق المقطع كجملة والتوليد ببحث الحزم وحدود التكرار حسّنا النتائج، مع بقاء المراجعة منفصلة عن النشر.

في قاموس الواجهة فقط: ساعد النموذج في توليد العبارات، ثم نُقحت المصطلحات الحرجة يدويًا. `ui-reviewed.json` له الأولوية دائمًا؛ publisher يفحص التغطية والاقتراحات قبل النشر. هذه العملية الإنشائية ليست مطلوبة أثناء استعمال الموقع ولا تقرأ بيانات الزبائن أو تطلب ترجمة كل زيارة.


## Reduced bundled runtime (2026-12-12)

At Mahmoud's explicit deletion-only request, unused ONNX native binaries for macOS, Linux and Windows ARM64, plus three WebAssembly files for browser inference, were removed from the installed dependency tree. This bundled installation targets Windows x64, matching its existing Sharp native library and the verified Node platform. NEXORA inference still uses native Node CPU only, with the complete private q8 model. Native inference before and after cleanup produced identical results; app source, models, media and all retained DLLs were checked unchanged.

If moving to a different OS/architecture or enabling a new WASM/browser inference mode, restore the locked dependencies on that target with `npm ci --prefix tools/local-translation`. This reinstalls package-distributed files; it does not remove the private model folder. License notices, package manifests and lockfiles were retained. Do not remove onnxruntime-node/bin/napi-v3/win32/x64, @img/sharp-win32-x64, the Node entry bundles or private model files from this Windows install. Evidence: ../maintenance/native-runtime-prune-2026-12-12.json.


## Dependencies restored (2026-12-13)

Mahmoud requested the installed dependency folders back for local use. npm ci restored the complete locked local-translation dependency tree, including package-distributed platform alternatives and WASM assets. The reduced-install section above describes a historical deletion, not the current installation. Local CPU translation and Sharp were executed successfully after restoration. Composer libraries and root frontend npm tools were also restored. The private model and user media were retained.


## Current Windows installation cleanup (2026-12-13)

After restoring dependencies, Mahmoud requested another cleanup of unused files. The six platform/browser alternatives listed in the reduced-runtime section were removed again; Windows x64 native CPU translation, Sharp, private model files, user media and lockfiles remain. Native inference output was identical before and after removal, and 19962 retained protected files matched their SHA-256 baselines. This current installed copy targets Windows x64; run npm ci --prefix tools/local-translation on a different target to restore canonical package contents. See ../maintenance/unused-platform-cleanup-2026-12-13.json.


## Final unused distribution audit (2026-12-13)

A module-resolution trace of actual offline inference loaded 88 file modules, using transformers.node.mjs and no onnxruntime-web dist file. Unused browser and alternate-minified distribution files were removed from the installed Transformers/ONNX Web packages. The Node ESM/CJS entrypoints and their debug source maps, sources/types, manifests, license notices, Windows x64 native libraries and the complete private q8 model remain. Translation output and loaded module URLs matched before and after. Sharp image decoding, an in-memory Rollup build and esbuild transformation also matched; Rollup uses the retained MSVC binary rather than its removed MinGW/GNU alternative. Restore package-distributed alternatives with npm ci --prefix tools/local-translation and npm ci if needed. Evidence: ../maintenance/final-unused-files-cleanup-2026-12-13.json.
