// Live preview of the workspace: builds the iframe's srcdoc and listens for runtime errors.
// The iframe is sandboxed with allow-scripts ONLY (never the same-origin flag), so the
// learner's code cannot reach this page. Errors are only used to show a warning.

import { rewritePictures } from './pictures-rewrite.js';

const LINKED_STYLESHEET = /<link\b[^>]*\bhref\s*=\s*["']?(?:\.\/)?style\.css["']?[^>]*>/gi;
const LINKED_SCRIPT = /<script\b[^>]*\bsrc\s*=\s*["']?(?:\.\/)?script\.js["']?[^>]*>\s*<\/script\s*>/gi;

function randomNonce() {
    const bytes = new Uint8Array(16);
    crypto.getRandomValues(bytes);

    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
}

function isFullDocument(html) {
    return /<!doctype\s|<html[\s>]/i.test(html);
}

/** Inserts `insert` before the first match of `tag` (e.g. </head>), or with `fallback()` when the tag is missing. */
function insertBefore(source, tag, insert, fallback) {
    const index = source.search(tag);

    return index === -1 ? fallback(source, insert) : source.slice(0, index) + insert + source.slice(index);
}

/**
 * The reporter runs before the learner's script, so errors in that script are caught too.
 * One line only (no newlines), so the learner's code keeps its line numbers in the page.
 */
function reporterScript(nonce) {
    return '<script>(function(){var nonce=' + JSON.stringify(nonce) + ';var errors=[];'
        + 'function report(message,line){errors.push({message:String(message||"Error"),line:line||null});'
        + 'parent.postMessage({nonce:nonce,errors:errors.slice()},"*");}'
        + 'window.addEventListener("error",function(e){report(e.message,e.lineno);});'
        + 'window.addEventListener("unhandledrejection",function(e){report(e.reason&&e.reason.message||e.reason,null);});'
        + '})();<\/script>';
}

/**
 * "Preview hover" (touch screens): every :hover becomes a pseudo-class that always matches,
 * with the same weight (specificity), so the hover styles show without a mouse. Lines stay where they are.
 */
export function showHoverStyles(css) {
    return (css || '').replace(/:hover\b/g, ':not(.aurie-never)');
}

// The marks SiteAssembler (PHP) leaves for the part being typed. It joins the finished parts above it;
// this file never joins parts itself.
const LIVE = { html: '<!--aurie:html-->', css: '/*aurie:css*/', js: '/*aurie:js*/' };

function fill(page, mark, code) {
    const index = page.lastIndexOf(mark);

    return index === -1 ? page : page.slice(0, index) + code + page.slice(index + mark.length);
}

/**
 * Goes to the current part (the first element after its mark), below a header that stays on top.
 * The mark is a comment, so the learner's own selectors still match the same elements.
 * The to-do list opens after the page has loaded and makes the preview shorter, so it goes there again on
 * resize, until the learner scrolls or clicks in the preview.
 * It sits in <head>: a tag the learner has not finished typing cannot hide it.
 */
const SCROLL_SCRIPT = '<script>document.addEventListener("DOMContentLoaded",function(){'
    + 'var walker=document.createTreeWalker(document.body,NodeFilter.SHOW_COMMENT),mark;'
    + 'while((mark=walker.nextNode())&&mark.data!=="aurie:html"){}'
    + 'if(!mark||!mark.previousElementSibling){return;}'
    + 'var part=mark.nextElementSibling;'
    + 'while(part&&/^(STYLE|SCRIPT|LINK|TITLE|META)$/.test(part.tagName)){part=part.nextElementSibling;}'
    + 'if(!part){return;}'
    + 'function go(top){window.scrollTo({top:top,behavior:"instant"});}'
    + 'function show(){go(part.getBoundingClientRect().top+window.scrollY);var cover=0;'
    + 'document.body.querySelectorAll("*").forEach(function(el){if(part.contains(el)||!/^(sticky|fixed)$/.test(getComputedStyle(el).position)){return;}'
    + 'var box=el.getBoundingClientRect();if(box.top<=1&&box.bottom>0&&box.height<window.innerHeight/2){cover=Math.max(cover,box.bottom);}});'
    + 'if(cover){go(part.getBoundingClientRect().top+window.scrollY-cover);}}'
    + 'var events=["wheel","touchstart","pointerdown","keydown"];'
    + 'function stop(){window.removeEventListener("load",show);window.removeEventListener("resize",show);}'
    + 'show();window.addEventListener("load",show);window.addEventListener("resize",show);'
    + 'events.forEach(function(name){window.addEventListener(name,stop,{once:true,passive:true});});'
    + '});<\/script>';

/**
 * The page shown in the preview: the learner's HTML (wrapped when it is not a full document),
 * their CSS in a <style> before </head> and their JS in a <script> before </body>.
 * <link href="style.css"> and <script src="script.js"> tags they typed are removed.
 */
export function buildDocument(html, css, js, nonce, { hover = false, site = null } = {}) {
    const styles = (hover ? showHoverStyles(css) : (css || '')).replace(/<\/style/gi, '<\\/style');
    const code = (js || '').replace(/<\/script/gi, '<\\/script');
    let page = (html || '').replace(LINKED_STYLESHEET, '').replace(LINKED_SCRIPT, '');

    if (site) {
        // One part of the website: the finished parts are above it
        page = fill(fill(fill(site, LIVE.css, styles), LIVE.html, LIVE.html + page), LIVE.js, code);

        return withReporter(page, nonce, SCROLL_SCRIPT);
    }

    if (!isFullDocument(page)) {
        page = '<!DOCTYPE html><html><head></head><body>' + page + '</body></html>';
    }

    const style = '<style>' + styles + '</style>';
    const script = '<script>' + code + '<\/script>';
    page = insertBefore(page, /<\/head\s*>/i, style, (source, insert) =>
        insertBefore(source, /<body[\s>]/i, '<head>' + insert + '</head>', (rest, value) => value + rest));
    page = insertBefore(page, /<\/body\s*>/i, script, (source, insert) => source + insert);

    return withReporter(page, nonce);
}

/** The reporter goes first in <head>, before any script of the learner. */
function withReporter(page, nonce, extra = '') {
    const reporter = reporterScript(nonce) + extra;
    const headOpen = /<head\b[^>]*>/i.exec(page);

    return headOpen
        ? page.slice(0, headOpen.index + headOpen[0].length) + reporter + page.slice(headOpen.index + headOpen[0].length)
        : reporter + page;
}

/**
 * @param {HTMLIFrameElement} iframe
 * @param {(errors: {message: string, line: number|null}[], page: string) => void} onErrors
 *        `page` is the whole preview page, so a line of it can be traced back to the learner's code
 * @param {string|null} site the finished parts with marks for the live code (config.previewPage)
 */
export function createPreview(iframe, onErrors, site = null) {
    let nonce = null;
    let timer = null;
    let page = '';
    let hover = false;
    let last = null;
    let pictures = {};

    window.addEventListener('message', (event) => {
        if (event.source !== iframe.contentWindow || !event.data || event.data.nonce !== nonce) {
            return;
        }

        onErrors(Array.isArray(event.data.errors) ? event.data.errors : [], page);
    });

    function render(code) {
        last = code;
        nonce = randomNonce();
        page = buildDocument(rewritePictures(code.html, pictures), rewritePictures(code.css, pictures), code.js, nonce, { hover, site });
        onErrors([], page);
        iframe.srcdoc = page;
    }

    return {
        render,
        /** Show the :hover styles (or not) and redraw at once. */
        setHover(on) {
            hover = on;
            if (last) {
                render(last);
            }
        },
        /** The learner's picture names and addresses ("My pictures"); redraws at once. */
        setPictures(map) {
            pictures = map || {};
            if (last) {
                render(last);
            }
        },
        /** Rebuild 600 ms after the last change. */
        schedule(code) {
            clearTimeout(timer);
            timer = setTimeout(() => render(code), 600);
        },
    };
}
