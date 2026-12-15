/* Rebuild production styles: node tools/minify-css.js [--check]. */
'use strict';
const fs = require('node:fs');
const path = require('node:path');
const minify = function(css){let out="",quote="",space=false;for(let i=0;i<css.length;i++){let c=css[i];if(quote){out+=c;if(c==="\\"&&i+1<css.length)out+=css[++i];else if(c===quote)quote="";continue;}if(c==="/"&&css[i+1]==="*"){let end=css.indexOf("*/",i+2);if(end<0)throw Error("Unclosed comment");i=end+1;space=true;continue;}if(/\s/.test(c)){space=true;continue;}if(space&&out&&!/[{};]/.test(out[out.length-1])&&!/[{};]/.test(c))out+=" ";space=false;out+=c;if(c==="'"||c==='"')quote=c;else if(c==="\\"&&i+1<css.length)out+=css[++i];}if(quote)throw Error("Unclosed CSS string");return out.trim()+"\n"};
const homepage = function(css){const section=(title)=>"/* ==========================================================================\n   "+title+"\n   ========================================================================== */";const cuts=[[section("Inner pages (Twenty Twenty-Five templates under our header)"),section("Contact form, notes, FAQ, PDF contents")],["/* 404 page: section links under the search box. */","/* Homepage cards say what they are. */"],["/* Articles: a scholarly index with a picture, title, author and where it appeared. */","/* Works grid built from the site: books with covers, then the sections. */"],["/* Book glossaries: Arabic, transliteration and meaning in three columns. */","/* Video lightbox. */"],["/* Notes as a reference section: large heading, two columns on wide screens. */","/* Profile icons (inc/profiles.php). */"]];for(const [start,end] of cuts){let a=css.indexOf(start),b=css.indexOf(end,a+start.length);if(a<0||b<0)throw Error("Review homepage CSS boundaries: "+start);css=css.slice(0,a)+css.slice(b);}return css};
const dir = path.join(__dirname, '..', 'css');
const source = fs.readFileSync(path.join(dir, 'ifo.css'), 'utf8');
for (const [name, css] of [['ifo.min.css', source], ['ifo-home.min.css', homepage(source)]]) {
  const target = path.join(dir, name);
  const output = minify(css);
  if (process.argv.includes('--check')) {
    if (fs.readFileSync(target, 'utf8') !== output) { console.error('Rebuild ' + name); process.exitCode = 1; }
  } else { fs.writeFileSync(target, output); }
}
