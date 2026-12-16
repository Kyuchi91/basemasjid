/* images.js — Pixel-art asset paths, custom logo, image painter (img[data-i] and mask icons [data-m]), customer avatars. */

/* Pixel-art asset paths.
 * assets/img/<name>.png            = base art (Ice Blue & Coral set)
 * assets/img/<theme>/<name>.png    = recoloured copies for the forest / sunset / violet themes
 * Add a new icon: drop the PNG in assets/img and add its name to IMG_NAMES. */
const IMG_DIR='/art/';
const IMG_NAMES=["mosque","castle","bonsai","landscape","coins","package","customers","home","product-tag","reports","settings","notification","lightning","clock","growth","cat","avatar-emma","avatar-liam","avatar-noah","avatar-sophia","search","plus","right-arrow","chevron-down","checkmark"];
const IMG_THEMED={"forest":["castle","bonsai","landscape","coins","package","customers","home","product-tag","reports","settings","notification","lightning","clock","growth"],"sunset":["castle","bonsai","landscape","coins","package","customers","home","product-tag","reports","settings","notification","lightning","clock","growth"],"violet":["castle","bonsai","landscape","coins","package","customers","home","product-tag","reports","settings","notification","lightning","clock","growth"]};
const IMGS={},IMGT={forest:{},sunset:{},violet:{}};
IMG_NAMES.forEach(n=>{IMGS[n]=IMG_DIR+n+'.png'});
Object.keys(IMG_THEMED).forEach(th=>IMG_THEMED[th].forEach(n=>{IMGT[th][n]=IMG_DIR+th+'/'+n+'.png'}));

let LOGO = null;

const I = n => (n === 'mosque' || n === 'castle') ? (LOGO || IMGS.mosque) : ((IMGT[document.documentElement.dataset.theme] || {})[n]) || IMGS[n];

function paint() { document.querySelectorAll('img[data-i]').forEach(i => { const u = I(i.dataset.i); if (i.getAttribute('src') !== u)
    i.src = u; }); document.querySelectorAll('[data-m]').forEach(e => e.style.setProperty('--m', 'url(' + new URL(IMGS[e.dataset.m], document.baseURI).href + ')')); }

const avh = name => {
    const key = S.cust.find(c => c[0] === name)?.[4];
    return key ? `<img class="av" data-i="${key}" alt="">` : `<span class="av">${esc(ini(name))}</span>`;
};
