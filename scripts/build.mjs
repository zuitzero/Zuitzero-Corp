import {mkdir,copyFile,cp,rm} from 'node:fs/promises';
await rm('public',{recursive:true,force:true});
await mkdir('public',{recursive:true});
await copyFile('index.html','public/index.html');
for(const dir of ['css','js']) await cp(dir,'public/'+dir,{recursive:true});
console.log('Static output: public/');
