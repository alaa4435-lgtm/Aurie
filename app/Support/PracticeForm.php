<?php

namespace App\Support;

/**
 * Makes the send button of a learner's form answer. Learner pages run in a sandbox without allow-forms, so a form
 * sends nothing: the browser stops it before the "submit" event, without a word. This listens for the click on the
 * send button instead (Enter in a field clicks it too), lets the browser point at empty or wrong fields, and then
 * says under the form, in the page's language, that nothing was sent.
 */
final class PracticeForm
{
    /**
     * The <script> for <head>. One line only, so the learner's code keeps its line numbers in the preview.
     */
    public static function script(): string
    {
        $texts = json_encode([
            'en' => __('messages.practice_form', [], 'en'),
            'ar' => __('messages.practice_form', [], 'ar'),
        ], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE);

        return '<script data-aurie-practice-form>(function(){var texts='.$texts.';'
            .'document.addEventListener("click",function(e){'
            .'var b=e.target.closest&&e.target.closest("button,input"),f=b&&b.form;'
            .'if(!f||e.defaultPrevented||(b.type!=="submit"&&b.type!=="image")){return;}'
            .'e.preventDefault();'
            .'var n=f.querySelector("[data-aurie-note]");'
            .'if(!f.noValidate&&!b.formNoValidate&&!f.reportValidity()){if(n){n.textContent="";}return;}'
            .'if(!n){n=document.createElement("p");n.setAttribute("data-aurie-note","");n.setAttribute("role","status");'
            .'n.style.cssText="margin:12px 0 0;font-weight:bold";f.appendChild(n);}'
            .'n.textContent="";setTimeout(function(){n.textContent=/^ar/i.test(document.documentElement.lang)?texts.ar:texts.en;},50);'
            .'});})();</script>';
    }
}
